<?php

namespace App\Actions\DataTypes;

use App\Enums\ControlType;
use App\Models\DataType;
use Illuminate\Support\Str;

class SyncDataTypeProperties
{
    /**
     * Makes the properties of the data type match the submitted list: properties
     * without an id are created, properties with an id are updated and
     * properties that are no longer listed are removed.
     *
     * @param  list<array<string, mixed>>  $properties
     */
    public function handle(DataType $dataType, array $properties): void
    {
        $properties = array_values($properties);
        $propertyIds = array_filter(array_column($properties, 'id'));

        $dataType->properties()->whereNotIn('id', $propertyIds)->delete();

        // Free up the names first, so properties can swap names within one update.
        foreach ($dataType->properties()->whereIn('id', $propertyIds)->get() as $existingProperty) {
            $existingProperty->update(['name' => 'editing-'.Str::uuid()]);
        }

        foreach ($properties as $sortOrder => $property) {
            $attributes = $this->propertyAttributes($property, $sortOrder);
            $propertyId = $property['id'] ?? null;

            if ($propertyId !== null) {
                $dataType->properties()
                    ->whereKey($propertyId)
                    ->firstOrFail()
                    ->update($attributes);

                continue;
            }

            $dataType->properties()->create($attributes);
        }
    }

    /**
     * @param  array<string, mixed>  $property
     * @return array<string, mixed>
     */
    private function propertyAttributes(array $property, int $sortOrder): array
    {
        $hasOptions = in_array($property['control_type'], [
            ControlType::DROPDOWN->value,
            ControlType::RADIO->value,
        ], true);

        return [
            'name' => $property['name'],
            'display_name' => $property['display_name'],
            'storage_type' => $property['storage_type'],
            'control_type' => $property['control_type'],
            'required' => $property['required'] ?? false,
            'searchable' => $property['searchable'] ?? true,
            'sortable' => $property['sortable'] ?? false,
            'unique_value' => $property['unique_value'] ?? false,
            'masked' => $property['masked'] ?? false,
            'options' => $hasOptions && ($property['options'] ?? []) !== []
                ? $property['options']
                : null,
            'sort_order' => $sortOrder,
        ];
    }
}
