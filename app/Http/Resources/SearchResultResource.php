<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One search result, as produced by SearchDataObjects: the property values
 * are already masked there, so nothing sensitive can be added here.
 */
class SearchResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'display_name' => $this->resource['display_name'],
            'claimed' => $this->resource['claimed'],
            'values' => $this->resource['values'],
        ];
    }
}
