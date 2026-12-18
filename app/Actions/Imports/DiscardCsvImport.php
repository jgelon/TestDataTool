<?php

namespace App\Actions\Imports;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObjectImport;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Removes an import from the administration: the record and its files (the file that was
 * still to be imported and the file with skipped rows). Objects that were already created
 * stay, but can no longer be removed as a whole import.
 */
class DiscardCsvImport
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function handle(DataObjectImport $import, User $actor): void
    {
        $this->recordAudit->handle('dataobject.import_discarded', $import->dataType, [
            'file' => $import->original_name,
            'imported_by' => $import->user?->email,
            'status' => $import->health(),
            'created' => $import->created_rows,
            'failed' => $import->failed_rows,
        ], actor: $actor);

        Storage::disk('local')->delete(array_filter([$import->file_path, $import->failed_file_path]));

        $import->delete();
    }
}
