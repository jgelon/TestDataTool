<?php

namespace App\Actions\Imports;

use App\Models\DataObjectImport;
use App\Models\DataType;
use App\Models\User;
use App\Support\CsvFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StartCsvImport
{
    private const PREVIEW_ROWS = 3;

    private const PREVIEW_LENGTH = 80;

    /**
     * Stores the file and reads what the next step needs: the columns, a few example rows and
     * the number of rows. Nothing is imported yet.
     *
     * @throws ImportFileException
     */
    public function handle(UploadedFile $file, DataType $dataType, bool $hasHeader, User $user): DataObjectImport
    {
        $this->removeUnfinishedImportsOf($user);

        $contents = CsvFile::normalize((string) file_get_contents($file->getRealPath()));
        $firstLine = Str::before(ltrim($contents, "\r\n"), "\n");
        $delimiter = CsvFile::detectDelimiter($firstLine);

        $path = 'imports/'.Str::uuid().'.csv';
        Storage::disk('local')->put($path, $contents);

        try {
            return $this->read($path, $file->getClientOriginalName(), $dataType, $hasHeader, $delimiter, $user);
        } catch (ImportFileException $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }

    private function read(string $path, string $originalName, DataType $dataType, bool $hasHeader, string $delimiter, User $user): DataObjectImport
    {
        $handle = fopen(Storage::disk('local')->path($path), 'rb');

        try {
            $headers = null;
            $offset = 0;
            $recordNumber = 0;
            $startRecord = 0;
            $total = 0;
            $columns = 0;
            $preview = [];

            while (($record = CsvFile::read($handle, $delimiter)) !== null) {
                $recordNumber++;

                if (CsvFile::isBlank($record)) {
                    continue;
                }

                if ($hasHeader && $headers === null) {
                    $headers = array_map(fn (?string $name): string => trim((string) $name), $record);
                    $offset = (int) ftell($handle);
                    $startRecord = $recordNumber;
                    $columns = max($columns, count($record));

                    continue;
                }

                $total++;
                $columns = max($columns, count($record));

                if ($total > config('import.max_rows')) {
                    throw new ImportFileException(__('The file has more than :max rows. Split it into smaller files.', ['max' => number_format((int) config('import.max_rows'))]));
                }

                if (count($preview) < self::PREVIEW_ROWS) {
                    $preview[] = array_map(fn (?string $value): string => Str::limit((string) $value, self::PREVIEW_LENGTH), $record);
                }
            }
        } finally {
            fclose($handle);
        }

        if ($total === 0) {
            throw new ImportFileException($hasHeader
                ? __('The file has a header row but no rows with data.')
                : __('The file has no rows with data.'));
        }

        return DataObjectImport::query()->create([
            'user_id' => $user->id,
            'data_type_id' => $dataType->id,
            'original_name' => Str::limit($originalName, 200, ''),
            'file_path' => $path,
            'has_header' => $hasHeader,
            'delimiter' => $delimiter,
            'headers' => $headers,
            'preview' => $preview,
            'column_count' => $columns,
            'status' => DataObjectImport::UPLOADED,
            'total_rows' => $total,
            'file_offset' => $offset,
            'record_number' => $startRecord,
        ]);
    }

    /**
     * Files that were uploaded but never imported are not kept: starting a new import cleans up the old ones.
     */
    private function removeUnfinishedImportsOf(User $user): void
    {
        DataObjectImport::query()
            ->where('user_id', $user->id)
            ->where('status', DataObjectImport::UPLOADED)
            ->get()
            ->each(function (DataObjectImport $import): void {
                if ($import->file_path !== null) {
                    Storage::disk('local')->delete($import->file_path);
                }

                $import->delete();
            });
    }
}
