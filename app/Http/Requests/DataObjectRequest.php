<?php

namespace App\Http\Requests;

use App\Models\DataObject;
use App\Models\DataType;
use App\Support\DataObjectRules;
use Illuminate\Foundation\Http\FormRequest;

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

        $rules = [
            'data_type_id' => $dataObject instanceof DataObject
                ? ['prohibited']
                : ['required', 'integer', 'exists:data_types,id'],
        ];

        if ($dataType === null) {
            return $rules + [
                'display_name' => ['required', 'string', 'max:255'],
                'data' => ['nullable', 'array'],
            ];
        }

        return $rules + DataObjectRules::for($dataType, $dataObject instanceof DataObject ? $dataObject : null);
    }
}
