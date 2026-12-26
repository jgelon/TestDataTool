<?php

namespace App\Http\Requests;

use App\Models\DataType;
use Illuminate\Validation\Validator;

/**
 * The same criteria as a search, plus what is recorded with the claim.
 */
class ClaimNextRequest extends SearchRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'test_ids' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * A search ignores a filter it does not know. Here that would claim an object that does not
     * match what was asked for, so it is refused.
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $dataType = DataType::query()->with('properties')->findOrFail($this->integer('data_type'));

                foreach (['filters' => false, 'ranges' => true] as $key => $isRange) {
                    foreach (array_keys((array) $this->input($key, [])) as $name) {
                        $property = $dataType->properties->firstWhere('name', $name);

                        if ($property === null || ! $property->isFilterable() || $property->usesRangeFilter() !== $isRange) {
                            $validator->errors()->add("$key.$name", __('This property cannot be filtered on this way.'));
                        }
                    }
                }
            },
        ];
    }
}
