<?php

namespace App\Support;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;

/**
 * What may be shown of a data object to somebody who has not been given its values (the claimer gets them through reveal()):
 * the one place where an object is turned into masked values, for search results
 * (web and API) and for the details page.
 */
class MaskedDataObject
{
    /**
     * The object itself is always masked; its properties only when they are marked as
     * masked. The stored values of masked properties never leave this class.
     *
     * @return array{id: int, display_name: string, values: list<array{name: string, label: string, value: string|null}>}
     */
    public static function present(DataObject $dataObject, DataType $dataType): array
    {
        $dataType->loadMissing('properties');

        return [
            'id' => $dataObject->id,
            'display_name' => ValueMasker::mask($dataObject->display_name) ?? '',
            'values' => $dataType->properties
                ->map(fn (DataTypeProperty $property): array => [
                    'name' => $property->name,
                    'label' => $property->display_name,
                    'value' => $property->masked
                        ? ValueMasker::mask(data_get($dataObject->data, $property->name), $property->storage_type)
                        : self::plainValue(data_get($dataObject->data, $property->name)),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Every value as stored, for the person who holds the claim on the object.
     *
     * @return array{id: int, display_name: string, values: list<array{name: string, label: string, value: string|null}>}
     */
    public static function reveal(DataObject $dataObject, DataType $dataType): array
    {
        $dataType->loadMissing('properties');

        return [
            'id' => $dataObject->id,
            'display_name' => $dataObject->display_name,
            'values' => $dataType->properties
                ->map(fn (DataTypeProperty $property): array => [
                    'name' => $property->name,
                    'label' => $property->display_name,
                    'value' => self::plainValue(data_get($dataObject->data, $property->name)),
                ])
                ->values()
                ->all(),
        ];
    }

    private static function plainValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? __('Yes') : __('No'),
            is_array($value) => implode(', ', array_map('strval', array_filter($value, 'is_scalar'))),
            default => trim((string) $value) === '' ? null : trim((string) $value),
        };
    }
}
