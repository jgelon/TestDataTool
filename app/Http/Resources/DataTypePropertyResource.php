<?php

namespace App\Http\Resources;

use App\Models\DataTypeProperty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DataTypeProperty
 */
class DataTypePropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'storage_type' => $this->storage_type->value,
            'control_type' => $this->control_type->value,
            'required' => $this->required,
            'searchable' => $this->searchable,
            'show_in_results' => $this->show_in_results,
            'sortable' => $this->sortable,
            'unique_value' => $this->unique_value,
            'masked' => $this->masked,
            'options' => $this->options,
            'sort_order' => $this->sort_order,
        ];
    }
}
