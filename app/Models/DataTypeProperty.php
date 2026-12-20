<?php

namespace App\Models;

use App\Enums\StorageType;
use App\Enums\ControlType;
use Illuminate\Database\Eloquent\Model;

class DataTypeProperty extends Model
{
    protected $fillable = [
        'data_type_id',
        'name',
        'display_name',
        'storage_type',
        'control_type',
        'required',
        'searchable',
        'show_in_results',
        'sortable',
        'unique_value',
        'masked',
        'options',
        'sort_order',
    ];

    protected $casts = [
        'required' => 'boolean',
        'searchable' => 'boolean',
        'show_in_results' => 'boolean',
        'sortable' => 'boolean',
        'unique_value' => 'boolean',
        'masked' => 'boolean',
        'options' => 'array',
        'storage_type' => StorageType::class,
        'control_type' => ControlType::class,
    ];

    public function dataType()
    {
        return $this->belongsTo(DataType::class);
    }

    /**
     * Whether the search window offers this property as a filter. Long text is
     * still matched by the search value, but is too unwieldy to filter on.
     */
    public function isFilterable(): bool
    {
        return $this->searchable
            && $this->control_type !== ControlType::TEXTAREA
            && $this->storage_type !== StorageType::TEXT;
    }

    /**
     * The fixed choices a filter can offer (and autocomplete on), or null when
     * the property takes free input. Choices never come from stored object
     * values, because those stay hidden until they are claimed.
     *
     * @return list<array{value: string, label: string}>|null
     */
    public function filterOptions(): ?array
    {
        return match ($this->control_type) {
            ControlType::DROPDOWN, ControlType::RADIO => collect($this->options ?? [])
                ->map(fn (mixed $option): array => ['value' => (string) $option, 'label' => (string) $option])
                ->values()
                ->all(),
            ControlType::CHECKBOX => [
                ['value' => '1', 'label' => __('Yes')],
                ['value' => '0', 'label' => __('No')],
            ],
            default => null,
        };
    }

    /**
     * Dates and date-times are searched between a start and an end, not on one value.
     */
    public function usesRangeFilter(): bool
    {
        return in_array($this->storage_type, [StorageType::DATE, StorageType::DATETIME], true);
    }

    /**
     * Whether typing in the filter suggests values that already exist. Only
     * free-input text properties that are not masked do; properties with fixed choices suggest those.
     */
    public function suggestsStoredValues(): bool
    {
        return $this->isFilterable()
            && ! $this->masked
            && $this->filterOptions() === null
            && $this->filterInputType() === 'text';
    }

    public function filterInputType(): string
    {
        return match ($this->storage_type) {
            StorageType::INTEGER, StorageType::DECIMAL => 'number',
            StorageType::DATE => 'date',
            StorageType::DATETIME => 'datetime-local',
            default => 'text',
        };
    }

    public function filterLabel(string $value): string
    {
        foreach ($this->filterOptions() ?? [] as $option) {
            if ($option['value'] === $value) {
                return $option['label'];
            }
        }

        return $value;
    }
}
