<?php

namespace App\Actions\Search;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Support\DataObjectSearch;
use App\Support\ValueMasker;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchDataObjects
{
    /**
     * Searches the objects of a data type and returns a page of results.
     *
     * Every channel that lists search results (web, API) goes through here, so
     * values are masked in one place: the stored values never leave this class.
     *
     * @param  array<string, list<string>>  $filters  selected values keyed by property name
     * @param  array<string, array{from: string|null, to: string|null}>  $ranges  date ranges keyed by property name
     * @return LengthAwarePaginator<int, array{id: int, display_name: string, values: list<array{name: string, label: string, value: string|null}>}>
     */
    public function handle(DataType $dataType, ?string $term, array $filters, int $perPage = 15, array $ranges = []): LengthAwarePaginator
    {
        $dataType->loadMissing('properties');

        return DataObjectSearch::query($dataType, $term, $filters, $ranges)
            ->orderBy('display_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->through(fn (DataObject $dataObject): array => [
                'id' => $dataObject->id,
                // The object itself is always masked; its properties only when they are marked as masked.
                'display_name' => ValueMasker::mask($dataObject->display_name) ?? '',
                'values' => $this->maskedValues($dataType, $dataObject),
            ]);
    }

    private function plainValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_array($value) => implode(', ', array_map('strval', array_filter($value, 'is_scalar'))),
            default => trim((string) $value) === '' ? null : trim((string) $value),
        };
    }

    /**
     * Properties marked as masked leave this method masked, so their stored
     * values are never handed to the caller. Other properties are shown as stored.
     *
     * @return list<array{name: string, label: string, value: string|null}>
     */
    private function maskedValues(DataType $dataType, DataObject $dataObject): array
    {
        return $dataType->properties
            ->map(fn (DataTypeProperty $property): array => [
                'name' => $property->name,
                'label' => $property->display_name,
                'value' => $property->masked
                    ? ValueMasker::mask(data_get($dataObject->data, $property->name), $property->storage_type)
                    : $this->plainValue(data_get($dataObject->data, $property->name)),
            ])
            ->values()
            ->all();
    }
}
