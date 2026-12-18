<?php

namespace App\Support;

use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A property marked as unique may only hold a value once per data type. Empty values do not count.
 *
 * Values are stored as they were submitted, so a number can be stored as text (from the form
 * or a CSV file) or as a number (from the API): both notations are matched. When an object is
 * edited and keeps the value it already has, it passes, so an object that predates the
 * setting can still be changed.
 */
class UniquePropertyValue implements ValidationRule
{
    public function __construct(
        private readonly DataType $dataType,
        private readonly DataTypeProperty $property,
        private readonly ?DataObject $ignore = null,
    ) {}

    /**
     * Whether the property has to be checked at all.
     */
    public static function applies(DataTypeProperty $property): bool
    {
        return $property->unique_value && $property->storage_type !== StorageType::BOOLEAN;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || ! is_scalar($value)) {
            return;
        }

        $name = $this->property->name;

        if ($this->ignore !== null && (string) ($this->ignore->data[$name] ?? '') === (string) $value) {
            return;
        }

        $taken = DataObject::query()
            ->where('data_type_id', $this->dataType->id)
            ->when($this->ignore !== null, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->where(function ($query) use ($name, $value): void {
                foreach ($this->notations($value) as $notation) {
                    $query->orWhere('data->'.$name, $notation);
                }
            })
            ->exists();

        if ($taken) {
            $fail('Another object of this type already has this value for :property.')
                ->translate(['property' => $this->property->display_name]);
        }
    }

    /**
     * @return list<string|int|float>
     */
    private function notations(mixed $value): array
    {
        $notations = [(string) $value];

        if (is_numeric($value)) {
            $notations[] = match ($this->property->storage_type) {
                StorageType::INTEGER => (int) $value,
                StorageType::DECIMAL => (float) $value,
                default => (string) $value,
            };
        }

        return $notations;
    }
}
