<?php

namespace App\Actions\DataTypes;

use App\Models\DataType;
use Illuminate\Support\Facades\DB;

class UpdateDataType
{
    public function __construct(private readonly SyncDataTypeProperties $syncProperties) {}

    /**
     * @param  array<string, mixed>  $validated  validated data type fields, including its `properties`
     */
    public function handle(DataType $dataType, array $validated): DataType
    {
        return DB::transaction(function () use ($dataType, $validated): DataType {
            $dataType->update([
                'name' => $validated['name'],
                'display_name' => $validated['display_name'],
                'is_active' => $validated['is_active'] ?? $dataType->is_active,
                'description' => $validated['description'] ?? null,
            ]);

            $this->syncProperties->handle($dataType, $validated['properties']);

            return $dataType;
        });
    }
}
