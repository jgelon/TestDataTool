<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Models\User;

it('requires authentication to browse and add data objects', function () {
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    $dataObject = $dataType->objects()->create([
        'display_name' => 'Avery Customer',
        'data' => [],
    ]);

    $this->get(route('dataobjects.index'))
        ->assertRedirect(route('login'));

    $this->get(route('dataobjects.create'))
        ->assertRedirect(route('login'));

    $this->get(route('dataobjects.list', ['data_type' => $dataType->id]))
        ->assertRedirect(route('login'));

    $this->post(route('dataobjects.store'))
        ->assertRedirect(route('login'));

    $this->get(route('dataobjects.edit', $dataObject))
        ->assertRedirect(route('login'));

    $this->put(route('dataobjects.update', $dataObject))
        ->assertRedirect(route('login'));
});

it('lists object counts for each type and filters the object list by type', function () {
    $user = User::factory()->create();
    $customerType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    $orderType = DataType::query()->create([
        'name' => 'order',
        'display_name' => 'Order',
    ]);

    DataObject::query()->create([
        'data_type_id' => $customerType->id,
        'display_name' => 'Avery Customer',
        'data' => [],
    ]);
    DataObject::query()->create([
        'data_type_id' => $customerType->id,
        'display_name' => 'Blair Customer',
        'data' => [],
    ]);
    DataObject::query()->create([
        'data_type_id' => $orderType->id,
        'display_name' => 'First Order',
        'data' => [],
    ]);

    $this->actingAs($user)
        ->get(route('dataobjects.index'))
        ->assertOk()
        ->assertViewIs('dataobjects.index')
        ->assertSee('Customer')
        ->assertSee('2 objects')
        ->assertSee('Order')
        ->assertSee('1 object');

    $this->actingAs($user)
        ->get(route('dataobjects.list', ['data_type' => $customerType->id]))
        ->assertOk()
        ->assertViewIs('dataobjects.list')
        ->assertSee('Avery Customer')
        ->assertSee('Blair Customer')
        ->assertDontSee('First Order');
});

it('creates an object using its type properties and shows its saved values', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    DataTypeProperty::query()->create([
        'data_type_id' => $dataType->id,
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
        'required' => true,
    ]);

    $this->actingAs($user)
        ->get(route('dataobjects.create', ['data_type' => $dataType->id]))
        ->assertOk()
        ->assertViewIs('dataobjects.form')
        ->assertSee('name="data.email"', false);

    $response = $this->actingAs($user)->post(route('dataobjects.store'), [
        'data_type_id' => $dataType->id,
        'display_name' => 'Avery Customer',
        'data' => [
            'email' => 'avery@example.test',
        ],
    ]);

    $response->assertRedirect(route('dataobjects.index', ['data_type' => $dataType->id]));

    $dataObject = DataObject::query()->sole();
    $this->assertModelExists($dataObject);
    expect($dataObject->data_type_id)->toBe($dataType->id);
    expect($dataObject->dataType->id)->toBe($dataType->id);
    expect($dataObject->data)->toBe(['email' => 'avery@example.test']);
    expect($dataObject->created_by)->toBe($user->id);

    $this->actingAs($user)
        ->get(route('dataobjects.show', $dataObject))
        ->assertOk()
        ->assertViewIs('dataobjects.show')
        ->assertSee('avery@example.test');
});

it('edits an object using its existing type and saves updated values', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
        'required' => true,
        'sort_order' => 0,
    ]);
    $dataType->properties()->create([
        'name' => 'enabled',
        'display_name' => 'Enabled',
        'storage_type' => StorageType::BOOLEAN,
        'control_type' => ControlType::CHECKBOX,
        'sort_order' => 1,
    ]);
    $dataObject = $dataType->objects()->create([
        'display_name' => 'Avery Customer',
        'data' => [
            'email' => 'old@example.test',
            'enabled' => true,
        ],
    ]);

    $this->actingAs($user)
        ->get(route('dataobjects.edit', $dataObject))
        ->assertOk()
        ->assertViewIs('dataobjects.form')
        ->assertSee('Edit data object')
        ->assertSee('value="Avery Customer"', false)
        ->assertSee('value="old@example.test"', false)
        ->assertSee('name="data.enabled"', false)
        ->assertSee('type="hidden" name="data.enabled" value="0"', false)
        ->assertSee('type="hidden" name="_method" value="PUT"', false);

    $response = $this->actingAs($user)->put(route('dataobjects.update', $dataObject), [
        'display_name' => 'Updated Customer',
        'data' => [
            'email' => 'new@example.test',
            'enabled' => '0',
        ],
    ]);

    $response->assertRedirect(route('dataobjects.show', $dataObject));

    $dataObject->refresh();
    expect($dataObject->display_name)->toBe('Updated Customer');
    expect($dataObject->data)->toBe([
        'email' => 'new@example.test',
        'enabled' => false,
    ]);
    expect($dataObject->data_type_id)->toBe($dataType->id);

    $this->actingAs($user)
        ->get(route('dataobjects.show', $dataObject))
        ->assertOk()
        ->assertSee('new@example.test')
        ->assertSee('No');
});

it('rejects objects missing a required type property', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    DataTypeProperty::query()->create([
        'data_type_id' => $dataType->id,
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
        'required' => true,
    ]);

    $response = $this->actingAs($user)
        ->from(route('dataobjects.create', ['data_type' => $dataType->id]))
        ->post(route('dataobjects.store'), [
            'data_type_id' => $dataType->id,
            'display_name' => 'Avery Customer',
            'data' => [],
        ]);

    $response->assertSessionHasErrors(['data.email']);
    $this->assertDatabaseCount('data_objects', 0);
});

it('rejects invalid object updates without changing the saved values', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
        'required' => true,
    ]);
    $dataObject = $dataType->objects()->create([
        'display_name' => 'Avery Customer',
        'data' => ['email' => 'old@example.test'],
    ]);

    $response = $this->actingAs($user)
        ->from(route('dataobjects.edit', $dataObject))
        ->put(route('dataobjects.update', $dataObject), [
            'display_name' => 'Should not save',
            'data' => [],
        ]);

    $response->assertSessionHasErrors(['data.email']);
    expect($dataObject->refresh()->display_name)->toBe('Avery Customer');
    expect($dataObject->data)->toBe(['email' => 'old@example.test']);
});

it('does not allow changing an object\'s data type while updating', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
    ]);
    $otherDataType = DataType::query()->create([
        'name' => 'order',
        'display_name' => 'Order',
    ]);
    $dataObject = $dataType->objects()->create([
        'display_name' => 'Avery Customer',
        'data' => ['email' => 'avery@example.test'],
    ]);

    $response = $this->actingAs($user)
        ->put(route('dataobjects.update', $dataObject), [
            'data_type_id' => $otherDataType->id,
            'display_name' => 'Changed Customer',
            'data' => ['email' => 'new@example.test'],
        ]);

    $response->assertSessionHasErrors(['data_type_id']);
    expect($dataObject->refresh()->data_type_id)->toBe($dataType->id);
    expect($dataObject->display_name)->toBe('Avery Customer');
});

it('rejects values outside a type property option list', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'order',
        'display_name' => 'Order',
    ]);
    DataTypeProperty::query()->create([
        'data_type_id' => $dataType->id,
        'name' => 'status',
        'display_name' => 'Status',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::DROPDOWN,
        'required' => true,
        'options' => ['pending', 'complete'],
    ]);

    $response = $this->actingAs($user)
        ->from(route('dataobjects.create', ['data_type' => $dataType->id]))
        ->post(route('dataobjects.store'), [
            'data_type_id' => $dataType->id,
            'display_name' => 'First Order',
            'data' => ['status' => 'cancelled'],
        ]);

    $response->assertSessionHasErrors(['data.status']);
    $this->assertDatabaseCount('data_objects', 0);
});

it('rejects fields that are not defined by the selected data type', function () {
    $user = User::factory()->create();
    $dataType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);
    DataTypeProperty::query()->create([
        'data_type_id' => $dataType->id,
        'name' => 'email',
        'display_name' => 'Email address',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
    ]);

    $response = $this->actingAs($user)
        ->from(route('dataobjects.create', ['data_type' => $dataType->id]))
        ->post(route('dataobjects.store'), [
            'data_type_id' => $dataType->id,
            'display_name' => 'Avery Customer',
            'data' => [
                'email' => 'avery@example.test',
                'unexpected' => 'value',
            ],
        ]);

    $response->assertSessionHasErrors(['data']);
    $this->assertDatabaseCount('data_objects', 0);
});
