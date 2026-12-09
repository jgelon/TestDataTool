<?php

namespace App\Actions\DataTypes;

use App\Models\DataType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateDataType
{
    public function __construct(private readonly SyncDataTypeProperties $syncProperties) {}

    /**
     * @param  array<string, mixed>  $validated  validated data type fields, including its `properties`
     */
    public function handle(array $validated, ?User $creator): DataType
    {
        return DB::transaction(function () use ($validated, $creator): DataType {
            $dataType = DataType::create([
                'name' => $validated['name'],
                'display_name' => $validated['display_name'],
                'is_active' => $validated['is_active'] ?? true,
                'description' => $validated['description'] ?? null,
                'created_by' => $creator?->getAuthIdentifier(),
            ]);

            $this->syncProperties->handle($dataType, $validated['properties']);

            return $dataType;
        });
    }
}
