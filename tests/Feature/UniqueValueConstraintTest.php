<?php

use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataObjects\UpdateDataObject;
use App\Actions\DataTypes\SyncDataTypeProperties;
use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Validation\ValidationException;

function typeWithUniqueNumber(bool $unique = true): DataType
{
    $type = DataType::query()->create(['name' => 'account', 'display_name' => 'Account']);
    $type->properties()->create(['name' => 'number', 'display_name' => 'Number', 'storage_type' => 'integer', 'control_type' => 'number', 'unique_value' => $unique]);

    return $type;
}

// The actions are called directly, which skips the validation rule, as two simultaneous requests would.
it('refuses a second object with the same value, however it is written', function () {
    $type = typeWithUniqueNumber();
    app(CreateDataObject::class)->handle($type, 'A', ['number' => '30'], null);

    expect(fn () => app(CreateDataObject::class)->handle($type, 'B', ['number' => 30], null))
        ->toThrow(ValidationException::class)
        ->and(DataObject::query()->count())->toBe(1);
});

it('frees a value when it changes or the object is deleted', function () {
    $type = typeWithUniqueNumber();
    $first = app(CreateDataObject::class)->handle($type, 'A', ['number' => 1], null);
    app(UpdateDataObject::class)->handle($first, 'A', ['number' => 2]);
    $second = app(CreateDataObject::class)->handle($type, 'B', ['number' => 1], null);
    $second->delete();
    app(CreateDataObject::class)->handle($type, 'C', ['number' => 1], null);

    expect(DataObject::query()->count())->toBe(2);
});

it('indexes existing values when a property becomes unique and leaves old duplicates editable', function () {
    $type = typeWithUniqueNumber(unique: false);
    $first = app(CreateDataObject::class)->handle($type, 'A', ['number' => 5], null);
    $second = app(CreateDataObject::class)->handle($type, 'B', ['number' => 5], null);

    app(SyncDataTypeProperties::class)->handle($type, [[
        'id' => $type->properties()->first()->id,
        'name' => 'number', 'display_name' => 'Number', 'storage_type' => 'integer', 'control_type' => 'number', 'unique_value' => true,
    ]]);

    app(UpdateDataObject::class)->handle($second, 'B renamed', ['number' => 5]);

    expect($second->refresh()->display_name)->toBe('B renamed')
        ->and(fn () => app(CreateDataObject::class)->handle($type, 'C', ['number' => 5], null))->toThrow(ValidationException::class);
});
