<?php

namespace App\Support;

use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Validation\Rule;

/**
 * The validation rules for the name and values of a data object of a given data type.
 * One place for the form, the API and the mass import, so they accept the same values.
 */
class DataObjectRules
{
    /**
     * @param  DataObject|null  $ignore  the object being edited, which may keep its own values
     * @return array<string, list<mixed>>
     */
    public static function for(DataType $dataType, ?DataObject $ignore = null): array
    {
        $dataType->loadMissing('properties');

        $propertyNames = $dataType->properties->pluck('name')->all();
        $rules = [
            'display_name' => ['required', 'string', 'max:255'],
            'data' => ['nullable', 'array'],
        ];

        if ($propertyNames !== []) {
            $rules['data'][] = 'array:'.implode(',', $propertyNames);
        }

        foreach ($dataType->properties as $property) {
            $fieldRules = [$property->required ? 'required' : 'nullable'];

            $fieldRules = array_merge($fieldRules, match ($property->storage_type) {
                StorageType::STRING => ['string', 'max:255'],
                StorageType::TEXT => ['string', 'max:5000'],
                StorageType::INTEGER => ['integer'],
                StorageType::DECIMAL => ['numeric'],
                StorageType::BOOLEAN => ['boolean'],
                StorageType::DATE => ['date'],
                StorageType::DATETIME => ['date'],
            });

            if (in_array($property->control_type->value, ['dropdown', 'radio'], true)) {
                $fieldRules[] = Rule::in($property->options ?? []);
            }

            if (UniquePropertyValue::applies($property)) {
                $fieldRules[] = new UniquePropertyValue($dataType, $property, $ignore);
            }

            $rules['data.'.$property->name] = $fieldRules;
        }

        return $rules;
    }
}
