<?php

namespace App\Http\Requests;

use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DataObjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dataObject = $this->route('dataObject');
        $dataTypeId = $dataObject instanceof DataObject
            ? $dataObject->data_type_id
            : filter_var($this->input('data_type_id'), FILTER_VALIDATE_INT);
        $dataType = $dataTypeId === false
            ? null
            : DataType::query()->with('properties')->find($dataTypeId);
        $propertyNames = $dataType?->properties->pluck('name')->all() ?? [];
        $rules = [
            'data_type_id' => $dataObject instanceof DataObject
                ? ['prohibited']
                : ['required', 'integer', 'exists:data_types,id'],
            'display_name' => ['required', 'string', 'max:255'],
            'data' => ['nullable', 'array'],
        ];

        if ($propertyNames !== []) {
            $rules['data'][] = 'array:'.implode(',', $propertyNames);
        }

        foreach ($dataType?->properties ?? [] as $property) {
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

            $rules['data.'.$property->name] = $fieldRules;
        }

        return $rules;
    }
}
