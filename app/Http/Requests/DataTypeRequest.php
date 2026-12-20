<?php

namespace App\Http\Requests;

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DataTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dataType = $this->route('datatype');
        $uniqueNameRule = Rule::unique('data_types', 'name');
        $propertyIdRules = ['prohibited'];

        if ($dataType instanceof DataType) {
            $uniqueNameRule = $uniqueNameRule->ignore($dataType);
            $propertyIdRules = [
                'sometimes',
                'required',
                'integer',
                'distinct',
                Rule::exists('data_type_properties', 'id')
                    ->where('data_type_id', $dataType->getKey()),
            ];
        }

        return [
            'name' => ['required', 'string', 'max:255', 'alpha_dash', $uniqueNameRule],
            'display_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'properties' => ['required', 'array', 'list', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'properties.*' => [
                'required',
                'array:id,name,display_name,storage_type,control_type,required,searchable,show_in_results,sortable,unique_value,masked,options',
            ],
            'properties.*.id' => $propertyIdRules,
            'properties.*.name' => ['required', 'string', 'max:255', 'alpha_dash', 'distinct:ignore_case'],
            'properties.*.display_name' => ['required', 'string', 'max:255'],
            'properties.*.storage_type' => ['required', Rule::enum(StorageType::class)],
            'properties.*.control_type' => ['required', Rule::enum(ControlType::class)],
            'properties.*.required' => ['sometimes', 'boolean'],
            'properties.*.searchable' => ['sometimes', 'boolean'],
            'properties.*.show_in_results' => ['sometimes', 'boolean'],
            'properties.*.sortable' => ['sometimes', 'boolean'],
            'properties.*.unique_value' => ['sometimes', 'boolean'],
            'properties.*.masked' => ['sometimes', 'boolean'],
            'properties.*.options' => ['nullable', 'array'],
            'properties.*.options.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $properties = $this->input('properties', []);

        if (! is_array($properties)) {
            return;
        }

        foreach ($properties as $index => $property) {
            if (! is_array($property)) {
                continue;
            }

            $options = $property['options'] ?? [];

            if (is_string($options)) {
                $options = preg_split('/[\r\n,]+/', $options) ?: [];
                $options = array_values(array_filter(
                    array_map('trim', $options),
                    static fn (string $option): bool => $option !== ''
                ));
            }

            $properties[$index]['options'] = $options;
        }

        $this->merge(['properties' => $properties]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $properties = $this->input('properties', []);

                if (! is_array($properties)) {
                    return;
                }

                foreach ($properties as $index => $property) {
                    if (! is_array($property) || $validator->errors()->has("properties.{$index}.control_type")) {
                        continue;
                    }

                    if (
                        in_array($property['control_type'] ?? null, [
                            ControlType::DROPDOWN->value,
                            ControlType::RADIO->value,
                        ], true)
                        && empty($property['options'])
                    ) {
                        $validator->errors()->add(
                            "properties.{$index}.options",
                            __('Add at least one option for dropdown and radio controls.')
                        );
                    }
                }
            },
        ];
    }
}
