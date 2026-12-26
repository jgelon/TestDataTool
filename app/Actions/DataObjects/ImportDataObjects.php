<?php

namespace App\Actions\DataObjects;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\User;
use App\Support\DataObjectRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
     * @param  int|null  $importId  the CSV import the objects belong to, if any
     * @return array<int|string, array{status: 'created', id: int}|array{status: 'failed', errors: list<string>}>
     */
    public function handle(DataType $dataType, array $rows, User $creator, ?int $importId = null): array
    {
        $dataType->loadMissing('properties');
        $rules = DataObjectRules::for($dataType);
        $results = [];

        DataObject::withoutAuditing(function () use ($dataType, $rows, $creator, $importId, $rules, &$results): void {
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

                try {
                    $object = $this->createDataObject->handle($dataType, $validated['display_name'], $validated['data'] ?? [], $creator, $importId);
                } catch (ValidationException $exception) {
                    // Somebody saved the same unique value after the check above.
                    $results[$key] = ['status' => 'failed', 'errors' => Arr::flatten($exception->errors())];

                    continue;
                }

                $results[$key] = ['status' => 'created', 'id' => $object->id];
            }
        });

        return $results;
    }
}
