<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

/** `$tdt->search('person')->where('country', 'NL')->text('Avery')->get()` */
final class SearchBuilder
{
    use BuildsCriteria;

    private int $page = 1;

    public function __construct(private readonly TestDataTool $client, private readonly int|string $dataType) {}

    /** Also return objects somebody claimed (they are left out by default). */
    public function includeClaimed(bool $include = true): static
    {
        $this->claimedIncluded = $include;

        return $this;
    }

    /** Which page (15 results per page), starting at 1. */
    public function page(int $page): static
    {
        $this->page = $page;

        return $this;
    }

    /**
     * One page of results: `['data' => [...], 'meta' => ['current_page' => ..., 'total' => ...]]`.
     * Masked properties are masked, like in the web interface.
     *
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $query = $this->criteria($this->client->dataTypes()->resolveId($this->dataType)) + ['page' => $this->page];

        if ($this->claimedIncluded) {
            $query['include_claimed'] = 1;
        }

        return $this->client->http()->request('GET', '/search', $query) ?? ['data' => [], 'meta' => []];
    }

    /**
     * The first result, or null.
     *
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        return $this->get()['data'][0] ?? null;
    }

    /** The total number of matches. */
    public function count(): int
    {
        return (int) ($this->get()['meta']['total'] ?? 0);
    }

    /**
     * Every match, page after page. Stops after `$maxPages` (default 100) as a safety.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(int $maxPages = 100): array
    {
        $results = [];
        $page = $this->page;

        for ($fetched = 0; $fetched < $maxPages; $fetched++) {
            $current = $this->page($page)->get();
            array_push($results, ...($current['data'] ?? []));

            $currentPage = (int) ($current['meta']['current_page'] ?? 1);

            if ($currentPage >= (int) ($current['meta']['last_page'] ?? 1)) {
                break;
            }

            $page = $currentPage + 1;
        }

        return $results;
    }
}
