<?php

namespace App\Support;

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Grammars\Grammar;

/**
 * Builds the object query for a search: a free-text value that is matched
 * against the object name and every searchable property, combined with
 * per-property filters that each accept several values.
 *
 * Within one property the selected values are alternatives (OR); different
 * properties must all match (AND).
 */
class DataObjectSearch
{
    /**
     * @param  array<string, list<string>>  $filters  selected values keyed by property name
     * @param  array<string, array{from: string|null, to: string|null}>  $ranges  date ranges keyed by property name
     * @return Builder<DataObject>
     */
    public static function query(DataType $dataType, ?string $term, array $filters, array $ranges = []): Builder
    {
        $query = DataObject::query()->where('data_type_id', $dataType->id);
        $grammar = $query->getQuery()->getGrammar();
        $properties = $dataType->properties;

        if ($term !== null && $term !== '') {
            $like = '%'.self::escapeLike($term).'%';

            $query->where(function (Builder $query) use ($properties, $grammar, $like): void {
                $query->whereRaw('display_name like ? escape ?', [$like, '\\']);

                foreach ($properties->where('searchable', true) as $property) {
                    $query->orWhereRaw(self::like(self::column($grammar, $property)), [$like, '\\']);
                }
            });
        }

        foreach ($filters as $name => $values) {
            $property = $properties->firstWhere('name', $name);

            // Only properties of this type that are searchable can be filtered on.
            if ($property === null || ! $property->isFilterable() || $values === []) {
                continue;
            }

            self::applyFilter($query, $grammar, $property, array_values($values));
        }

        foreach ($ranges as $name => $range) {
            $property = $properties->firstWhere('name', $name);

            if ($property === null || ! $property->isFilterable() || ! $property->usesRangeFilter()) {
                continue;
            }

            self::applyRange($query, $grammar, $property, $range['from'] ?? null, $range['to'] ?? null);
        }

        return $query;
    }

    /**
     * Objects whose date (or date-time) lies between the start and the end,
     * both included. Either end may be left open. A date-time range given as
     * plain dates covers the whole of the first and the last day.
     *
     * @param  Builder<DataObject>  $query
     */
    private static function applyRange(Builder $query, Grammar $grammar, DataTypeProperty $property, ?string $from, ?string $to): void
    {
        $isDate = $property->storage_type === StorageType::DATE;
        // Stored date-times may use a "T" or a space; compare them in one shape.
        $column = $isDate ? self::column($grammar, $property) : "replace({$grammar->wrap('data->'.$property->name)}, 'T', ' ')";

        if ($from !== null && $from !== '') {
            $start = CarbonImmutable::parse($from);
            $value = $isDate ? $start->format('Y-m-d') : $start->format('Y-m-d H:i');

            $query->whereRaw($column.' >= ?', [$value]);
        }

        if ($to !== null && $to !== '') {
            $end = CarbonImmutable::parse($to);
            $hasTime = str_contains($to, ':');
            $value = $isDate
                ? $end->format('Y-m-d')
                : ($hasTime ? $end->format('Y-m-d H:i').':59' : $end->format('Y-m-d').' 23:59:59');

            $query->whereRaw($column.' <= ?', [$value]);
        }
    }

    /**
     * @param  Builder<DataObject>  $query
     * @param  list<string>  $values
     */
    private static function applyFilter(Builder $query, Grammar $grammar, DataTypeProperty $property, array $values): void
    {
        $selector = 'data->'.$property->name;
        $column = self::column($grammar, $property);

        $query->where(function (Builder $query) use ($property, $values, $selector, $column): void {
            if ($property->control_type === ControlType::CHECKBOX || $property->storage_type === StorageType::BOOLEAN) {
                $booleans = collect($values)
                    ->map(fn (string $value): ?bool => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE))
                    ->filter(fn (?bool $value): bool => $value !== null)
                    ->unique();

                if ($booleans->isEmpty()) {
                    $query->whereRaw('0 = 1');
                }

                foreach ($booleans as $boolean) {
                    $query->orWhere($selector, $boolean);
                }

                return;
            }

            if (in_array($property->control_type, [ControlType::DROPDOWN, ControlType::RADIO], true)) {
                $query->whereIn($selector, $values);

                return;
            }

            if (in_array($property->storage_type, [StorageType::INTEGER, StorageType::DECIMAL], true)) {
                // Numbers may have been stored as strings or as real numbers.
                $candidates = collect($values)
                    ->flatMap(fn (string $value): array => is_numeric($value) ? [$value, $value + 0] : [$value])
                    ->unique(null, true) // strict, so "30" and 30 are both kept
                    ->values()
                    ->all();

                $query->whereIn($selector, $candidates);

                return;
            }

            // Text: contains.
            foreach ($values as $value) {
                $query->orWhereRaw(
                    self::like($column),
                    ['%'.self::escapeLike($value).'%', '\\'],
                );
            }
        });
    }

    /**
     * Distinct stored values of a text property that start with the typed
     * prefix, for autocomplete. The caller decides who may see these.
     *
     * @return list<string>
     */
    public static function suggestions(DataType $dataType, DataTypeProperty $property, string $prefix, int $limit): array
    {
        $query = DataObject::query()->where('data_type_id', $dataType->id);
        $column = self::column($query->getQuery()->getGrammar(), $property);

        if ($prefix !== '') {
            $query->whereRaw(self::like($column), [self::escapeLike($prefix).'%', '\\']);
        }

        return $query
            ->selectRaw($column.' as suggestion')
            ->whereRaw($column.' is not null')
            ->distinct()
            ->orderBy('suggestion')
            ->limit($limit)
            ->pluck('suggestion')
            ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
            ->values()
            ->all();
    }

    /**
     * The grammar-specific SQL for reading one property out of the JSON column.
     */
    private static function column(Grammar $grammar, DataTypeProperty $property): string
    {
        return $grammar->wrap('data->'.$property->name);
    }

    /**
     * A value read out of JSON is compared case-sensitively on MySQL, so both sides are lowered.
     */
    private static function like(string $column): string
    {
        return "lower({$column}) like lower(?) escape ?";
    }

    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
