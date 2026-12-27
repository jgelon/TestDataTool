<?php

use App\Actions\DataTypes\SyncDataTypeProperties;
use App\Models\DataObjectImport;
use App\Models\DataType;
use App\Models\User;

it('moves stored values and pending import mappings along when properties are renamed', function () {
    $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
    $attributes = fn (string $name): array => ['name' => $name, 'display_name' => $name, 'storage_type' => 'string', 'control_type' => 'textbox'];
    $first = $type->properties()->create($attributes('first'));
    $second = $type->properties()->create($attributes('second'));
    $object = $type->objects()->create(['display_name' => 'A', 'data' => ['first' => 'one', 'second' => 'two']]);
    $import = DataObjectImport::query()->create([
        'user_id' => User::factory()->create()->id, 'data_type_id' => $type->id, 'original_name' => 'a.csv',
        'has_header' => true, 'delimiter' => ',', 'column_count' => 2, 'total_rows' => 1,
        'mapping' => ['display_name', 'property:first'],
    ]);

    // Swap the two names.
    app(SyncDataTypeProperties::class)->handle($type, [
        ['id' => $first->id, ...$attributes('second')],
        ['id' => $second->id, ...$attributes('first')],
    ]);

    expect($object->refresh()->data)->toEqual(['second' => 'one', 'first' => 'two'])
        ->and($import->refresh()->mapping)->toBe(['display_name', 'property:second']);
});
