<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The outcome of a mass import through the API: counts, and for every object (by its position
 * in the request, starting at 0) whether it was created or why it was not.
 */
class ImportResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total' => $this->resource['total'],
            'created' => $this->resource['created'],
            'failed' => $this->resource['failed'],
            'results' => $this->resource['results'],
        ];
    }
}
