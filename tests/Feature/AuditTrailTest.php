<?php

use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe('what is recorded', function () {
    it('records a sign-in with the account that signed in', function () {
        $user = User::factory()->create(['password' => Hash::make('secret-pass-123')]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass-123']);

        $line = AuditLog::where('event', 'auth.login')->firstOrFail();

        expect($line->user_id)->toBe($user->id)
            ->and($line->actor_label)->toContain($user->email);
        expect($user->fresh()->last_login_at)->not->toBeNull();
    });

    it('records a failed sign-in without the password', function () {
        $user = User::factory()->create(['password' => Hash::make('secret-pass-123')]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);

        $line = AuditLog::where('event', 'auth.login_failed')->firstOrFail();

        expect($line->user_id)->toBeNull()
            ->and(json_encode($line->properties))->not->toContain('wrong-password');
    });

    it('records creating, changing and deleting a user', function () {
        $admin = adminUser();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.test',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'roles' => ['ReadOnly'],
        ]);
        $grace = User::where('email', 'grace@example.test')->firstOrFail();

        $this->actingAs($admin)->put(route('users.update', $grace), [
            'name' => 'Grace Brewster',
            'email' => 'grace@example.test',
            'roles' => ['User'],
        ]);

        $this->actingAs($admin)->delete(route('users.destroy', $grace));

        foreach (['user.created', 'user.updated', 'user.roles_changed', 'user.deleted'] as $event) {
            $line = AuditLog::where('event', $event)->first();
            expect($line)->not->toBeNull("missing {$event}");
            expect($line->user_id)->toBe($admin->id);
        }

        expect(AuditLog::where('event', 'user.created')->value('subject_label'))->toContain('Grace Hopper');
        expect(json_encode(AuditLog::all()->pluck('properties')))->not->toContain('Str0ng!Passw0rd');
    });

    it('records creating and deleting a role', function () {
        $admin = adminUser();

        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'Auditor']);
        $role = Spatie\Permission\Models\Role::findByName('Auditor');
        $this->actingAs($admin)->delete(route('roles.destroy', $role));

        expect(AuditLog::where('event', 'role.created')->exists())->toBeTrue()
            ->and(AuditLog::where('event', 'role.deleted')->exists())->toBeTrue();
    });

    it('records changes to data types and objects', function () {
        $admin = adminUser();
        $this->actingAs($admin);

        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $type->update(['display_name' => 'Client']);
        $object = $type->objects()->create(['display_name' => 'Avery', 'data' => ['city' => 'Utrecht']]);
        $object->update(['data' => ['city' => 'Leiden']]);
        $object->delete();
        $type->delete();

        foreach (['datatype.created', 'datatype.updated', 'dataobject.created', 'dataobject.updated', 'datatype.deleted'] as $event) {
            expect(AuditLog::where('event', $event)->exists())->toBeTrue("missing {$event}");
        }

        expect(AuditLog::where('event', 'datatype.updated')->value('properties'))
            ->toBe(['changes' => ['display_name' => 'Customer → Client']]);
    });

    it('shows which value of a data object changed, from what to what', function () {
        $this->actingAs(adminUser());
        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $object = $type->objects()->create(['display_name' => 'Avery', 'data' => ['city' => 'Utrecht', 'phone' => '1']]);

        $object->update(['data' => ['city' => 'Leiden', 'phone' => '1']]);

        expect(AuditLog::where('event', 'dataobject.updated')->latest('id')->value('properties'))
            ->toBe(['changes' => ['city' => 'Utrecht → Leiden']]);
    });

    it('shows the values of masked properties too', function () {
        $this->actingAs(adminUser());
        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $type->properties()->create([
            'name' => 'iban', 'display_name' => 'IBAN', 'storage_type' => 'string',
            'control_type' => 'textbox', 'masked' => true,
        ]);
        $object = $type->objects()->create(['display_name' => 'Avery', 'data' => ['iban' => 'NL01SECRET']]);

        $object->update(['data' => ['iban' => 'NL99OTHER']]);

        $line = AuditLog::where('event', 'dataobject.updated')->firstOrFail();
        expect($line->properties['changes'])->toBe(['iban' => 'NL01SECRET → NL99OTHER']);
    });

    it('shows what changed on the properties of a data type', function () {
        $this->actingAs(adminUser());
        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $property = $type->properties()->create([
            'name' => 'city', 'display_name' => 'City', 'storage_type' => 'string', 'control_type' => 'textbox',
        ]);

        app(App\Actions\DataTypes\SyncDataTypeProperties::class)->handle($type, [[
            'id' => $property->id, 'name' => 'city', 'display_name' => 'Town', 'storage_type' => 'string',
            'control_type' => 'textbox', 'required' => true,
        ]]);

        $line = AuditLog::where('event', 'datatype.properties_changed')->firstOrFail();
        expect($line->properties['changed']['city'])->toMatchArray(['display_name' => 'City → Town', 'required' => 'no → yes']);
    });

    it('keeps the name of a deleted user on their lines', function () {
        $user = User::factory()->create(['name' => 'Gone Person']);
        $this->actingAs($user);
        DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);

        $user->delete();

        $line = AuditLog::where('event', 'datatype.created')->firstOrFail();
        expect($line->user_id)->toBeNull()->and($line->actor_label)->toContain('Gone Person');
    });
});

describe('the audit log page', function () {
    it('is available with the audit.read permission', function () {
        $admin = adminUser();
        AuditLog::create(['event' => 'user.created', 'actor_label' => 'Somebody (s@example.test)', 'subject_label' => 'Newbie']);

        $this->actingAs($admin)->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Somebody (s@example.test)')
            ->assertSee('User created');
    });

    it('is forbidden without the audit.read permission', function () {
        $this->actingAs(userWithRole('User'))->get(route('audit.index'))->assertForbidden();
    });

    it('redirects guests to the login page', function () {
        $this->get(route('audit.index'))->assertRedirect(route('login'));
    });

    it('gives the audit.read permission to admins and super admins only by default', function () {
        userWithRole('Admin');

        expect(Spatie\Permission\Models\Role::findByName('Admin')->hasPermissionTo('audit.read'))->toBeTrue()
            ->and(Spatie\Permission\Models\Role::findByName('Super-Admin')->hasPermissionTo('audit.read'))->toBeTrue()
            ->and(Spatie\Permission\Models\Role::findByName('User')->hasPermissionTo('audit.read'))->toBeFalse();
    });

    it('filters on type, user and period', function () {
        $admin = adminUser();
        $other = User::factory()->create();
        AuditLog::create(['event' => 'user.created', 'subject_label' => 'UserLine']);
        AuditLog::create(['event' => 'token.created', 'subject_label' => 'TokenLine']);
        AuditLog::create(['event' => 'role.created', 'user_id' => $other->id, 'subject_label' => 'OtherLine']);
        $old = AuditLog::create(['event' => 'role.deleted', 'subject_label' => 'OldLine']);
        $old->forceFill(['created_at' => now()->subYear()])->save();

        $this->actingAs($admin)->get(route('audit.index', ['group' => 'token']))
            ->assertSee('TokenLine')->assertDontSee('UserLine');

        $this->actingAs($admin)->get(route('audit.index', ['user' => $other->id]))
            ->assertSee('OtherLine')->assertDontSee('TokenLine');

        $this->actingAs($admin)->get(route('audit.index', ['from' => now()->subDay()->toDateString()]))
            ->assertSee('TokenLine')->assertDontSee('OldLine');
    });
});

describe('recent activity on the user page', function () {
    it('shows what happened to and by the user for those with audit.read', function () {
        $admin = adminUser();
        $user = User::factory()->create();
        AuditLog::create(['event' => 'user.updated', 'subject_type' => User::class, 'subject_id' => $user->id, 'subject_label' => 'Changed Account']);

        $this->actingAs($admin)->get(route('users.show', $user))
            ->assertOk()->assertSee('Recent activity')->assertSee('Changed Account');
    });

    it('is hidden without audit.read', function () {
        $viewer = userWithRole('User');
        $viewer->givePermissionTo('user.read');
        $user = User::factory()->create();

        $this->actingAs($viewer)->get(route('users.show', $user))
            ->assertOk()->assertDontSee('Recent activity');
    });
});

describe('copying to a log channel', function () {
    function shippedAuditLines(): array
    {
        return collect(Illuminate\Support\Facades\Log::channel('audit_test')->getLogger()->getHandlers()[0]->getRecords())
            ->map(fn ($record) => $record->context)
            ->all();
    }

    beforeEach(function () {
        config([
            'logging.channels.audit_test' => ['driver' => 'monolog', 'handler' => Monolog\Handler\TestHandler::class],
            'audit.log_channel' => 'audit_test',
        ]);
    });

    it('sends each audit line as structured data', function () {
        $this->actingAs(adminUser());
        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $type->objects()->create(['display_name' => 'Avery', 'data' => ['city' => 'Utrecht']])
            ->update(['data' => ['city' => 'Leiden']]);

        $line = collect(shippedAuditLines())->firstWhere('event', 'dataobject.updated');

        expect($line['properties']['changes'])->toBe(['city' => 'Utrecht → Leiden'])
            ->and($line['actor']['label'])->not->toBeNull()
            ->and($line['subject']['label'])->toBe('Avery')
            ->and($line['audit_id'])->toBe(AuditLog::where('event', 'dataobject.updated')->value('id'));
    });

    it('can leave the values out of the copy', function () {
        config(['audit.log_values' => false]);
        $this->actingAs(adminUser());
        $type = DataType::query()->create(['name' => 'customer', 'display_name' => 'Customer']);
        $type->objects()->create(['display_name' => 'Avery', 'data' => ['city' => 'Utrecht']])
            ->update(['data' => ['city' => 'Leiden']]);

        $line = collect(shippedAuditLines())->firstWhere('event', 'dataobject.updated');

        expect($line['properties']['changes'])->toBe(['city'])
            ->and(json_encode($line))->not->toContain('Utrecht');
        // The database keeps the values.
        expect(AuditLog::where('event', 'dataobject.updated')->value('properties'))->toBe(['changes' => ['city' => 'Utrecht → Leiden']]);
    });

    it('sends nothing without a channel, and survives a broken one', function () {
        config(['audit.log_channel' => null]);
        $this->actingAs(adminUser());
        DataType::query()->create(['name' => 'a', 'display_name' => 'A']);
        expect(shippedAuditLines())->toBe([]);

        config(['audit.log_channel' => 'does_not_exist']);
        DataType::query()->create(['name' => 'b', 'display_name' => 'B']);
        expect(AuditLog::where('subject_label', 'B')->exists())->toBeTrue();
    });
});
