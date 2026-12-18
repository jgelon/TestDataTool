<?php

namespace App\Actions\Imports;

use App\Actions\Audit\RecordAudit;
use App\Jobs\RunCsvImport;
use App\Models\DataObjectImport;
use App\Models\User;

/**
 * Starts a stopped import again where it stopped: nothing is imported twice, because the
 * import remembers how far it got.
 */
class ResumeCsvImport
{
    public const QUEUED = 'queued';

    public const BROWSER = 'browser';

    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * With a queue worker switched on the import is handed to the queue again. Otherwise it is
     * driven by a browser, which is the one of the person who resumes it: they are sent to the
     * import page, which carries on.
     *
     * @return self::QUEUED|self::BROWSER
     *
     * @throws ImportFileException when there is nothing to resume
     */
    public function handle(DataObjectImport $import, User $actor): string
    {
        if ($import->status !== DataObjectImport::RUNNING) {
            throw new ImportFileException(__('Only an import that has started and is not finished can be resumed.'));
        }

        if (! $import->fileAvailable()) {
            throw new ImportFileException(__('The uploaded file is no longer available, so this import cannot be resumed. Remove it and upload the file again.'));
        }

        $mode = RunCsvImport::enabled() ? self::QUEUED : self::BROWSER;

        $import->forceFill(['failure' => null, 'queued_at' => $mode === self::QUEUED ? now() : null])->save();
        $import->touch();

        if ($mode === self::QUEUED) {
            RunCsvImport::dispatch($import->id);
        }

        $this->recordAudit->handle('dataobject.import_resumed', $import->dataType, [
            'file' => $import->original_name,
            'imported_by' => $import->user?->email,
            'handled' => $import->processed_rows.' / '.$import->total_rows,
            'mode' => $mode,
        ], actor: $actor);

        return $mode;
    }
}
