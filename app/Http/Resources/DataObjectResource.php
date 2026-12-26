<?php

namespace App\Http\Resources;

use App\Models\DataObject;
use App\Support\ValueMasker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A data object including its values. They are unmasked for somebody who may see them
 * (see DataObject::valuesVisibleTo()), and in the response to creating an object, which
 * only returns what was just sent. Otherwise masked properties and the name are masked.
 *
 * @mixin DataObject
 */
class DataObjectResource extends JsonResource
{
    /**
     * The stored values are themselves under a `data` key, and Laravel does not
     * wrap a resource that already has one, so the wrapping is done here to keep
     * the response shaped like every other: `{"data": {..., "data": {...}}}`.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $visible = $this->wasRecentlyCreated || $this->valuesVisibleTo($request->user());

        return [
            'data' => [
                'id' => $this->id,
                'data_type_id' => $this->data_type_id,
                'display_name' => $visible ? $this->display_name : ValueMasker::mask($this->display_name),
                'data' => $visible ? $this->data : $this->maskedData(),
                'masked' => ! $visible,
                'created_at' => $this->created_at,
                'updated_at' => $this->updated_at,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function maskedData(): array
    {
        $data = [];

        foreach ($this->dataType->properties as $property) {
            $value = $this->data[$property->name] ?? null;
            $data[$property->name] = $property->masked ? ValueMasker::mask($value, $property->storage_type) : $value;
        }

        return $data;
    }
}
