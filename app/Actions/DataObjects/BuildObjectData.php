<?php

namespace App\Actions\DataObjects;

use App\Enums\StorageType;
use App\Models\DataType;
use App\Models\DataTypeProperty;

class BuildObjectData
{
    /**
     * Reduces submitted values to the properties of the data type, with a
     * value (or null) for every property.
     *
     * @param  array<string, mixed>  $submittedData
     * @return array<string, mixed>
     */
    public function handle(DataType $dataType, array $submittedData): array
    {
        return $dataType->properties
            ->mapWithKeys(function (DataTypeProperty $property) use ($submittedData): array {
                $value = $submittedData[$property->name] ?? null;

                if ($property->storage_type === StorageType::BOOLEAN && $value !== null) {
                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                }

                return [$property->name => $value];
            })
            ->all();
    }
}
