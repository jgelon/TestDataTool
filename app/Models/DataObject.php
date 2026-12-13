<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function dataType()
    {
        return $this->belongsTo(DataType::class);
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
     * Values of the object are not copied into the audit trail, only which properties changed.
     *
     * @return array<string, string>
     */
    public function auditChanges(): array
    {
        $changes = $this->auditChangesWithoutData();

        if ($this->wasChanged('data')) {
            $before = (array) $this->getOriginal('data');
            $after = (array) $this->getAttribute('data');

            $changedProperties = collect(array_keys($before + $after))
                ->filter(fn (string|int $property): bool => ($before[$property] ?? null) !== ($after[$property] ?? null))
                ->implode(', ');

            $changes['values of'] = $changedProperties;
        }

        return $changes;
    }
}
