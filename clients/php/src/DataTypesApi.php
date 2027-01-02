<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

final class DataTypesApi
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $cache = null;

    public function __construct(private readonly Http $http) {}

    /**
     * All data types with their properties.
     *
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        return $this->cache = $this->http->request('GET', '/datatypes')['data'] ?? [];
    }

    /** @return array<string, mixed> */
    public function get(int $id): array
    {
        return $this->http->request('GET', "/datatypes/{$id}")['data'] ?? [];
    }

    /** The numeric id of a data type given by id or by name. The list is fetched once and remembered. */
    public function resolveId(int|string $dataType): int
    {
        if (is_int($dataType)) {
            return $dataType;
        }

        $remembered = $this->cache !== null;
        $found = $this->find($this->cache ?? $this->list(), $dataType);

        // a data type created after the list was remembered: look again once
        if ($found === null && $remembered) {
            $found = $this->find($this->list(), $dataType);
        }

        return $found ?? throw new TestDataToolException("There is no data type named \"{$dataType}\".", 404);
    }

    /** @param  array<int, array<string, mixed>>  $types */
    private function find(array $types, string $name): ?int
    {
        foreach ($types as $type) {
            if (($type['name'] ?? null) === $name) {
                return (int) $type['id'];
            }
        }

        return null;
    }
}
