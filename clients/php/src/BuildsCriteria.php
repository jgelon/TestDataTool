<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

use DateTimeInterface;

/** The fluent methods that search and claim have in common. `$this` is returned so calls chain. */
trait BuildsCriteria
{
    private ?string $term = null;

    /** @var array<string, array<int, string>> */
    private array $filters = [];

    /** @var array<string, array{from?: string, to?: string}> */
    private array $ranges = [];

    protected bool $claimedIncluded = false;

    /** Matches text in the searchable properties and the name. */
    public function text(string $term): static
    {
        $this->term = trim($term) === '' ? null : trim($term);

        return $this;
    }

    /** Only objects where the property has this value; several values mean "any of these". Calling it again for the same property adds values. */
    public function where(string $property, string|int|float|bool ...$values): static
    {
        foreach ($values as $value) {
            $this->filters[$property][] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
        }

        return $this;
    }

    /** Only objects where a date property lies between two days, both included. Pass null for an open end. */
    public function between(string $property, string|DateTimeInterface|null $from = null, string|DateTimeInterface|null $to = null): static
    {
        $range = [];

        if ($from !== null) {
            $range['from'] = $from instanceof DateTimeInterface ? $from->format('Y-m-d') : $from;
        }

        if ($to !== null) {
            $range['to'] = $to instanceof DateTimeInterface ? $to->format('Y-m-d') : $to;
        }

        $this->ranges[$property] = $range;

        return $this;
    }

    /**
     * The criteria as the API wants them, for the query string of GET /search and the body of POST /claims/next.
     *
     * @return array<string, mixed>
     */
    protected function criteria(int $dataTypeId): array
    {
        $criteria = ['data_type' => $dataTypeId];

        if ($this->term !== null) {
            $criteria['q'] = $this->term;
        }

        if ($this->filters !== []) {
            $criteria['filters'] = $this->filters;
        }

        if ($this->ranges !== []) {
            $criteria['ranges'] = $this->ranges;
        }

        return $criteria;
    }
}
