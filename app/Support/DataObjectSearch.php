<?php

namespace App\Support;

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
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
     * @return Builder<DataObject>
     */
    public static function query(DataType $dataType, ?string $term, array $filters): Builder
    {
        $query = DataObject::query()->where('data_type_id', $dataType->id);
        $grammar = $query->getQuery()->getGrammar();
        $properties = $dataType->properties;

        if ($term !== null && $term !== '') {
            $like = '%'.self::escapeLike($term).'%';

            $query->where(function (Builder $query) use ($properties, $grammar, $like): void {
                $query->whereRaw('display_name like ? escape ?', [$like, '\\']);

                foreach ($properties->where('searchable', true) as $property) {
                    $query->orWhereRaw(self::column($grammar, $property).' like ? escape ?', [$like, '\\']);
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

        return $query;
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

            if (in_array($property->control_type, [ControlType::DROPDOWN, ControlType::RADIO], true)
                || $property->storage_type === StorageType::DATE) {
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

            // Text: contains. Date-times: starts with, so "2026-12-08" matches any time that day.
            $pattern = $property->storage_type === StorageType::DATETIME ? '%s%%' : '%%%s%%';

            foreach ($values as $value) {
                $query->orWhereRaw(
                    $column.' like ? escape ?',
                    [sprintf($pattern, self::escapeLike($value)), '\\'],
                );
            }
        });
    }

    /**
     * The grammar-specific SQL for reading one property out of the JSON column.
     */
    private static function column(Grammar $grammar, DataTypeProperty $property): string
    {
        return $grammar->wrap('data->'.$property->name);
    }

    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
