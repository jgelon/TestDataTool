<?php

namespace App\Actions\DataObjects;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\User;
use App\Support\DataObjectRules;
use Illuminate\Support\Facades\Validator;

/**
 * Creates many data objects at once, each validated with the same rules as the form and
 * the API. Rows that are not valid are skipped and reported; the others are created.
 *
 * Callers (the CSV import and the API) record one audit line for the whole batch, so no
 * line is written for every object.
 */
class ImportDataObjects
{
    public function __construct(private readonly CreateDataObject $createDataObject) {}

    /**
     * @param  array<int|string, array{display_name?: mixed, data?: mixed}>  $rows  keyed by a row number or position that is returned with the result
     * @return array<int|string, array{status: 'created', id: int}|array{status: 'failed', errors: list<string>}>
     */
    public function handle(DataType $dataType, array $rows, User $creator): array
    {
        $dataType->loadMissing('properties');
        $rules = DataObjectRules::for($dataType);
        $results = [];

        DataObject::withoutAuditing(function () use ($dataType, $rows, $creator, $rules, &$results): void {
            foreach ($rows as $key => $row) {
                $input = [
                    'display_name' => $row['display_name'] ?? null,
                    'data' => $row['data'] ?? [],
                ];

                $validator = Validator::make($input, $rules);

                if ($validator->fails()) {
                    $results[$key] = ['status' => 'failed', 'errors' => $validator->errors()->all()];

                    continue;
                }

                $validated = $validator->validated();
                $object = $this->createDataObject->handle($dataType, $validated['display_name'], $validated['data'] ?? [], $creator);

                $results[$key] = ['status' => 'created', 'id' => $object->id];
            }
        });

        return $results;
    }
}
