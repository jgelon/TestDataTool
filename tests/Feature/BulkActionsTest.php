<?php

use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;

function bulkObjects(int $count = 3, string $typeName = 'ticket'): array
{
    $type = DataType::query()->firstOrCreate(['name' => $typeName], ['display_name' => ucfirst($typeName)]);

    return collect(range(1, $count))
        ->map(fn ($number) => $type->objects()->create(['display_name' => ucfirst($typeName).' '.$number, 'data' => []]))
        ->all();
}

function bulkClaimer(): User
{
    $user = userWithRole('User');
    $user->givePermissionTo('dataobject.bulk_claim');

    return $user;
}

function bulkIds(array $objects): array
{
    return array_map(fn ($object) => $object->id, $objects);
}

function completedImport(User $user, string $csv = "Name,Full name\nA,a\nB,b\nC,c\n")
{
    $type = DataType::query()->where('name', 'person')->first() ?? importType();
    $import = startImport($user, $type, $csv);
    mapImport($user, $import, ['display_name', 'property:full_name']);
    runImport($user, $import);

    return $import->fresh();
}

describe('the list', function () {
    it('shows the mass actions the person has permission for', function () {
        $objects = bulkObjects(2);
        $url = route('dataobjects.list', ['data_type' => $objects[0]->data_type_id]);

        $this->actingAs(adminUser())->get($url)
            ->assertOk()->assertSee('Claim selected')->assertSee('Delete selected')
            ->assertSee('value="'.$objects[0]->id.'"', false);

        $this->actingAs(bulkClaimer())->get($url)
            ->assertOk()->assertSee('Claim selected')->assertDontSee('Delete selected');

        $this->actingAs(userWithRole('User'))->get($url)
            ->assertOk()->assertDontSee('Claim selected')->assertDontSee('Delete selected')
            ->assertDontSee('value="'.$objects[0]->id.'"', false);
    });

    it('needs permission to read objects, also for the type overview', function () {
        $objects = bulkObjects(1);
        $url = route('dataobjects.list', ['data_type' => $objects[0]->data_type_id]);
        $nobody = User::factory()->create();

        $this->actingAs($nobody)->get($url)->assertForbidden();
        $this->actingAs($nobody)->get(route('dataobjects.index'))->assertForbidden();
        $this->actingAs(userWithRole('ReadOnly'))->get($url)->assertOk();
    });

    it('marks claimed objects and does not let them be ticked', function () {
        $objects = bulkObjects(2);
        DataObjectClaim::create(['data_object_id' => $objects[0]->id, 'user_id' => User::factory()->create()->id]);

        $html = $this->actingAs(adminUser())->get(route('dataobjects.list', ['data_type' => $objects[0]->data_type_id]))
            ->assertOk()->assertSee('Claimed')->getContent();

        expect($html)->toMatch('/value="'.$objects[0]->id.'"\s+disabled/')
            ->and($html)->not->toMatch('/value="'.$objects[1]->id.'"\s+disabled/');
    });
});

describe('deleting', function () {
    it('deletes the ticked objects and writes an audit line for each', function () {
        $objects = bulkObjects(3);
        $user = adminUser();

        $this->actingAs($user)->from(route('dataobjects.list', ['data_type' => $objects[0]->data_type_id]))
            ->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds([$objects[0], $objects[1]])])
            ->assertRedirect(route('dataobjects.list', ['data_type' => $objects[0]->data_type_id]))
            ->assertSessionHas('status');

        expect(DataObject::pluck('id')->all())->toBe([$objects[2]->id])
            ->and(AuditLog::where('event', 'dataobject.deleted')->count())->toBe(2);
    });

    it('keeps claimed objects and says so', function () {
        $objects = bulkObjects(2);
        DataObjectClaim::create(['data_object_id' => $objects[1]->id, 'user_id' => User::factory()->create()->id]);

        $response = $this->actingAs(adminUser())->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds($objects)]);

        expect(DataObject::pluck('id')->all())->toBe([$objects[1]->id])
            ->and(session('status'))->toContain('1 object was deleted')->toContain('claimed');
    });

    it('needs the delete permission and a selection of at most 100', function () {
        $objects = bulkObjects(2);

        $this->actingAs(userWithRole('User'))->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds($objects)])->assertForbidden();
        $this->actingAs(bulkClaimer())->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds($objects)])->assertForbidden();
        $withSingleDelete = userWithRole('User');
        $withSingleDelete->givePermissionTo('dataobject.delete');
        $this->actingAs($withSingleDelete)->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds($objects)])->assertForbidden();
        $this->actingAs(userWithRole('ReadOnly'))->delete(route('dataobjects.bulk.destroy'), ['objects' => bulkIds($objects)])->assertForbidden();
        $this->actingAs(adminUser())->delete(route('dataobjects.bulk.destroy'), [])->assertSessionHasErrors('objects');
        $this->actingAs(adminUser())->delete(route('dataobjects.bulk.destroy'), ['objects' => range(1, 101)])->assertSessionHasErrors('objects');

        expect(DataObject::count())->toBe(2);
    });

    it('requires authentication', function () {
        $this->delete(route('dataobjects.bulk.destroy'), ['objects' => [1]])->assertRedirect(route('login'));
        $this->post(route('dataobjects.bulk.claim'), ['objects' => [1]])->assertRedirect(route('login'));
    });
});

describe('claiming', function () {
    it('is only for people with the permission to claim many objects at once', function () {
        $objects = bulkObjects(1);

        $this->actingAs(userWithRole('User'))->post(route('dataobjects.bulk.claim'), ['objects' => bulkIds($objects)])->assertForbidden();
        $this->actingAs(userWithRole('ReadOnly'))->post(route('dataobjects.bulk.claim'), ['objects' => bulkIds($objects)])->assertForbidden();

        expect(DataObjectClaim::count())->toBe(0);
    });

    it('claims the ticked objects with the same test ids and reason', function () {
        $objects = bulkObjects(3);
        $user = bulkClaimer();

        $this->actingAs($user)->post(route('dataobjects.bulk.claim'), [
            'objects' => bulkIds([$objects[0], $objects[1]]), 'test_ids' => 'T-1, T-2', 'reason' => 'Regression run',
        ])->assertSessionHas('status');

        expect(DataObjectClaim::where('user_id', $user->id)->pluck('data_object_id')->sort()->values()->all())->toBe(bulkIds([$objects[0], $objects[1]]))
            ->and(DataObjectClaim::first()->test_ids)->toBe('T-1, T-2')
            ->and(DataObjectClaim::first()->reason)->toBe('Regression run')
            ->and(AuditLog::where('event', 'claim.created')->count())->toBe(2)
            ->and(session('status'))->toContain('2 objects');
    });

    it('skips objects that somebody else claimed', function () {
        $objects = bulkObjects(2);
        $other = User::factory()->create();
        DataObjectClaim::create(['data_object_id' => $objects[0]->id, 'user_id' => $other->id]);
        $me = bulkClaimer();

        $this->actingAs($me)->post(route('dataobjects.bulk.claim'), ['objects' => bulkIds($objects)]);

        expect(DataObjectClaim::where('user_id', $me->id)->pluck('data_object_id')->all())->toBe([$objects[1]->id])
            ->and(DataObjectClaim::where('data_object_id', $objects[0]->id)->value('user_id'))->toBe($other->id)
            ->and(session('status'))->toContain('skipped');
    });

    it('validates the selection and the text', function () {
        $objects = bulkObjects(1);
        $user = bulkClaimer();

        $this->actingAs($user)->post(route('dataobjects.bulk.claim'), [])->assertSessionHasErrors('objects');
        $this->actingAs($user)->post(route('dataobjects.bulk.claim'), ['objects' => bulkIds($objects), 'test_ids' => str_repeat('x', 256)])->assertSessionHasErrors('test_ids');
    });
});

describe('undoing an import', function () {
    it('deletes the objects the import created, and only those', function () {
        $user = adminUser();
        $manual = importType()->objects()->create(['display_name' => 'Manual', 'data' => []]);
        $import = completedImport($user);

        expect(DataObject::where('data_object_import_id', $import->id)->count())->toBe(3);

        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertSee('Imported the wrong file?');
        $this->actingAs($user)->delete(route('dataobjects.import.objects.destroy', $import))
            ->assertRedirect(route('dataobjects.import.show', $import))->assertSessionHas('status');

        expect(DataObject::pluck('id')->all())->toBe([$manual->id]);
        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertDontSee('Imported the wrong file?');
    });

    it('keeps claimed objects and writes one audit line', function () {
        $user = adminUser();
        $import = completedImport($user);
        $claimed = DataObject::where('data_object_import_id', $import->id)->first();
        DataObjectClaim::create(['data_object_id' => $claimed->id, 'user_id' => User::factory()->create()->id]);

        $this->actingAs($user)->delete(route('dataobjects.import.objects.destroy', $import));

        expect(DataObject::pluck('id')->all())->toBe([$claimed->id])
            ->and(AuditLog::where('event', 'dataobject.import_removed')->count())->toBe(1)
            ->and(AuditLog::where('event', 'dataobject.deleted')->count())->toBe(0)
            ->and(AuditLog::where('event', 'dataobject.import_removed')->first()->properties)->toMatchArray(['deleted' => 2, 'skipped_because_claimed' => 1]);
    });

    it('is for the person who imported, with the delete permission, and for a finished import', function () {
        $owner = adminUser();
        $import = completedImport($owner);

        $this->actingAs(adminUser())->delete(route('dataobjects.import.objects.destroy', $import))->assertNotFound();

        $creator = userWithRole('User');
        $creator->givePermissionTo('dataobject.create');
        $theirs = completedImport($creator);
        $this->actingAs($creator)->delete(route('dataobjects.import.objects.destroy', $theirs))->assertForbidden();
        $this->actingAs($creator)->get(route('dataobjects.import.show', $theirs))->assertDontSee('Imported the wrong file?');

        $running = startImport($owner, DataType::where('name', 'person')->first(), "Name,Full name\nA,a\n");
        mapImport($owner, $running, ['display_name', 'property:full_name']);
        $this->actingAs($owner)->delete(route('dataobjects.import.objects.destroy', $running))->assertNotFound();

        expect(DataObject::count())->toBe(6);
    });

    it('does not remember the import for objects of the API or the form', function () {
        $object = importType()->objects()->create(['display_name' => 'Manual', 'data' => []]);

        expect($object->fresh()->data_object_import_id)->toBeNull();
    });
});
