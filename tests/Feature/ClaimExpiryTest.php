<?php

use App\Models\AuditLog;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;

beforeEach(function () {
    $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
    $object = $type->objects()->create(['display_name' => 'A', 'data' => []]);
    $this->user = User::factory()->create();
    DataObjectClaim::query()->create(['data_object_id' => $object->id, 'user_id' => $this->user->id]);
});

it('keeps claims when no expiry is configured', function () {
    $this->travel(1000)->days();
    $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

    expect(DataObjectClaim::query()->count())->toBe(1);
});

it('releases a claim once it is older than the configured hours, as a system action', function () {
    config(['claims.expiry_hours' => 8]);

    $this->travel(7)->hours();
    $this->actingAs($this->user)->get(route('dashboard'))->assertOk();
    expect(DataObjectClaim::query()->count())->toBe(1);

    $this->travel(2)->hours();
    $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

    expect(DataObjectClaim::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', 'claim.expired')->sole()->user_id)->toBeNull();
});
