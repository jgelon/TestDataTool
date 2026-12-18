<?php

namespace App\Actions\DataObjects;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObject;
use App\Models\DataObjectImport;
use App\Models\User;

/**
 * Undoes a CSV import by deleting the objects it created, for instance after importing the
 * wrong file. Objects that somebody claimed in the meantime stay. One audit line is written
 * for the whole removal, like the import wrote one for the whole import.
 */
class DeleteImportedObjects
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * @return array{deleted: int, skipped: int}
     */
    public function handle(DataObjectImport $import, User $actor): array
    {
        $objects = DataObject::query()->where('data_object_import_id', $import->id);

        $skipped = (clone $objects)->whereHas('claim')->count();
        $deleted = $objects->whereDoesntHave('claim')->delete();

        $this->recordAudit->handle('dataobject.import_removed', $import->dataType, array_filter([
            'file' => $import->original_name,
            'deleted' => $deleted,
            'skipped_because_claimed' => $skipped,
        ]), actor: $actor);

        return ['deleted' => $deleted, 'skipped' => $skipped];
    }
}
