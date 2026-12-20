<?php

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\DataTypeProperty;

it('creates a data type with the submitted property definitions', function () {
    $user = adminUser();

    $response = $this->actingAs($user)->post(route('datatypes.store'), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'description' => 'A customer record for application tests.',
        'properties' => [
            [
                'name' => 'email',
                'display_name' => 'Email address',
                'storage_type' => 'string',
                'control_type' => 'textbox',
                'required' => '1',
                'searchable' => '1',
                'sortable' => '1',
                'unique_value' => '1',
            ],
            [
                'name' => 'account_status',
                'display_name' => 'Account status',
                'storage_type' => 'string',
                'control_type' => 'dropdown',
                'required' => '1',
                'searchable' => '1',
                'options' => "active, 0\npending",
            ],
        ],
    ]);

    $response->assertRedirect(route('datatypes.index'));

    $this->get(route('datatypes.index'))
        ->assertOk()
        ->assertSee('Data type created successfully.')
        ->assertSee('role="status"', false)
        ->assertSee('border-green-200', false)
        ->assertSee('5000', false);

    $this->assertDatabaseHas('data_types', [
        'name' => 'customer',
        'display_name' => 'Customer',
        'created_by' => $user->id,
    ]);
    $this->assertDatabaseCount('data_type_properties', 2);

    $accountStatus = DataTypeProperty::query()
        ->where('name', 'account_status')
        ->firstOrFail();

    expect($accountStatus->options)->toBe(['active', '0', 'pending']);
    expect($accountStatus->sort_order)->toBe(1);
});

it('renders the create form with an initial property row', function () {
    $user = adminUser();

    $response = $this->actingAs($user)->get(route('datatypes.create'));

    $response->assertOk()
        ->assertViewIs('datatypes.form')
        ->assertSee('Add property')
        ->assertSee('role="switch"', false)
        ->assertSee('type="hidden" name="is_active" value="0"', false)
        ->assertSee(route('datatypes.store'), false)
        ->assertViewHas('initialProperties', fn (array $properties): bool => count($properties) === 1);
});

it('rejects duplicate property names and choice controls without options', function () {
    $user = adminUser();

    $response = $this->actingAs($user)->post(route('datatypes.store'), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'properties' => [
            [
                'name' => 'status',
                'display_name' => 'Status',
                'storage_type' => 'string',
                'control_type' => 'textbox',
            ],
            [
                'name' => 'STATUS',
                'display_name' => 'Another status',
                'storage_type' => 'string',
                'control_type' => 'dropdown',
            ],
        ],
    ]);

    $response->assertSessionHasErrors([
        'properties.0.name',
        'properties.1.name',
        'properties.1.options',
    ]);
    $this->assertDatabaseCount('data_types', 0);
    $this->assertDatabaseCount('data_type_properties', 0);
});

it('shows validation failures in a red toast', function () {
    $user = adminUser();

    $response = $this->from(route('datatypes.create'))
        ->actingAs($user)
        ->followingRedirects()
        ->post(route('datatypes.store'), [
            'name' => 'customer',
            'display_name' => 'Customer',
            'properties' => [],
        ]);

    $response->assertOk()
        ->assertSee('role="alert"', false)
        ->assertSee('aria-live="assertive"', false)
        ->assertSee('border-red-200', false)
        ->assertSee('5000', false);
});

it('loads existing values into the shared edit form', function () {
    $user = adminUser();
    $dataType = DataType::create([
        'name' => 'customer',
        'display_name' => 'Customer',
        'description' => 'Customer records.',
        'created_by' => $user->id,
    ]);
    $property = $dataType->properties()->create([
        'name' => 'status',
        'display_name' => 'Account status',
        'storage_type' => 'string',
        'control_type' => 'dropdown',
        'required' => true,
        'options' => ['active', 'pending'],
        'sort_order' => 0,
    ]);

    $response = $this->actingAs($user)->get(route('datatypes.edit', $dataType));

    $response->assertOk()
        ->assertViewIs('datatypes.form')
        ->assertSee('Edit data type')
        ->assertSee(route('datatypes.update', ['datatype' => $dataType]), false)
        ->assertViewHas('initialProperties', fn (array $properties): bool => $properties[0]['id'] === $property->id
            && $properties[0]['options'] === ['active', 'pending']);
});

it('updates a data type and synchronizes its property rows', function () {
    $user = adminUser();
    $dataType = DataType::create([
        'name' => 'customer',
        'display_name' => 'Customer',
        'created_by' => $user->id,
    ]);
    $email = $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 0,
    ]);
    $obsoleteProperty = $dataType->properties()->create([
        'name' => 'legacy_code',
        'display_name' => 'Legacy code',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 1,
    ]);

    $response = $this->actingAs($user)->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Customer profile',
        'description' => 'Updated customer records.',
        'properties' => [
            [
                'id' => (string) $email->id,
                'name' => 'email',
                'display_name' => 'Primary email',
                'storage_type' => 'string',
                'control_type' => 'textbox',
                'required' => '1',
            ],
            [
                'name' => 'status',
                'display_name' => 'Account status',
                'storage_type' => 'string',
                'control_type' => 'dropdown',
                'options' => 'active, pending',
            ],
        ],
    ]);

    $response->assertRedirect(route('datatypes.index'));

    $this->assertDatabaseHas('data_types', [
        'id' => $dataType->id,
        'name' => 'customer',
        'display_name' => 'Customer profile',
    ]);
    $this->assertDatabaseHas('data_type_properties', [
        'id' => $email->id,
        'display_name' => 'Primary email',
        'sort_order' => 0,
    ]);
    $this->assertDatabaseMissing('data_type_properties', ['id' => $obsoleteProperty->id]);
    $this->assertDatabaseCount('data_type_properties', 2);

    $status = $dataType->properties()->where('name', 'status')->firstOrFail();

    expect($status->options)->toBe(['active', 'pending']);
    expect($status->sort_order)->toBe(1);
});

it('saves the active toggle when creating and updating a data type', function () {
    $user = adminUser();
    $properties = [
        [
            'name' => 'email',
            'display_name' => 'Email',
            'storage_type' => 'string',
            'control_type' => 'textbox',
        ],
    ];

    $this->actingAs($user)
        ->post(route('datatypes.store'), [
            'name' => 'customer',
            'display_name' => 'Customer',
            'is_active' => '0',
            'properties' => $properties,
        ])
        ->assertRedirect(route('datatypes.index'));

    $dataType = DataType::query()->where('name', 'customer')->firstOrFail();
    expect($dataType->is_active)->toBeFalse();

    $this->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'is_active' => '1',
        'properties' => $properties,
    ])->assertRedirect(route('datatypes.index'));

    expect($dataType->refresh()->is_active)->toBeTrue();

    $this->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'is_active' => '0',
        'properties' => $properties,
    ])->assertRedirect(route('datatypes.index'));

    expect($dataType->refresh()->is_active)->toBeFalse();

    $this->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'properties' => $properties,
    ])->assertRedirect(route('datatypes.index'));

    expect($dataType->refresh()->is_active)->toBeFalse();
});

it('allows existing property names to be swapped during an update', function () {
    $user = adminUser();
    $dataType = DataType::create([
        'name' => 'customer',
        'display_name' => 'Customer',
        'created_by' => $user->id,
    ]);
    $email = $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 0,
    ]);
    $status = $dataType->properties()->create([
        'name' => 'status',
        'display_name' => 'Status',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 1,
    ]);

    $response = $this->actingAs($user)->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Customer',
        'properties' => [
            [
                'id' => $email->id,
                'name' => 'status',
                'display_name' => 'Status',
                'storage_type' => 'string',
                'control_type' => 'textbox',
            ],
            [
                'id' => $status->id,
                'name' => 'email',
                'display_name' => 'Email',
                'storage_type' => 'string',
                'control_type' => 'textbox',
            ],
        ],
    ]);

    $response->assertRedirect(route('datatypes.index'));

    $this->assertDatabaseHas('data_type_properties', [
        'id' => $email->id,
        'name' => 'status',
    ]);
    $this->assertDatabaseHas('data_type_properties', [
        'id' => $status->id,
        'name' => 'email',
    ]);
});

it('rejects property ids belonging to another data type', function () {
    $user = adminUser();
    $dataType = DataType::create([
        'name' => 'customer',
        'display_name' => 'Customer',
        'created_by' => $user->id,
    ]);
    $otherDataType = DataType::create([
        'name' => 'supplier',
        'display_name' => 'Supplier',
        'created_by' => $user->id,
    ]);
    $otherProperty = $otherDataType->properties()->create([
        'name' => 'supplier_code',
        'display_name' => 'Supplier code',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 0,
    ]);

    $response = $this->actingAs($user)->put(route('datatypes.update', $dataType), [
        'name' => 'customer',
        'display_name' => 'Updated customer',
        'properties' => [
            [
                'id' => $otherProperty->id,
                'name' => 'supplier_code',
                'display_name' => 'Supplier code',
                'storage_type' => 'string',
                'control_type' => 'textbox',
            ],
        ],
    ]);

    $response->assertSessionHasErrors('properties.0.id');
    $this->assertDatabaseHas('data_types', [
        'id' => $dataType->id,
        'display_name' => 'Customer',
    ]);
    $this->assertDatabaseHas('data_type_properties', [
        'id' => $otherProperty->id,
        'data_type_id' => $otherDataType->id,
    ]);
});

it('deletes a data type and its related properties and data objects', function () {
    $user = adminUser();
    $dataType = DataType::create([
        'name' => 'customer',
        'display_name' => 'Customer',
        'created_by' => $user->id,
    ]);
    $property = $dataType->properties()->create([
        'name' => 'email',
        'display_name' => 'Email',
        'storage_type' => 'string',
        'control_type' => 'textbox',
        'sort_order' => 0,
    ]);
    $dataObject = new DataObject;
    $dataObject->forceFill([
        'display_name' => 'Customer 001',
        'data' => ['email' => 'customer@example.com'],
        'created_by' => $user->id,
    ]);
    $dataType->objects()->save($dataObject);

    $this->actingAs($user)->get(route('datatypes.index'))
        ->assertOk()
        ->assertSee(route('datatypes.destroy', ['datatype' => $dataType]), false)
        ->assertSee('Delete data type');

    $response = $this->delete(route('datatypes.destroy', ['datatype' => $dataType]));

    $response->assertRedirect(route('datatypes.index'));
    $this->assertDatabaseMissing('data_types', ['id' => $dataType->id]);
    $this->assertDatabaseMissing('data_type_properties', ['id' => $property->id]);
    $this->assertDatabaseMissing('data_objects', ['id' => $dataObject->id]);
});

it('stores flags that are switched off, also the ones that default to on', function () {
    $dataType = DataType::query()->create(['name' => 'flags', 'display_name' => 'Flags']);
    $property = $dataType->properties()->create([
        'name' => 'email', 'display_name' => 'Email', 'storage_type' => 'string', 'control_type' => 'textbox',
        'searchable' => true, 'show_in_results' => true,
    ]);

    // The form sends "0" for an unchecked box, followed by "1" for a checked one.
    $this->actingAs(adminUser())->put(route('datatypes.update', $dataType), [
        'name' => 'flags',
        'display_name' => 'Flags',
        'properties' => [[
            'id' => $property->id, 'name' => 'email', 'display_name' => 'Email',
            'storage_type' => 'string', 'control_type' => 'textbox',
            'required' => '0', 'searchable' => '0', 'show_in_results' => '0', 'sortable' => '1', 'unique_value' => '0', 'masked' => '0',
        ]],
    ])->assertRedirect(route('datatypes.index'));

    $property->refresh();

    expect($property->searchable)->toBeFalse()
        ->and($property->show_in_results)->toBeFalse()
        ->and($property->sortable)->toBeTrue();
});

it('shows the results option on the data type form', function () {
    $this->actingAs(adminUser())->get(route('datatypes.create'))
        ->assertOk()
        ->assertSee('Show in search results')
        ->assertSee('value="0"', false);
});
