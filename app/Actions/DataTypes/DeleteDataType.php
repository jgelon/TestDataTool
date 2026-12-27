<?php

namespace App\Actions\DataTypes;

use App\Models\DataObjectClaim;
use App\Models\DataType;
use Illuminate\Support\Facades\DB;

class DeleteDataType
{
    /**
     * Deletes the type with its objects, unless somebody holds a claim on one of them.
     *
     * @throws DataTypeHasClaims
     */
    public function handle(DataType $dataType): void
    {
        DB::transaction(function () use ($dataType): void {
            $claimed = DataObjectClaim::query()
                ->whereHas('dataObject', fn ($query) => $query->where('data_type_id', $dataType->id))
                ->exists();

            if ($claimed) {
                throw new DataTypeHasClaims;
            }

            $dataType->delete();
        });
    }
}
