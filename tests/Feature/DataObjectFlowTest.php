<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Models\User;

it('requires authentication to browse and add data objects', function () {
    $this->get(route('dataobjects.index'))
        ->assertRedirect(route('login'));

    $this->get(route('dataobjects.create'))
        ->assertRedirect(route('login'));

    $this->post(route('dataobjects.store'))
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
        ->get(route('dataobjects.index', ['data_type' => $customerType->id]))
        ->assertOk()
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
