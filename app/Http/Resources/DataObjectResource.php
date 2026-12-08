<?php

namespace App\Http\Resources;

use App\Models\DataObject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A data object including its stored values. Only used where the web
 * application shows the values too (the detail page and after saving).
 *
 * @mixin DataObject
 */
class DataObjectResource extends JsonResource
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
            'data' => $this->data,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
