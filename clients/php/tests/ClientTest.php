<?php

declare(strict_types=1);

namespace JGelon\TestDataTool\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use JGelon\TestDataTool\ClaimedObject;
use JGelon\TestDataTool\NoFreeObjectException;
use JGelon\TestDataTool\TestDataTool;
use JGelon\TestDataTool\TestDataToolException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ClientTest extends TestCase
{
    /** @var array<int, array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    /** @param  array<int, Response>  $responses */
    private function make(array $responses): TestDataTool
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new TestDataTool('https://tdt.example.com/', 'secret-key', 30.0, new Client(['handler' => $stack]));
    }

    private static function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    private static function types(): Response
    {
        return self::json(['data' => [['id' => 7, 'name' => 'person', 'display_name' => 'Person', 'properties' => []]]]);
    }

    private static function claimed(): Response
    {
        return self::json(['data' => [
            'id' => 42, 'data_type_id' => 7, 'display_name' => 'Avery', 'masked' => false,
            'data' => ['email' => 'avery@example.test', 'age' => 31],
        ]], 201);
    }

    private function request(int $index): \Psr\Http\Message\RequestInterface
    {
        return $this->history[$index]['request'];
    }

    public function test_url_and_api_key_are_required(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TestDataTool('https://tdt.example.com', '');
    }

    public function test_claim_resolves_the_name_sends_the_bearer_token_and_the_criteria(): void
    {
        $tdt = $this->make([self::types(), self::claimed()]);

        $person = $tdt->claim('person')->where('country', 'NL', 'BE')->text('Avery')->testIds('TC-1')->reason('smoke')->next();

        $this->assertSame(42, $person->id());
        $this->assertSame('avery@example.test', $person->get('email'));
        $this->assertSame('none', $person->get('missing', 'none'));

        $claim = $this->request(1);
        $this->assertSame('POST', $claim->getMethod());
        $this->assertSame('https://tdt.example.com/api/v1/claims/next', (string) $claim->getUri());
        $this->assertSame('Bearer secret-key', $claim->getHeaderLine('Authorization'));

        $body = json_decode((string) $claim->getBody(), true);
        $this->assertSame(7, $body['data_type']);
        $this->assertSame('Avery', $body['q']);
        $this->assertSame('TC-1', $body['test_ids']);
        $this->assertSame('smoke', $body['reason']);
        $this->assertSame(['country' => ['NL', 'BE']], $body['filters']);
    }

    public function test_data_types_are_fetched_once(): void
    {
        $notFound = self::json(['message' => 'No free object'], 404);
        $tdt = $this->make([self::types(), $notFound, $notFound]);

        $tdt->claim('person')->tryNext();
        $tdt->claim('person')->tryNext();

        $this->assertCount(3, $this->history);
        $this->assertStringEndsWith('/datatypes', (string) $this->request(0)->getUri());
    }

    public function test_next_throws_when_nothing_is_free_and_try_next_returns_null(): void
    {
        $notFound = self::json(['message' => 'No free object'], 404);
        $tdt = $this->make([self::types(), $notFound, $notFound]);

        $this->assertNull($tdt->claim('person')->tryNext());

        $this->expectException(NoFreeObjectException::class);
        $tdt->claim('person')->next();
    }

    public function test_use_releases_also_when_the_callback_throws(): void
    {
        $tdt = $this->make([self::types(), self::claimed(), new Response(204)]);

        try {
            $tdt->claim('person')->use(function (ClaimedObject $person): void {
                throw new RuntimeException('boom');
            });
            $this->fail('The exception should come through.');
        } catch (RuntimeException $error) {
            $this->assertSame('boom', $error->getMessage());
        }

        $release = $this->request(2);
        $this->assertSame('DELETE', $release->getMethod());
        $this->assertStringEndsWith('/dataobjects/42/claim', (string) $release->getUri());
    }

    public function test_use_returns_the_result_and_release_is_idempotent(): void
    {
        $tdt = $this->make([self::types(), self::claimed(), new Response(204)]);

        $email = $tdt->claim('person')->use(function (ClaimedObject $person) {
            $email = $person->get('email');
            $person->release();

            return $email;
        });

        $this->assertSame('avery@example.test', $email);
        $this->assertCount(3, $this->history);
    }

    public function test_search_builds_the_query_string(): void
    {
        $tdt = $this->make([self::json(['data' => [['id' => 1]], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1]])]);

        $page = $tdt->search(7)
            ->where('country', 'NL')
            ->between('birthday', new \DateTimeImmutable('2000-01-01'))
            ->includeClaimed()
            ->page(2)
            ->get();

        $this->assertSame(1, $page['meta']['total']);

        parse_str($this->request(0)->getUri()->getQuery(), $query);
        $this->assertSame('7', $query['data_type']);
        $this->assertSame(['NL'], $query['filters']['country']);
        $this->assertSame(['from' => '2000-01-01'], $query['ranges']['birthday']);
        $this->assertSame('1', $query['include_claimed']);
        $this->assertSame('2', $query['page']);
    }

    public function test_all_follows_the_pages(): void
    {
        $tdt = $this->make([
            self::json(['data' => [['id' => 1]], 'meta' => ['current_page' => 1, 'last_page' => 2, 'total' => 2]]),
            self::json(['data' => [['id' => 2]], 'meta' => ['current_page' => 2, 'last_page' => 2, 'total' => 2]]),
        ]);

        $ids = array_column($tdt->search(7)->all(), 'id');

        $this->assertSame([1, 2], $ids);
        $this->assertCount(2, $this->history);
    }

    public function test_errors_are_mapped(): void
    {
        $tdt = $this->make([new Response(422, [], json_encode(['message' => 'Invalid', 'errors' => ['display_name' => ['Required']]]))]);

        try {
            $tdt->objects()->create(7, '');
            $this->fail('A validation error was expected.');
        } catch (TestDataToolException $error) {
            $this->assertTrue($error->isValidation());
            $this->assertSame('Invalid', $error->getMessage());
            $this->assertSame(['Required'], $error->errors['display_name']);
        }
    }

    public function test_rate_limit_exposes_retry_after(): void
    {
        $tdt = $this->make([new Response(429, ['Retry-After' => '12'], json_encode(['message' => 'Too many']))]);

        try {
            $tdt->objects()->get(1);
            $this->fail('A rate limit error was expected.');
        } catch (TestDataToolException $error) {
            $this->assertTrue($error->isRateLimited());
            $this->assertSame(12, $error->retryAfterSeconds);
        }
    }

    public function test_import_accepts_a_wrapped_response(): void
    {
        $tdt = $this->make([self::json(['data' => ['total' => 1, 'created' => 1, 'failed' => 0, 'results' => []]])]);

        $result = $tdt->objects()->import(7, [['display_name' => 'A', 'data' => ['email' => 'a@example.test']]]);

        $this->assertSame(1, $result['created']);

        $body = json_decode((string) $this->request(0)->getBody(), true);
        $this->assertSame(7, $body['data_type_id']);
        $this->assertSame('A', $body['objects'][0]['display_name']);
    }
}
