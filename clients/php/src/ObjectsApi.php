<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

final class ObjectsApi
{
    public function __construct(private readonly Http $http, private readonly DataTypesApi $dataTypes) {}

    /**
     * Objects without their values, newest first.
     *
     * @return array<string, mixed>
     */
    public function list(int|string|null $dataType = null, ?int $perPage = null, ?int $page = null): array
    {
        $query = array_filter([
            'data_type' => $dataType === null ? null : $this->dataTypes->resolveId($dataType),
            'per_page' => $perPage,
            'page' => $page,
        ], fn ($value) => $value !== null);

        return $this->http->request('GET', '/dataobjects', $query) ?? [];
    }

    /**
     * One object. Its values are masked unless you claimed it (or may see them).
     *
     * @return array<string, mixed>
     */
    public function get(int $id): array
    {
        return $this->http->request('GET', "/dataobjects/{$id}")['data'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $data  values by property name
     * @return array<string, mixed>
     */
    public function create(int|string $dataType, string $displayName, array $data = []): array
    {
        $body = [
            'data_type_id' => $this->dataTypes->resolveId($dataType),
            'display_name' => $displayName,
            'data' => $data,
        ];

        return $this->http->request('POST', '/dataobjects', [], $body)['data'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(int $id, string $displayName, array $data = []): array
    {
        return $this->http->request('PUT', "/dataobjects/{$id}", [], ['display_name' => $displayName, 'data' => $data])['data'] ?? [];
    }

    /**
     * Creates many objects at once (up to 1000). Objects that are not valid are reported in `results`, the rest is created.
     *
     * @param  array<int, array{display_name: string, data?: array<string, mixed>}>  $objects
     * @return array<string, mixed>
     */
    public function import(int|string $dataType, array $objects): array
    {
        $response = $this->http->request('POST', '/dataobjects/import', [], [
            'data_type_id' => $this->dataTypes->resolveId($dataType),
            'objects' => array_values($objects),
        ]) ?? [];

        return $response['data'] ?? $response;
    }

    /** Claims one specific object. Throws a TestDataToolException with `isConflict()` when somebody has it. */
    public function claim(int $id, ?string $testIds = null, ?string $reason = null): ClaimedObject
    {
        $body = array_filter(['test_ids' => $testIds, 'reason' => $reason], fn ($value) => $value !== null && $value !== '');
        $response = $this->http->request('POST', "/dataobjects/{$id}/claim", [], $body);

        return new ClaimedObject($this, $response['data'] ?? []);
    }

    /** Releases a claim: yours, or anybody's with the right permission. */
    public function release(int $id): void
    {
        $this->http->request('DELETE', "/dataobjects/{$id}/claim");
    }
}
