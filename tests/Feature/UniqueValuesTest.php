<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;

function uniqueType(string $name = 'employee'): DataType
{
    $type = DataType::query()->create(['name' => $name, 'display_name' => ucfirst($name)]);

    $type->properties()->createMany([
        ['name' => 'number', 'display_name' => 'Employee number', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'unique_value' => true],
        ['name' => 'badge', 'display_name' => 'Badge', 'storage_type' => StorageType::INTEGER, 'control_type' => ControlType::NUMBER, 'unique_value' => true],
        ['name' => 'note', 'display_name' => 'Note', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX],
        ['name' => 'active', 'display_name' => 'Active', 'storage_type' => StorageType::BOOLEAN, 'control_type' => ControlType::CHECKBOX, 'unique_value' => true],
    ]);

    return $type;
}

function createUniqueObject(DataType $type, string $name, array $data)
{
    return test()->post(route('dataobjects.store'), ['data_type_id' => $type->id, 'display_name' => $name, 'data' => $data]);
}

describe('the form', function () {
    it('refuses a value that another object of the type already has', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        createUniqueObject($type, 'First', ['number' => 'E-1', 'note' => 'same'])->assertSessionHasNoErrors();
        createUniqueObject($type, 'Second', ['number' => 'E-1', 'note' => 'same'])->assertSessionHasErrors('data.number');
        createUniqueObject($type, 'Third', ['number' => 'E-2', 'note' => 'same'])->assertSessionHasNoErrors();

        expect(DataObject::pluck('display_name')->all())->toBe(['First', 'Third']);
    });

    it('says which property is taken', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        createUniqueObject($type, 'First', ['number' => 'E-1']);
        createUniqueObject($type, 'Second', ['number' => 'E-1'])
            ->assertSessionHasErrors(['data.number' => 'Another object of this type already has this value for Employee number.']);
    });

    it('allows several objects without a value', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        createUniqueObject($type, 'First', ['number' => ''])->assertSessionHasNoErrors();
        createUniqueObject($type, 'Second', [])->assertSessionHasNoErrors();
        createUniqueObject($type, 'Third', ['number' => null, 'badge' => ''])->assertSessionHasNoErrors();

        expect(DataObject::count())->toBe(3);
    });

    it('only compares within the data type', function () {
        $first = uniqueType('employee');
        $second = uniqueType('contractor');
        $this->actingAs(adminUser());

        createUniqueObject($first, 'Employee', ['number' => 'E-1'])->assertSessionHasNoErrors();
        createUniqueObject($second, 'Contractor', ['number' => 'E-1'])->assertSessionHasNoErrors();
    });

    it('does not apply to a boolean property', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        createUniqueObject($type, 'First', ['active' => '1'])->assertSessionHasNoErrors();
        createUniqueObject($type, 'Second', ['active' => '1'])->assertSessionHasNoErrors();
    });

    it('matches a number in both notations', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        $type->objects()->create(['display_name' => 'Stored as text', 'data' => ['badge' => '42']]);
        $type->objects()->create(['display_name' => 'Stored as number', 'data' => ['badge' => 43]]);

        createUniqueObject($type, 'Again 42', ['badge' => '42'])->assertSessionHasErrors('data.badge');
        createUniqueObject($type, 'Again 43', ['badge' => '43'])->assertSessionHasErrors('data.badge');
        createUniqueObject($type, 'New', ['badge' => '44'])->assertSessionHasNoErrors();
    });

    it('lets an object keep its own value when it is edited', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        $one = $type->objects()->create(['display_name' => 'One', 'data' => ['number' => 'E-1']]);
        $type->objects()->create(['display_name' => 'Two', 'data' => ['number' => 'E-2']]);

        $this->put(route('dataobjects.update', $one), ['display_name' => 'One renamed', 'data' => ['number' => 'E-1']])
            ->assertSessionHasNoErrors();
        $this->put(route('dataobjects.update', $one), ['display_name' => 'One renamed', 'data' => ['number' => 'E-2']])
            ->assertSessionHasErrors('data.number');
        $this->put(route('dataobjects.update', $one), ['display_name' => 'One renamed', 'data' => ['number' => 'E-3']])
            ->assertSessionHasNoErrors();

        expect($one->fresh()->data['number'])->toBe('E-3');
    });

    it('lets an object that already has a duplicate be edited without changing the value', function () {
        $type = uniqueType();
        $this->actingAs(adminUser());

        $type->objects()->create(['display_name' => 'Old one', 'data' => ['number' => 'E-1']]);
        // Data from before the database constraint: written without model events.
        $duplicate = DataObject::withoutEvents(fn () => $type->objects()->create(['display_name' => 'Old two', 'data' => ['number' => 'E-1']]));

        $this->put(route('dataobjects.update', $duplicate), ['display_name' => 'Renamed', 'data' => ['number' => 'E-1']])
            ->assertSessionHasNoErrors();
    });
});

describe('the API', function () {
    it('answers 422 for a value that is taken', function () {
        $type = uniqueType();
        $type->objects()->create(['display_name' => 'First', 'data' => ['number' => 'E-1', 'badge' => 7]]);

        apiAs(adminUser())->postJson('/api/v1/dataobjects', ['data_type_id' => $type->id, 'display_name' => 'Second', 'data' => ['number' => 'E-1']])
            ->assertUnprocessable()->assertJsonValidationErrors('data.number');
        apiAs(adminUser())->postJson('/api/v1/dataobjects', ['data_type_id' => $type->id, 'display_name' => 'Third', 'data' => ['badge' => '7']])
            ->assertUnprocessable()->assertJsonValidationErrors('data.badge');
        apiAs(adminUser())->postJson('/api/v1/dataobjects', ['data_type_id' => $type->id, 'display_name' => 'Fourth', 'data' => ['number' => 'E-9', 'badge' => 8]])
            ->assertCreated();
    });

    it('reports duplicates per object in a batch, also within the batch itself', function () {
        $type = uniqueType();
        $type->objects()->create(['display_name' => 'Existing', 'data' => ['number' => 'E-1']]);

        $response = apiAs(adminUser())->postJson('/api/v1/dataobjects/import', ['data_type_id' => $type->id, 'objects' => [
            ['display_name' => 'Clash with existing', 'data' => ['number' => 'E-1']],
            ['display_name' => 'New', 'data' => ['number' => 'E-2']],
            ['display_name' => 'Clash within batch', 'data' => ['number' => 'E-2']],
            ['display_name' => 'Other', 'data' => ['number' => 'E-3']],
        ]])->assertOk();

        $response->assertJsonPath('data.created', 2)->assertJsonPath('data.failed', 2)
            ->assertJsonPath('data.results.0.status', 'failed')->assertJsonPath('data.results.2.status', 'failed');
    });
});

describe('the CSV import', function () {
    it('skips rows with a value that is taken, in the file or already stored', function () {
        $type = uniqueType();
        $user = adminUser();
        $type->objects()->create(['display_name' => 'Existing', 'data' => ['number' => 'E-1']]);

        $import = startImport($user, $type, "Name,Number\nA,E-1\nB,E-2\nC,E-2\nD,E-3\nE,\nF,\n");
        mapImport($user, $import, ['display_name', 'property:number']);
        $result = runImport($user, $import);

        expect($result)->toMatchArray(['total' => 6, 'created' => 4, 'failed' => 2]);
        expect(DataObject::orderBy('id')->pluck('display_name')->all())->toBe(['Existing', 'B', 'D', 'E', 'F']);
        expect(collect($import->fresh()->errors)->pluck('row')->all())->toBe([2, 4]);
    });
});
