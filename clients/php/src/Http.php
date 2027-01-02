<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;

/** The HTTP part: base URL, bearer token, JSON in and out, errors as TestDataToolException. */
final class Http
{
    private readonly string $base;

    private readonly ClientInterface $client;

    public function __construct(string $url, private readonly string $apiKey, float $timeout = 30.0, ?ClientInterface $client = null)
    {
        if (trim($url) === '') {
            throw new InvalidArgumentException('TestDataTool: url is required.');
        }

        if (trim($apiKey) === '') {
            throw new InvalidArgumentException('TestDataTool: apiKey is required.');
        }

        $this->base = rtrim($url, '/').'/api/v1';
        $this->client = $client ?? new Client(['timeout' => $timeout]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $json
     * @return array<string, mixed>|null
     */
    public function request(string $method, string $path, array $query = [], ?array $json = null): ?array
    {
        $options = [
            'http_errors' => false,
            'headers' => [
                'Authorization' => 'Bearer '.$this->apiKey,
                'Accept' => 'application/json',
            ],
        ];

        if ($query !== []) {
            $options['query'] = http_build_query($query);
        }

        if ($json !== null) {
            $options['json'] = $json === [] ? new \stdClass : $json;
        }

        $response = $this->client->request($method, $this->base.$path, $options);
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($status >= 400) {
            throw $this->toException($status, $body, $response->getHeaderLine('Retry-After'));
        }

        if ($status === 204 || trim($body) === '') {
            return null;
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function toException(int $status, string $body, string $retryAfter): TestDataToolException
    {
        $decoded = json_decode($body, true);
        $message = is_array($decoded) && is_string($decoded['message'] ?? null) ? $decoded['message'] : "HTTP {$status}";
        $errors = is_array($decoded) && is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [];

        return new TestDataToolException($message, $status, $errors, is_numeric($retryAfter) ? (int) $retryAfter : null);
    }
}
