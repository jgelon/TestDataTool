<?php

namespace App\Actions\DataObjects;

use App\Models\DataObject;

class UpdateDataObject
{
    public function __construct(private readonly BuildObjectData $buildObjectData) {}

    /**
     * The data type of an object never changes, so only the name and values are updated.
     *
     * @param  array<string, mixed>  $data  submitted property values keyed by property name
     */
    public function handle(DataObject $dataObject, string $displayName, array $data): DataObject
    {
        $dataObject->update([
            'display_name' => $displayName,
            'data' => $this->buildObjectData->handle($dataObject->dataType()->with('properties')->firstOrFail(), $data),
        ]);

        return $dataObject;
    }
}
