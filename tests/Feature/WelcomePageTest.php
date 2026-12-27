<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

it('shows live data statistics and a registration link', function () {
    $customerType = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);

    $orderType = DataType::query()->create([
        'name' => 'order',
        'display_name' => 'Order',
    ]);

    DataTypeProperty::query()->create([
        'data_type_id' => $customerType->id,
        'name' => 'email',
        'display_name' => 'Email',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
    ]);

    DataTypeProperty::query()->create([
        'data_type_id' => $customerType->id,
        'name' => 'first_name',
        'display_name' => 'First name',
        'storage_type' => StorageType::STRING,
        'control_type' => ControlType::TEXTBOX,
    ]);

    DataTypeProperty::query()->create([
        'data_type_id' => $orderType->id,
        'name' => 'total',
        'display_name' => 'Total',
        'storage_type' => StorageType::DECIMAL,
        'control_type' => ControlType::NUMBER,
    ]);

    DB::table('data_objects')->insert([
        [
            'data_type_id' => $customerType->id,
            'display_name' => 'Example customer',
            'data' => '{}',
        ],
        [
            'data_type_id' => $customerType->id,
            'display_name' => 'Another customer',
            'data' => '{}',
        ],
        [
            'data_type_id' => $orderType->id,
            'display_name' => 'Example order',
            'data' => '{}',
        ],
        [
            'data_type_id' => $orderType->id,
            'display_name' => 'Another order',
            'data' => '{}',
        ],
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertViewIs('welcome')
        ->assertViewHasAll([
            'dataTypeCount' => 2,
            'dataTypePropertyCount' => 3,
            'dataObjectCount' => 4,
        ])
        ->assertSee(route('register'), false);
});

it('hides administration from users without manager permissions', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->givePermissionTo(['dataobject.search', 'dataobject.claim']);

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee(route('search.index'), false)
        ->assertDontSee('Administration')
        ->assertDontSee('Roles')
        ->assertDontSee(route('users.index'), false)
        ->assertDontSee(route('datatypes.index'), false)
        ->assertDontSee(route('dataobjects.index'), false);
});

it('shows the roles submenu item to users with role view permission', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->givePermissionTo('role.read');

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('Administration')
        ->assertSee('Roles')
        ->assertSee(route('roles.index'), false)
        ->assertDontSee(route('users.index'), false)
        ->assertDontSee(route('datatypes.index'), false)
        ->assertDontSee(route('dataobjects.index'), false);
});

it('shows the users submenu item to users with user view permission', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->givePermissionTo('user.read');

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('Administration')
        ->assertSee('Users')
        ->assertSee(route('users.index'), false)
        ->assertDontSee(route('roles.index'), false)
        ->assertDontSee(route('datatypes.index'), false)
        ->assertDontSee(route('dataobjects.index'), false);
});

it('shows the data types submenu item to users with datatype view permission', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->givePermissionTo('datatype.read');

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('Administration')
        ->assertSee('Data Types')
        ->assertSee(route('datatypes.index'), false)
        ->assertDontSee('Roles')
        ->assertDontSee(route('dataobjects.index'), false);
});

it('shows the data objects submenu item to users with dataobject view permission', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->givePermissionTo('dataobject.read');

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('Administration')
        ->assertSee('Data Objects')
        ->assertSee(route('dataobjects.index'), false)
        ->assertDontSee('Roles')
        ->assertDontSee(route('datatypes.index'), false);
});
