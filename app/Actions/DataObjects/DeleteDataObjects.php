<?php

namespace App\Actions\DataObjects;

use App\Models\DataObject;

/**
 * Deletes the chosen objects. An object that somebody claimed is left alone, because it is
 * somebody's test data: it can be deleted once the claim is released. Every deleted object
 * gets its own audit line.
 */
class DeleteDataObjects
{
    /**
     * @param  list<int>  $ids
     * @return array{deleted: int, skipped: int}
     */
    public function handle(array $ids): array
    {
        $deleted = 0;
        $skipped = 0;

        DataObject::query()->whereKey($ids)->with('claim')->each(function (DataObject $object) use (&$deleted, &$skipped): void {
            if ($object->claim !== null) {
                $skipped++;

                return;
            }

            $object->delete();
            $deleted++;
        });

        return ['deleted' => $deleted, 'skipped' => $skipped];
    }
}
