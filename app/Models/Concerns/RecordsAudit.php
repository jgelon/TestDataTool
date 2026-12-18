<?php

namespace App\Models\Concerns;

use App\Actions\Audit\RecordAudit;
use Illuminate\Support\Str;

/**
 * Adds a line to the audit trail when the model is created, changed or deleted.
 * The model names its events with auditName(): 'datatype' gives datatype.created and so on.
 */
trait RecordsAudit
{
    /**
     * Facts to keep about a record that is about to be deleted.
     *
     * @var array<string, mixed>
     */
    protected array $auditContext = [];

    /**
     * Set while a mass operation runs and records one summary line of its own instead.
     */
    protected static bool $auditPaused = false;

    abstract public function auditName(): string;

    /**
     * Runs the callback without a line per created, changed or deleted record.
     */
    public static function withoutAuditing(callable $callback): mixed
    {
        $before = self::$auditPaused;
        self::$auditPaused = true;

        try {
            return $callback();
        } finally {
            self::$auditPaused = $before;
        }
    }

    public static function bootRecordsAudit(): void
    {
        static::created(function (self $model): void {
            if (self::$auditPaused) {
                return;
            }

            app(RecordAudit::class)->handle($model->auditName().'.created', $model);
        });

        static::updated(function (self $model): void {
            if (self::$auditPaused) {
                return;
            }

            $changes = $model->auditChanges();

            if ($changes !== []) {
                app(RecordAudit::class)->handle($model->auditName().'.updated', $model, ['changes' => $changes]);
            }
        });

        static::deleting(function (self $model): void {
            $model->auditContext = $model->auditDeletionContext();
        });

        static::deleted(function (self $model): void {
            if (self::$auditPaused) {
                return;
            }

            app(RecordAudit::class)->handle($model->auditName().'.deleted', $model, $model->auditContext);
        });
    }

    /**
     * What changed, as `field => "old → new"`. Long text is shortened.
     *
     * @return array<string, string>
     */
    public function auditChanges(): array
    {
        $changes = [];

        foreach (array_keys($this->getChanges()) as $field) {
            if (in_array($field, $this->auditIgnoredFields(), true)) {
                continue;
            }

            $changes[$field] = $this->auditValue($this->getOriginal($field)).' → '.$this->auditValue($this->getAttribute($field));
        }

        return $changes;
    }

    /**
     * Fields whose values are not listed in the audit trail.
     *
     * @return list<string>
     */
    protected function auditIgnoredFields(): array
    {
        return ['updated_at'];
    }

    /**
     * @return array<string, mixed>
     */
    public function auditDeletionContext(): array
    {
        return [];
    }

    protected function auditValue(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 100),
            $value === null || $value === '' => '—',
            default => Str::limit((string) $value, 100),
        };
    }
}
