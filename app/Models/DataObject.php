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
     * Changed values of the object are listed per property, as `old → new`, except for masked properties.
     *
     * @return array<string, string>
     */
    public function auditChanges(): array
    {
        $changes = $this->auditChangesWithoutData();

        if ($this->wasChanged('data')) {
            $before = (array) $this->getOriginal('data');
            $after = (array) $this->getAttribute('data');
            $masked = $this->dataType?->properties()->where('masked', true)->pluck('name')->all() ?? [];

            foreach (array_keys($before + $after) as $property) {
                if (($before[$property] ?? null) === ($after[$property] ?? null)) {
                    continue;
                }

                // Masked properties hold sensitive values: the log shows that they changed, not the values.
                $changes[$property] = in_array($property, $masked, true)
                    ? '(masked value changed)'
                    : $this->auditValue($before[$property] ?? null).' → '.$this->auditValue($after[$property] ?? null);
            }
        }

        return $changes;
    }
}
