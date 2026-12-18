<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
