<?php

namespace App\Actions\DataTypes;

use App\Actions\Audit\RecordAudit;
use App\Enums\ControlType;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Support\UniqueValueIndex;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SyncDataTypeProperties
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly UniqueValueIndex $uniqueValueIndex,
    ) {}

    /**
     * Makes the properties of the data type match the submitted list: properties
     * without an id are created, properties with an id are updated and
     * properties that are no longer listed are removed.
     *
     * @param  list<array<string, mixed>>  $properties
     */
    public function handle(DataType $dataType, array $properties): void
    {
        $before = $dataType->properties()->get()->keyBy('id');
        $namesBefore = $before->pluck('name')->all();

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

        $namesAfter = $dataType->properties()->pluck('name')->all();
        $added = array_values(array_diff($namesAfter, $namesBefore));
        $removed = array_values(array_diff($namesBefore, $namesAfter));

        $changed = $this->changedProperties($before, $dataType);

        // Which values have to be unique, or how they are compared, may have changed.
        if (collect($changed)->contains(fn (array $fields): bool => isset($fields['unique_value']) || isset($fields['storage_type']))) {
            $this->uniqueValueIndex->rebuild($dataType);
        }

        if ($added !== [] || $removed !== [] || $changed !== []) {
            $this->recordAudit->handle('datatype.properties_changed', $dataType, array_filter([
                'added' => $added,
                'removed' => $removed,
                'changed' => $changed,
            ]));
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
            'show_in_results' => $property['show_in_results'] ?? true,
            'sortable' => $property['sortable'] ?? false,
            'unique_value' => $property['unique_value'] ?? false,
            'masked' => $property['masked'] ?? false,
            'options' => $hasOptions && ($property['options'] ?? []) !== []
                ? $property['options']
                : null,
            'sort_order' => $sortOrder,
        ];
    }

    /**
     * What changed on the properties that existed before, as `property => [field => "old → new"]`.
     *
     * @param  Collection<int, DataTypeProperty>  $before
     * @return array<string, array<string, string>>
     */
    private function changedProperties($before, DataType $dataType): array
    {
        $changed = [];

        foreach ($dataType->properties()->get() as $property) {
            $old = $before->get($property->id);

            if ($old === null) {
                continue;
            }

            $fields = [];

            foreach (['name', 'display_name', 'storage_type', 'control_type', 'required', 'searchable', 'show_in_results', 'sortable', 'unique_value', 'masked', 'options'] as $field) {
                $from = $old->getAttribute($field);
                $to = $property->getAttribute($field);

                if ($from !== $to) {
                    $fields[$field] = $this->show($from).' → '.$this->show($to);
                }
            }

            if ($fields !== []) {
                $changed[$old->name] = $fields;
            }
        }

        return $changed;
    }

    private function show(mixed $value): string
    {
        return match (true) {
            $value instanceof \BackedEnum => (string) $value->value,
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $value === null || $value === '' => '—',
            default => (string) $value,
        };
    }
}
