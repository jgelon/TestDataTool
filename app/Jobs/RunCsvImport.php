<?php

namespace App\Jobs;

use App\Actions\Imports\ProcessCsvImportChunk;
use App\Models\DataObjectImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs a CSV import in the background on a queue worker, so the browser does not have to
 * stay open.
 *
 * A run handles chunks of rows for a limited time and then queues itself again, so no run
 * gets near the time limit of the worker. Progress is kept by ProcessCsvImportChunk, the
 * same code that the browser-driven import uses, so a stopped worker never loses anything:
 * the import page then offers to carry on in the browser.
 */
class RunCsvImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public readonly int $importId) {}

    /**
     * Whether imports are handed to the queue: switched on with IMPORT_QUEUE, and only with a
     * real queue connection (with the "sync" connection the job would run inside the request).
     */
    public static function enabled(): bool
    {
        return (bool) config('import.queue') && config('queue.default') !== 'sync';
    }

    public function handle(ProcessCsvImportChunk $processChunk): void
    {
        $import = DataObjectImport::query()->find($this->importId);

        if ($import === null || $import->status !== DataObjectImport::RUNNING) {
            return;
        }

        $deadline = microtime(true) + max(1, (int) config('import.job_seconds'));
        $progressed = false;

        do {
            $before = $import->processed_rows;
            $import = $processChunk->handle($import);
            $madeProgress = $import->processed_rows > $before;
            $progressed = $progressed || $madeProgress;
        } while ($madeProgress && $import->status === DataObjectImport::RUNNING && microtime(true) < $deadline);

        if ($import->status !== DataObjectImport::RUNNING) {
            return;
        }

        // Nothing was handled when somebody else (the browser) is busy with the import: look again in a moment.
        $next = self::dispatch($this->importId);

        if (! $progressed) {
            $next->delay(now()->addSeconds(3));
        }
    }

    /**
     * When the worker gives up, the import page notices that nothing moves and offers to continue in the browser.
     */
    public function failed(Throwable $exception): void
    {
        DataObjectImport::query()->whereKey($this->importId)->update([
            'queued_at' => null,
            'failure' => Str::limit($exception->getMessage(), 500),
        ]);

        report($exception);
    }
}
