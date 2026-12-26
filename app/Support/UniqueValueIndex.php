<?php

namespace App\Support;

use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keeps one row per unique property value, with a unique index on it. The UniquePropertyValue rule
 * gives the friendly answer up front; this closes the gap between that check and the save.
 */
class UniqueValueIndex
{
    private const TABLE = 'data_object_unique_values';

    /**
     * Records the unique values of an object that is being saved.
     *
     * @throws ValidationException when another object holds one of the values
     */
    public function record(DataObject $dataObject): void
    {
        $original = (array) $dataObject->getOriginal('data');

        foreach ($this->uniqueProperties($dataObject->dataType()->firstOrFail()) as $property) {
            $own = fn (): Builder => DB::table(self::TABLE)
                ->where('data_type_property_id', $property->id)
                ->where('data_object_id', $dataObject->id);
            $hash = $this->hash($property, $dataObject->data[$property->name] ?? null);

            if ($hash !== null && $own()->where('value_hash', $hash)->exists()) {
                continue;
            }

            $own()->delete();

            if ($hash === null) {
                continue;
            }

            $row = ['data_type_property_id' => $property->id, 'data_object_id' => $dataObject->id, 'value_hash' => $hash];

            // An object that already had a duplicate before it became unique can still be changed.
            if ($hash === $this->hash($property, $original[$property->name] ?? null)) {
                DB::table(self::TABLE)->insertOrIgnore($row);

                continue;
            }

            try {
                DB::table(self::TABLE)->insert($row);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'data.'.$property->name => __('Another object of this type already has this value for :property.', ['property' => $property->display_name]),
                ]);
            }
        }
    }

    /**
     * Fills the index of a data type again, after its properties changed.
     */
    public function rebuild(DataType $dataType): void
    {
        DB::table(self::TABLE)
            ->whereIn('data_type_property_id', $dataType->properties()->pluck('id'))
            ->delete();

        $properties = $this->uniqueProperties($dataType);

        if ($properties === []) {
            return;
        }

        DataObject::query()->where('data_type_id', $dataType->id)->chunkById(500, function ($objects) use ($properties): void {
            $rows = [];

            foreach ($objects as $object) {
                foreach ($properties as $property) {
                    $hash = $this->hash($property, $object->data[$property->name] ?? null);

                    if ($hash !== null) {
                        $rows[] = ['data_type_property_id' => $property->id, 'data_object_id' => $object->id, 'value_hash' => $hash];
                    }
                }
            }

            DB::table(self::TABLE)->insertOrIgnore($rows);
        });
    }

    /**
     * @return list<DataTypeProperty>
     */
    private function uniqueProperties(DataType $dataType): array
    {
        return $dataType->properties()->get()->filter(UniquePropertyValue::applies(...))->values()->all();
    }

    /**
     * The same number written as text (form, CSV) or as a number (API) gives the same hash.
     */
    private function hash(DataTypeProperty $property, mixed $value): ?string
    {
        if ($value === null || $value === '' || ! is_scalar($value)) {
            return null;
        }

        $normalized = match (true) {
            is_numeric($value) && $property->storage_type === StorageType::INTEGER => (string) (int) $value,
            is_numeric($value) && $property->storage_type === StorageType::DECIMAL => (string) (float) $value,
            default => (string) $value,
        };

        return hash('sha256', $normalized);
    }
}
