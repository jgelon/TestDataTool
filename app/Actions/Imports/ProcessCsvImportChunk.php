<?php

namespace App\Actions\Imports;

use App\Actions\Audit\RecordAudit;
use App\Actions\DataObjects\ImportDataObjects;
use App\Enums\StorageType;
use App\Models\DataObjectImport;
use App\Support\CsvFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ProcessCsvImportChunk
{
    public function __construct(
        private readonly ImportDataObjects $importDataObjects,
        private readonly RecordAudit $recordAudit,
    ) {}

    /**
     * Imports the next batch of rows and remembers where it stopped, so the import can be
     * followed step by step and carried on after an interruption. Calling it for a finished
     * import, or while another call is busy with the same import, changes nothing.
     */
    public function handle(DataObjectImport $import): DataObjectImport
    {
        $lock = Cache::lock('data-object-import-'.$import->id, 120);

        if (! $lock->get()) {
            return $import->refresh();
        }

        try {
            $import->refresh();

            if ($import->status !== DataObjectImport::RUNNING || $import->file_path === null) {
                return $import;
            }

            $this->process($import);
        } finally {
            $lock->release();
        }

        return $import;
    }

    private function process(DataObjectImport $import): void
    {
        $dataType = $import->dataType()->with('properties')->firstOrFail();
        $mapping = (array) $import->mapping;
        $path = Storage::disk('local')->path($import->file_path);

        $handle = fopen($path, 'rb');
        fseek($handle, $import->file_offset);

        $booleans = $dataType->properties->where('storage_type', StorageType::BOOLEAN)->pluck('name')->all();

        $rows = [];
        $recordNumber = $import->record_number;
        $finished = false;

        try {
            while (count($rows) < (int) config('import.chunk_size')) {
                $record = CsvFile::read($handle, $import->delimiter);

                if ($record === null) {
                    $finished = true;

                    break;
                }

                $recordNumber++;

                if (CsvFile::isBlank($record)) {
                    continue;
                }

                $rows[$recordNumber] = $this->toRow($record, $mapping, $booleans);
            }

            $offset = (int) ftell($handle);
        } finally {
            fclose($handle);
        }

        $results = $rows === [] ? [] : $this->importDataObjects->handle($dataType, $rows, $import->user, $import->id);

        $created = 0;
        $failed = 0;
        $errors = (array) $import->errors;

        foreach ($results as $row => $result) {
            if ($result['status'] === 'created') {
                $created++;

                continue;
            }

            $failed++;

            if (count($errors) < config('import.max_kept_errors')) {
                $errors[] = ['row' => $row, 'messages' => $result['errors']];
            }
        }

        $import->forceFill([
            'file_offset' => $offset,
            'record_number' => $recordNumber,
            'processed_rows' => $import->processed_rows + count($rows),
            'created_rows' => $import->created_rows + $created,
            'failed_rows' => $import->failed_rows + $failed,
            'errors' => $errors === [] ? null : $errors,
        ]);

        if ($finished || $import->processed_rows >= $import->total_rows) {
            $this->finish($import);
        }

        $import->save();
    }

    /**
     * @param  list<string|null>  $record
     * @param  array<int|string, string>  $mapping  column index => 'display_name' | 'property:<name>' | ''
     * @param  list<string>  $booleans  names of the boolean properties
     * @return array{display_name: string|null, data: array<string, mixed>}
     */
    private function toRow(array $record, array $mapping, array $booleans): array
    {
        $row = ['display_name' => null, 'data' => []];

        foreach ($mapping as $column => $target) {
            if ($target === '' || $target === null) {
                continue;
            }

            $value = isset($record[(int) $column]) ? trim($record[(int) $column]) : '';

            if ($target === 'display_name') {
                $row['display_name'] = $value === '' ? null : $value;

                continue;
            }

            $property = substr($target, strlen('property:'));
            $row['data'][$property] = $this->normalize($value, in_array($property, $booleans, true));
        }

        return $row;
    }

    /**
     * Empty cells are no value. Yes/no words are understood for boolean properties, in English and Dutch.
     */
    private function normalize(string $value, bool $boolean): ?string
    {
        if ($value === '') {
            return null;
        }

        if (! $boolean) {
            return $value;
        }

        return match (strtolower($value)) {
            'true', 'yes', 'y', 'ja', 'j', 'waar' => '1',
            'false', 'no', 'n', 'nee', 'onwaar' => '0',
            default => $value,
        };
    }

    private function finish(DataObjectImport $import): void
    {
        Storage::disk('local')->delete($import->file_path);

        $import->forceFill([
            'status' => DataObjectImport::COMPLETED,
            'file_path' => null,
            'completed_at' => now(),
        ]);

        $this->recordAudit->handle('dataobject.imported', $import->dataType, [
            'file' => $import->original_name,
            'created' => $import->created_rows,
            'failed' => $import->failed_rows,
        ], actor: $import->user);
    }
}
