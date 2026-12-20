<?php

use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;

function dashboardObject(string $name): DataObject
{
    $type = DataType::query()->firstOrCreate(['name' => 'dashcustomer'], ['display_name' => 'Dash customer']);

    return $type->objects()->create(['display_name' => $name, 'data' => []]);
}

describe('the dashboard', function () {
    it('requires authentication', function () {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    });

    it('shows the quick start while there are no data types', function () {
        $this->actingAs(userWithRole('User'))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Set up your first data type')
            ->assertSee('Ask an administrator to create the first data type.');

        $this->actingAs(adminUser())->get(route('dashboard'))
            ->assertSee('Set up your first data type')
            ->assertSee(route('datatypes.create'), false);
    });

    it('counts data types, objects, available and claimed objects', function () {
        $me = userWithRole('User');
        $other = User::factory()->create();

        dashboardObject('One');
        DataObjectClaim::create(['data_object_id' => dashboardObject('Two')->id, 'user_id' => $me->id]);
        DataObjectClaim::create(['data_object_id' => dashboardObject('Three')->id, 'user_id' => $other->id]);
        dashboardObject('Four');

        $this->actingAs($me)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('dataTypeCount', 1)
            ->assertViewHas('objectCount', 4)
            ->assertViewHas('availableCount', 2)
            ->assertViewHas('claimedCount', 2)
            ->assertViewHas('myClaimCount', 1)
            ->assertSee('1 of them is yours.');
    });

    it('lists the five latest claims of the user with their real names, and nobody else\'s', function () {
        $me = userWithRole('User');
        $other = User::factory()->create();

        foreach (range(1, 6) as $number) {
            DataObjectClaim::create([
                'data_object_id' => dashboardObject('Mine '.$number)->id,
                'user_id' => $me->id,
                'test_ids' => 'TC-'.$number,
            ]);
        }
        DataObjectClaim::create(['data_object_id' => dashboardObject('Theirs')->id, 'user_id' => $other->id]);

        $this->actingAs($me)->get(route('dashboard'))
            ->assertSee('Mine 6')
            ->assertSee('Mine 2')
            ->assertSee('TC-6')
            ->assertDontSee('Mine 1')
            ->assertDontSee('Theirs');
    });

    it('lists data types with their object counts and a search link', function () {
        dashboardObject('One');
        dashboardObject('Two');

        $type = DataType::where('name', 'dashcustomer')->firstOrFail();

        $this->actingAs(userWithRole('User'))->get(route('dashboard'))
            ->assertSee('Dash customer')
            ->assertSee(route('search.index', ['data_type' => $type->id]), false);
    });

    it('shows imports, claims of everyone and activity only with the matching permissions', function () {
        $other = User::factory()->create(['name' => 'Zora Zeta']);
        DataObjectClaim::create(['data_object_id' => dashboardObject('Theirs')->id, 'user_id' => $other->id]);
        AuditLog::create(['event' => 'datatype.created', 'actor_label' => 'Someone', 'subject_label' => 'Dash customer']);

        $this->actingAs(userWithRole('ReadOnly'))->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Latest claims by everyone')
            ->assertDontSee('Recent activity')
            ->assertDontSee('Zora Zeta')
            ->assertDontSee('Your latest imports');

        $this->actingAs(adminUser())->get(route('dashboard'))
            ->assertSee('Latest claims by everyone')
            ->assertSee('Zora Zeta')
            ->assertSee('Recent activity')
            ->assertSee('Data type created');
    });

    it('warns administrators about stalled imports', function () {
        $admin = adminUser();

        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee('Review imports');

        $type = dashboardObject('x')->dataType;
        \App\Models\DataObjectImport::create([
            'user_id' => $admin->id,
            'data_type_id' => $type->id,
            'original_name' => 'people.csv',
            'has_header' => true,
            'delimiter' => ',',
            'column_count' => 2,
            'status' => \App\Models\DataObjectImport::RUNNING,
            'failure' => 'boom',
            'total_rows' => 10,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('1 import is stalled or failed.')
            ->assertSee('Your latest imports')
            ->assertSee(route('admin.imports.index'), false);
    });
});

it('shows the availability on the welcome page', function () {
    dashboardObject('One');
    DataObjectClaim::create(['data_object_id' => dashboardObject('Two')->id, 'user_id' => User::factory()->create()->id]);

    $this->get(route('home'))->assertOk()->assertViewHas('availableCount', 1)->assertSee('Available records');
});
