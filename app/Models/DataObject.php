<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Support\UniqueValueIndex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DataObject extends Model
{
    use RecordsAudit {
        auditChanges as private auditChangesWithoutData;
    }

    protected $fillable = [
        'data_type_id',
        'display_name',
        'data',
        'created_by',
        'data_object_import_id',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(fn (DataObject $dataObject) => app(UniqueValueIndex::class)->record($dataObject));
    }

    /**
     * In a transaction, so an object whose unique value turns out to be taken is not kept.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(fn (): bool => parent::save($options));
    }

    public function dataType()
    {
        return $this->belongsTo(DataType::class);
    }

    public function claim()
    {
        return $this->hasOne(DataObjectClaim::class);
    }

    /**
     * Unmasked values are for people with the permission, and for whoever holds the claim.
     */
    public function valuesVisibleTo(User $user): bool
    {
        return $user->can('dataobject.view_values') || $this->claim?->user_id === $user->id;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function auditName(): string
    {
        return 'dataobject';
    }

    protected function auditIgnoredFields(): array
    {
        return ['updated_at', 'data'];
    }

    /**
     * Changed values of the object are listed per property, as `old → new`, masked properties included.
     *
     * @return array<string, string>
     */
    public function auditChanges(): array
    {
        $changes = $this->auditChangesWithoutData();

        if ($this->wasChanged('data')) {
            $before = (array) $this->getOriginal('data');
            $after = (array) $this->getAttribute('data');

            foreach (array_keys($before + $after) as $property) {
                if (($before[$property] ?? null) === ($after[$property] ?? null)) {
                    continue;
                }

                $changes[$property] = $this->auditValue($before[$property] ?? null).' → '.$this->auditValue($after[$property] ?? null);
            }
        }

        return $changes;
    }
}
