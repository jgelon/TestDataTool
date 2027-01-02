<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

use Throwable;

/** `$tdt->claim('person')->where('country', 'NL')->testIds('TC-12')->next()` */
final class ClaimBuilder
{
    use BuildsCriteria;

    private ?string $testIds = null;

    private ?string $reason = null;

    public function __construct(private readonly TestDataTool $client, private readonly int|string $dataType) {}

    /** The test ids or names of your test, shown with the claim. */
    public function testIds(string $testIds): static
    {
        $this->testIds = $testIds;

        return $this;
    }

    /** Why you claim it, shown with the claim. */
    public function reason(string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

    /** Claims the first free object that matches. Throws NoFreeObjectException when there is none. */
    public function next(): ClaimedObject
    {
        return $this->tryNext() ?? throw new NoFreeObjectException;
    }

    /** Like `next()`, but returns null when nothing matches. */
    public function tryNext(): ?ClaimedObject
    {
        $body = $this->criteria($this->client->dataTypes()->resolveId($this->dataType));

        if ($this->testIds !== null && $this->testIds !== '') {
            $body['test_ids'] = $this->testIds;
        }

        if ($this->reason !== null && $this->reason !== '') {
            $body['reason'] = $this->reason;
        }

        try {
            $response = $this->client->http()->request('POST', '/claims/next', [], $body);
        } catch (TestDataToolException $exception) {
            if ($exception->isNotFound()) {
                return null;
            }

            throw $exception;
        }

        return new ClaimedObject($this->client->objects(), $response['data'] ?? []);
    }

    /**
     * Claims an object, runs your callback with it, and always releases it afterwards, also when the callback throws.
     *
     *     $tdt->claim('person')->where('country', 'NL')->use(function (ClaimedObject $person) { ... });
     *
     * @template T
     *
     * @param  callable(ClaimedObject): T  $callback
     * @return T
     */
    public function use(callable $callback): mixed
    {
        $claimed = $this->next();

        try {
            $result = $callback($claimed);
        } catch (Throwable $error) {
            try {
                $claimed->release();
            } catch (TestDataToolException) {
                // releasing must not hide the real outcome of your test
            }

            throw $error;
        }

        $claimed->release();

        return $result;
    }
}
