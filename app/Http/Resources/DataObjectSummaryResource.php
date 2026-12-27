<?php

namespace App\Http\Resources;

use App\Models\DataObject;
use App\Support\ValueMasker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A data object in a list: without its stored values.
 *
 * @mixin DataObject
 */
class DataObjectSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'data_type_id' => $this->data_type_id,
            'display_name' => $this->valuesVisibleTo($request->user())
                ? $this->display_name
                : ValueMasker::mask($this->display_name),
            'created_at' => $this->created_at,
        ];
    }
}
