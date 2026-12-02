<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use App\Models\User;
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

it('renders authenticated navigation links from the shared list', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee(route('search.index'), false)
        ->assertSee(route('datatypes.index'), false)
        ->assertSee(route('dataobjects.index'), false);
});
