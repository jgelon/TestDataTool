<?php

namespace App\Http\Resources;

use App\Models\DataObject;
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
            'display_name' => $this->display_name,
            'created_at' => $this->created_at,
        ];
    }
}
