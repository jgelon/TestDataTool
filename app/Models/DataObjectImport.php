<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A mass import of data objects from a CSV file, followed step by step so that its
 * progress can be shown and an interrupted import can continue where it stopped.
 */
class DataObjectImport extends Model
{
    public const UPLOADED = 'uploaded';

    public const RUNNING = 'running';

    public const COMPLETED = 'completed';

    protected $fillable = [
        'user_id',
        'data_type_id',
        'original_name',
        'file_path',
        'failed_file_path',
        'has_header',
        'delimiter',
        'headers',
        'preview',
        'column_count',
        'mapping',
        'status',
        'total_rows',
        'processed_rows',
        'created_rows',
        'failed_rows',
        'file_offset',
        'record_number',
        'errors',
        'failure',
        'completed_at',
        'queued_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'has_header' => 'boolean',
            'headers' => 'array',
            'preview' => 'array',
            'mapping' => 'array',
            'errors' => 'array',
            'completed_at' => 'datetime',
            'queued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DataType, $this>
     */
    public function dataType(): BelongsTo
    {
        return $this->belongsTo(DataType::class);
    }

    /**
     * @return HasMany<DataObject, $this>
     */
    public function objects(): HasMany
    {
        return $this->hasMany(DataObject::class);
    }

    /**
     * Whether a queue worker (not the browser) is running the import.
     */
    public function isQueued(): bool
    {
        return $this->queued_at !== null && ! $this->isCompleted();
    }

    /**
     * Running, but stopped by an error or without progress for a while.
     */
    public function needsAttention(): bool
    {
        return $this->status === self::RUNNING
            && ($this->failure !== null || $this->updated_at->lt(now()->subMinutes(max(1, (int) config('import.stalled_minutes')))));
    }

    /**
     * What an administrator wants to know: uploaded, running, stalled, failed or completed.
     */
    public function health(): string
    {
        if ($this->status === self::RUNNING && $this->failure !== null) {
            return 'failed';
        }

        return $this->needsAttention() ? 'stalled' : $this->status;
    }

    /**
     * Whether the uploaded file that is still to be imported is there.
     */
    public function fileAvailable(): bool
    {
        return $this->file_path !== null && Storage::disk('local')->exists($this->file_path);
    }

    public function hasSkippedFile(): bool
    {
        return $this->failed_file_path !== null && Storage::disk('local')->exists($this->failed_file_path);
    }

    /**
     * @param  Builder<DataObjectImport>  $query
     */
    public function scopeNeedingAttention(Builder $query): void
    {
        $query->where('status', self::RUNNING)->where(function (Builder $query): void {
            $query->whereNotNull('failure')
                ->orWhere('updated_at', '<', now()->subMinutes(max(1, (int) config('import.stalled_minutes'))));
        });
    }

    public function isCompleted(): bool
    {
        return $this->status === self::COMPLETED;
    }

    public function percentage(): int
    {
        return $this->total_rows === 0 ? 100 : (int) floor($this->processed_rows / $this->total_rows * 100);
    }

    /**
     * What the progress display needs.
     *
     * @return array{status: string, total: int, processed: int, created: int, failed: int, percentage: int}
     */
    public function progress(): array
    {
        return [
            'status' => $this->status,
            'total' => $this->total_rows,
            'processed' => $this->processed_rows,
            'created' => $this->created_rows,
            'failed' => $this->failed_rows,
            'percentage' => $this->percentage(),
        ];
    }
}
