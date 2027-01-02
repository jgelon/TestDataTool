<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

use GuzzleHttp\ClientInterface;

/**
 * The entry point. Give it the address and an API key, then chain:
 *
 *     $tdt = new TestDataTool('https://tdt.example.com', getenv('TDT_API_KEY'));
 *     $person = $tdt->claim('person')->where('country', 'Netherlands')->testIds('TC-12')->next();
 *     ...
 *     $person->release();
 */
final class TestDataTool
{
    private readonly Http $http;

    private readonly DataTypesApi $dataTypes;

    private readonly ObjectsApi $objects;

    public function __construct(string $url, string $apiKey, float $timeout = 30.0, ?ClientInterface $httpClient = null)
    {
        $this->http = new Http($url, $apiKey, $timeout, $httpClient);
        $this->dataTypes = new DataTypesApi($this->http);
        $this->objects = new ObjectsApi($this->http, $this->dataTypes);
    }

    public function dataTypes(): DataTypesApi
    {
        return $this->dataTypes;
    }

    public function objects(): ObjectsApi
    {
        return $this->objects;
    }

    /** Search the objects of a data type (by name or id). */
    public function search(int|string $dataType): SearchBuilder
    {
        return new SearchBuilder($this, $dataType);
    }

    /** Claim an object of a data type (by name or id) for a test. */
    public function claim(int|string $dataType): ClaimBuilder
    {
        return new ClaimBuilder($this, $dataType);
    }

    /** @internal */
    public function http(): Http
    {
        return $this->http;
    }
}
