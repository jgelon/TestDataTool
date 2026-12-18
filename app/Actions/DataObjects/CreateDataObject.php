<?php

namespace App\Actions\DataObjects;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\User;

class CreateDataObject
{
    public function __construct(private readonly BuildObjectData $buildObjectData) {}

    /**
     * @param  array<string, mixed>  $data  submitted property values keyed by property name
     */
    public function handle(DataType $dataType, string $displayName, array $data, ?User $creator, ?int $importId = null): DataObject
    {
        return $dataType->objects()->create([
            'display_name' => $displayName,
            'data' => $this->buildObjectData->handle($dataType, $data),
            'created_by' => $creator?->getAuthIdentifier(),
            'data_object_import_id' => $importId,
        ]);
    }
}
