<?php

use App\Actions\Claims\RequestClaimRelease;
use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\TokenScope;
use App\Mail\ClaimReleaseRequested;
use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\DataType;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

function claimableObject(string $name = 'Customer A', array $data = ['full_name' => 'Avery Jansen', 'country' => 'Netherlands']): DataObject
{
    $type = DataType::query()->firstOrCreate(['name' => 'customer'], ['display_name' => 'Customer']);

    if ($type->properties()->count() === 0) {
        $type->properties()->createMany([
            ['name' => 'full_name', 'display_name' => 'Full name', 'storage_type' => 'string', 'control_type' => 'textbox', 'searchable' => true, 'masked' => true],
            ['name' => 'country', 'display_name' => 'Country', 'storage_type' => 'string', 'control_type' => 'textbox', 'searchable' => true],
        ]);
    }

    return $type->objects()->create(['display_name' => $name, 'data' => $data]);
}

function claim(DataObject $object, User $user, array $attributes = []): DataObjectClaim
{
    return DataObjectClaim::create(['data_object_id' => $object->id, 'user_id' => $user->id, ...$attributes]);
}

describe('the details page', function () {
    it('shows the object masked, like the search results', function () {
        $object = claimableObject();

        $this->actingAs(User::factory()->create())->get(route('search.show', $object))
            ->assertOk()
            ->assertSee('C••••••A')
            ->assertSee('Av••••••n')
            ->assertSee('Netherlands')
            ->assertDontSee('Customer A')
            ->assertDontSee('Avery Jansen');
    });

    it('requires authentication', function () {
        $this->get(route('search.show', claimableObject()))->assertRedirect(route('login'));
    });

    it('offers the claim form when nobody holds the object', function () {
        $this->actingAs(User::factory()->create())->get(route('search.show', claimableObject()))
            ->assertSee('Claim this object')->assertSee('Test IDs')->assertSee('Reason');
    });
});

describe('values of a claimed object', function () {
    it('shows every value, with copy buttons, to the person who claimed it', function () {
        $user = User::factory()->create();
        $object = claimableObject();
        claim($object, $user);

        $this->actingAs($user)->get(route('search.show', $object))
            ->assertOk()
            ->assertSee('Customer A')
            ->assertSee('Avery Jansen')
            ->assertSee('Netherlands')
            ->assertSee('Copy Full name')
            ->assertSee('Copy Country')
            ->assertDontSee('Av••••••n');
    });

    it('keeps the values masked for everybody else, also when they may unclaim', function () {
        $object = claimableObject();
        claim($object, User::factory()->create());

        foreach ([User::factory()->create(), adminUser()] as $viewer) {
            $this->actingAs($viewer)->get(route('search.show', $object))
                ->assertOk()
                ->assertSee('Av••••••n')
                ->assertDontSee('Avery Jansen')
                ->assertDontSee('Customer A')
                ->assertDontSee('Copy Full name');
        }
    });

    it('masks the values again after unclaiming', function () {
        $user = User::factory()->create();
        $object = claimableObject();
        $claim = claim($object, $user);
        $claim->delete();

        $this->actingAs($user)->get(route('search.show', $object))
            ->assertDontSee('Avery Jansen')->assertSee('Av••••••n');
    });

    it('shows the real names on My data', function () {
        $me = User::factory()->create();
        claim(claimableObject('Customer Mine'), $me);

        $this->actingAs($me)->get(route('my-data.index'))->assertSee('Customer Mine');
    });
});

describe('claiming', function () {
    it('claims an object with test ids and a reason', function () {
        $user = User::factory()->create();
        $object = claimableObject();

        $this->actingAs($user)->post(route('claims.store', $object), ['test_ids' => 'T-1, T-2', 'reason' => 'Regression run'])
            ->assertRedirect(route('search.show', $object));

        $claim = $object->fresh()->claim;
        expect($claim->user_id)->toBe($user->id)
            ->and($claim->test_ids)->toBe('T-1, T-2')
            ->and($claim->reason)->toBe('Regression run');
    });

    it('claims an object without test ids and reason', function () {
        $object = claimableObject();

        $this->actingAs(User::factory()->create())->post(route('claims.store', $object))->assertRedirect();

        expect($object->fresh()->claim)->not->toBeNull()
            ->and($object->fresh()->claim->test_ids)->toBeNull()
            ->and($object->fresh()->claim->reason)->toBeNull();
    });

    it('does not let a second person claim an object', function () {
        $first = User::factory()->create();
        $object = claimableObject();
        claim($object, $first, ['reason' => 'mine']);

        $this->actingAs(User::factory()->create())->post(route('claims.store', $object), ['reason' => 'also mine'])
            ->assertRedirect(route('search.show', $object))
            ->assertSessionHas('error');

        expect($object->fresh()->claim->user_id)->toBe($first->id)
            ->and(DataObjectClaim::count())->toBe(1);
    });

    it('limits the length of the fields', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('claims.store', claimableObject()), ['test_ids' => str_repeat('a', 256), 'reason' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['test_ids', 'reason']);
    });
});

describe('who sees what on a claimed object', function () {
    it('shows the claimer an unclaim button', function () {
        $user = User::factory()->create();
        $object = claimableObject();
        claim($object, $user, ['test_ids' => 'T-9', 'reason' => 'Because']);

        $this->actingAs($user)->get(route('search.show', $object))
            ->assertSee('Unclaim')->assertSee('T-9')->assertSee('Because')
            ->assertDontSee('Ask to unclaim');
    });

    it('shows others who claimed it, when and why, instead of a button', function () {
        $owner = User::factory()->create(['name' => 'Olivia Owner']);
        $object = claimableObject();
        claim($object, $owner, ['test_ids' => 'T-9', 'reason' => 'Because']);

        $this->actingAs(User::factory()->create())->get(route('search.show', $object))
            ->assertOk()
            ->assertSee('Olivia Owner')->assertSee('T-9')->assertSee('Because')->assertSee('Ask to unclaim')
            ->assertDontSee('route-unclaim')
            ->assertDontSee(route('claims.destroy', $object->claim), false);
    });

    it('gives administrators with admin.claim.delete an unclaim button, next to the ask form', function () {
        $object = claimableObject();
        claim($object, User::factory()->create());

        $this->actingAs(adminUser())->get(route('search.show', $object))
            ->assertSee(route('claims.destroy', $object->claim), false)
            ->assertSee('Ask to unclaim');
    });

    it('gives admin.claim.delete to Admin and Super-Admin only by default', function () {
        userWithRole('Admin');

        expect(Role::findByName('Admin')->hasPermissionTo('admin.claim.delete'))->toBeTrue()
            ->and(Role::findByName('Super-Admin')->hasPermissionTo('admin.claim.delete'))->toBeTrue()
            ->and(Role::findByName('User')->hasPermissionTo('admin.claim.delete'))->toBeFalse();
    });
});

describe('unclaiming', function () {
    it('lets the claimer unclaim', function () {
        $user = User::factory()->create();
        $object = claimableObject();
        $claim = claim($object, $user);

        $this->actingAs($user)->delete(route('claims.destroy', $claim))->assertRedirect(route('search.show', $object));

        expect($object->fresh()->claim)->toBeNull();
    });

    it('lets an administrator with the permission unclaim for someone else', function () {
        $object = claimableObject();
        $claim = claim($object, $owner = User::factory()->create());

        $this->actingAs($admin = adminUser())->delete(route('claims.destroy', $claim))->assertRedirect();

        expect($object->fresh()->claim)->toBeNull();
        $line = AuditLog::where('event', 'claim.released')->firstOrFail();
        expect($line->user_id)->toBe($admin->id)->and($line->properties['released_by_other'])->toBeTrue();
    });

    it('does not let anybody else unclaim', function () {
        $object = claimableObject();
        $claim = claim($object, User::factory()->create());

        $this->actingAs(User::factory()->create())->delete(route('claims.destroy', $claim))->assertForbidden();

        expect($object->fresh()->claim)->not->toBeNull();
    });
});

describe('searching with claims', function () {
    function searchFor(User $user, array $parameters = [])
    {
        $type = DataType::query()->where('name', 'customer')->firstOrFail();

        return test()->actingAs($user)->get(route('search.results', ['data_type' => $type->id, 'q' => 'Customer', ...$parameters]));
    }

    it('leaves claimed objects out by default and includes them when asked', function () {
        $free = claimableObject('Customer Free');
        $taken = claimableObject('Customer Taken');
        claim($taken, $owner = User::factory()->create(['name' => 'Olivia Owner']));
        $viewer = User::factory()->create();

        searchFor($viewer)->assertSee('Cu••••••e')->assertDontSee('Cu••••••n')->assertDontSee('Claimed by');

        searchFor($viewer, ['include_claimed' => 1])->assertSee('Cu••••••n')->assertSee('Claimed by Olivia Owner');
    });

    it('also leaves claimed objects out of the API search by default', function () {
        $free = claimableObject('Customer Free');
        $taken = claimableObject('Customer Taken');
        claim($taken, User::factory()->create());
        $type = $free->dataType;
        $user = User::factory()->create();
        $token = app(CreatePersonalAccessToken::class)->handle($user, 'Test', TokenScope::Read, now()->addDay())->plainText;

        $names = fn (array $parameters) => collect(
            $this->withToken($token)->getJson(route('api.v1.search', ['data_type' => $type->id, 'q' => 'Customer', ...$parameters]))->assertOk()->json('data')
        )->pluck('id')->all();

        expect($names([]))->toBe([$free->id])
            ->and($names(['include_claimed' => 1]))->toBe([$free->id, $taken->id]);
    });

    it('keeps the switch when changing the search', function () {
        $object = claimableObject();
        $type = $object->dataType;

        $this->actingAs(User::factory()->create())
            ->get(route('search.index', ['data_type' => $type->id, 'include_claimed' => 1]))
            ->assertSee('id="include_claimed"', false)
            ->assertSee('checked', false);

        searchFor(User::factory()->create(), ['include_claimed' => 1])->assertSee('include_claimed=1', false);
    });
});

describe('my data', function () {
    it('lists only my claims', function () {
        $me = User::factory()->create();
        claim(claimableObject('Customer Mine'), $me, ['test_ids' => 'T-MINE']);
        claim(claimableObject('Customer Theirs'), User::factory()->create(['name' => 'Someone Else']), ['test_ids' => 'T-THEIRS']);

        $this->actingAs($me)->get(route('my-data.index'))
            ->assertOk()->assertSee('T-MINE')->assertDontSee('T-THEIRS')->assertSee('Unclaim all');
    });

    it('unclaims the selected objects only', function () {
        $me = User::factory()->create();
        $keep = claimableObject('Customer Keep');
        $drop = claimableObject('Customer Drop');
        claim($keep, $me);
        $dropClaim = claim($drop, $me);

        $this->actingAs($me)->post(route('my-data.unclaim'), ['claims' => [$dropClaim->id]])->assertRedirect(route('my-data.index'));

        expect($drop->fresh()->claim)->toBeNull()->and($keep->fresh()->claim)->not->toBeNull();
    });

    it('cannot unclaim somebody elses claim through the selection', function () {
        $theirs = claim(claimableObject(), User::factory()->create());

        $this->actingAs(User::factory()->create())->post(route('my-data.unclaim'), ['claims' => [$theirs->id]]);

        expect(DataObjectClaim::count())->toBe(1);
    });

    it('needs a selection to unclaim selected', function () {
        $this->actingAs(User::factory()->create())->post(route('my-data.unclaim'), [])->assertSessionHasErrors('claims');
    });

    it('unclaims everything of mine and nothing of others', function () {
        $me = User::factory()->create();
        claim(claimableObject('Customer One'), $me);
        claim(claimableObject('Customer Two'), $me);
        claim(claimableObject('Customer Three'), User::factory()->create());

        $this->actingAs($me)->post(route('my-data.unclaim-all'))->assertRedirect(route('my-data.index'));

        expect(DataObjectClaim::count())->toBe(1);
    });

    it('requires authentication', function () {
        $this->get(route('my-data.index'))->assertRedirect(route('login'));
    });
});

describe('asking to unclaim by email', function () {
    function sentMails()
    {
        return app('mail.manager')->mailer()->getSymfonyTransport()->messages();
    }

    it('emails the claimer, with the requester as reply address and without the real name', function () {
        $owner = User::factory()->create(['name' => 'Olivia Owner', 'email' => 'olivia@example.test']);
        $requester = User::factory()->create(['name' => 'Rob Requester', 'email' => 'rob@example.test']);
        $object = claimableObject();
        claim($object, $owner, ['test_ids' => 'T-5']);

        $this->actingAs($requester)->post(route('claims.request-release', $object), ['message' => 'Need it today'])
            ->assertRedirect(route('search.show', $object))->assertSessionHas('status');

        $mail = sentMails()->first()->getOriginalMessage();
        expect($mail->getTo()[0]->getAddress())->toBe('olivia@example.test')
            ->and($mail->getReplyTo()[0]->getAddress())->toBe('rob@example.test')
            ->and($mail->getTextBody())->toContain('Need it today')->toContain('T-5')->toContain(route('search.show', $object))
            ->not->toContain('Customer A')->not->toContain('Avery Jansen');
        expect($mail->getSubject())->not->toContain('Customer A');
        expect(AuditLog::where('event', 'claim.release_requested')->exists())->toBeTrue();
    });

    it('does not mail for an object nobody claimed or for ones I claimed myself', function () {
        $me = User::factory()->create();
        $free = claimableObject('Customer Free');
        $mine = claimableObject('Customer Mine');
        claim($mine, $me);

        $this->actingAs($me)->post(route('claims.request-release', $free))->assertNotFound();
        $this->actingAs($me)->post(route('claims.request-release', $mine))->assertNotFound();

        expect(sentMails())->toHaveCount(0);
    });
});

describe('the audit trail of claims', function () {
    it('records claiming and unclaiming', function () {
        $user = User::factory()->create();
        $object = claimableObject();

        $this->actingAs($user)->post(route('claims.store', $object), ['test_ids' => 'T-1', 'reason' => 'Why']);
        $this->actingAs($user)->delete(route('claims.destroy', $object->fresh()->claim));

        $created = AuditLog::where('event', 'claim.created')->firstOrFail();
        expect($created->user_id)->toBe($user->id)
            ->and($created->properties)->toEqual(['test_ids' => 'T-1', 'reason' => 'Why'])
            ->and(AuditLog::where('event', 'claim.released')->exists())->toBeTrue();
    });
});

it('removes claims with their object and their user', function () {
    $object = claimableObject();
    $user = User::factory()->create();
    claim($object, $user);

    $user->delete();

    expect(DataObjectClaim::count())->toBe(0);
});

describe('administering all claims', function () {
    it('lists every claim for administrators', function () {
        claim(claimableObject('Customer One'), User::factory()->create(['name' => 'Olivia Owner']), ['test_ids' => 'T-ONE']);
        claim(claimableObject('Customer Two'), User::factory()->create(['name' => 'Peter Pan']), ['test_ids' => 'T-TWO']);

        $this->actingAs(adminUser())->get(route('admin.claims.index'))
            ->assertOk()
            ->assertSee('Olivia Owner')->assertSee('Peter Pan')->assertSee('T-ONE')->assertSee('T-TWO')
            ->assertSee('Cu••••••e')
            ->assertDontSee('Customer One');
    });

    it('is forbidden without admin.claim.read and hidden from the menu', function () {
        $this->actingAs(userWithRole('User'))->get(route('admin.claims.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee(route('admin.claims.index'), false);
    });

    it('shows the menu link to administrators', function () {
        $this->actingAs(adminUser())->get(route('dashboard'))->assertSee(route('admin.claims.index'), false);
    });

    it('removes one claim', function () {
        $admin = adminUser();
        $object = claimableObject();
        $claim = claim($object, User::factory()->create());
        $other = claim(claimableObject('Customer Other'), User::factory()->create());

        $this->actingAs($admin)->delete(route('admin.claims.destroy', $claim))->assertRedirect(route('admin.claims.index'));

        expect($object->fresh()->claim)->toBeNull()->and($other->fresh())->not->toBeNull();
    });

    it('may only remove claims with admin.claim.delete', function () {
        $claim = claim(claimableObject(), User::factory()->create());
        $reader = userWithRole('User');
        $reader->givePermissionTo('admin.claim.read');

        $this->actingAs($reader)->get(route('admin.claims.index'))->assertOk()->assertDontSee('Remove claims…');
        $this->actingAs($reader)->delete(route('admin.claims.destroy', $claim))->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.claims.destroy-many'), ['scope' => 'all'])->assertForbidden();

        expect(DataObjectClaim::count())->toBe(1);
    });

    it('removes all claims made before a moment', function () {
        $admin = adminUser();
        $old = claim(claimableObject('Customer Old'), User::factory()->create());
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $recent = claim(claimableObject('Customer Recent'), User::factory()->create());

        $this->actingAs($admin)->delete(route('admin.claims.destroy-many'), [
            'scope' => 'before',
            'before' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('admin.claims.index'))->assertSessionHas('status');

        expect(DataObjectClaim::find($old->id))->toBeNull()
            ->and(DataObjectClaim::find($recent->id))->not->toBeNull();

        $line = AuditLog::where('event', 'claim.bulk_released')->firstOrFail();
        expect($line->user_id)->toBe($admin->id)->and($line->properties['count'])->toBe(1);
    });

    it('removes all claims at once', function () {
        claim(claimableObject('Customer One'), User::factory()->create());
        claim(claimableObject('Customer Two'), User::factory()->create());

        $this->actingAs(adminUser())->delete(route('admin.claims.destroy-many'), ['scope' => 'all'])->assertRedirect();

        expect(DataObjectClaim::count())->toBe(0)
            ->and(AuditLog::where('event', 'claim.bulk_released')->value('properties'))->toMatchArray(['count' => 2, 'before' => 'all']);
    });

    it('needs a moment when removing by date', function () {
        claim(claimableObject(), User::factory()->create());

        $this->actingAs(adminUser())->delete(route('admin.claims.destroy-many'), ['scope' => 'before'])->assertSessionHasErrors('before');
        $this->actingAs(adminUser())->delete(route('admin.claims.destroy-many'), ['scope' => 'nonsense'])->assertSessionHasErrors('scope');

        expect(DataObjectClaim::count())->toBe(1);
    });

    it('gives admin.claim.read to Admin and Super-Admin only by default', function () {
        userWithRole('Admin');

        expect(Role::findByName('Admin')->hasPermissionTo('admin.claim.read'))->toBeTrue()
            ->and(Role::findByName('Super-Admin')->hasPermissionTo('admin.claim.read'))->toBeTrue()
            ->and(Role::findByName('User')->hasPermissionTo('admin.claim.read'))->toBeFalse();
    });
});

describe('confirming an unclaim', function () {
    it('uses our own dialogs and never the browser confirm box', function () {
        $me = User::factory()->create();
        $object = claimableObject();
        claim($object, $me);

        foreach ([route('my-data.index'), route('search.show', $object)] as $url) {
            $this->actingAs($me)->get($url)->assertOk()->assertDontSee('confirm(', false);
        }

        $this->actingAs($me)->get(route('my-data.index'))
            ->assertSee('confirm-unclaim-selected', false)->assertSee('confirm-unclaim-all', false);
        $this->actingAs($me)->get(route('search.show', $object))->assertSee('confirm-unclaim', false);

        $this->actingAs(adminUser())->get(route('admin.claims.index'))->assertDontSee('confirm(', false);
    });

    it('positions the dialog panel above its backdrop so the buttons stay clickable', function () {
        $me = userWithRole('User');
        $object = claimableObject();
        claim($object, $me);

        // A non-positioned panel is painted below the fixed backdrop once the enter transition ends.
        expect(file_get_contents(resource_path('views/components/modal.blade.php')))
            ->toContain('class="relative mb-6 bg-white');

        $this->actingAs($me)->get(route('search.show', $object))->assertOk()->assertSee('confirm-unclaim', false);
    });
});

describe('the wait between unclaim emails', function () {
    it('sends one email, then blocks another for the same claim for 24 hours', function () {
        Mail::fake();
        $requester = User::factory()->create();
        $object = claimableObject();
        $claim = claim($object, User::factory()->create());

        $this->actingAs($requester)->post(route('claims.request-release', $object))->assertSessionHas('status');
        expect($claim->refresh()->release_requested_at)->not->toBeNull();

        $this->actingAs($requester)->post(route('claims.request-release', $object))->assertSessionHasErrors('message');
        $this->actingAs(adminUser())->post(route('claims.request-release', $object))->assertSessionHasErrors('message');
        Mail::assertSent(ClaimReleaseRequested::class, 1);

        $this->travel(25)->hours();

        $this->actingAs($requester)->post(route('claims.request-release', $object))->assertSessionHas('status');
        Mail::assertSent(ClaimReleaseRequested::class, 2);
    });

    it('follows the configured number of hours, and zero turns the wait off', function () {
        Mail::fake();
        $requester = User::factory()->create();
        $object = claimableObject();
        claim($object, User::factory()->create());

        config(['limits.release_request_cooldown_hours' => 2]);
        $this->actingAs($requester)->post(route('claims.request-release', $object));
        $this->travel(3)->hours();
        $this->actingAs($requester)->post(route('claims.request-release', $object))->assertSessionHas('status');

        config(['limits.release_request_cooldown_hours' => 0]);
        $this->actingAs($requester)->post(route('claims.request-release', $object))->assertSessionHas('status');
        Mail::assertSent(ClaimReleaseRequested::class, 3);
    });

    it('lets an administrator ask too, and shows the last request above the buttons to everyone', function () {
        Mail::fake();
        $owner = User::factory()->create();
        $object = claimableObject();
        claim($object, $owner);

        $this->actingAs(adminUser())->get(route('search.show', $object))
            ->assertSee('Ask to unclaim')
            ->assertSee('Unclaim')
            ->assertDontSee('Last unclaim request sent');

        $this->actingAs(adminUser())->post(route('claims.request-release', $object))->assertSessionHas('status');

        $this->actingAs(adminUser())->get(route('search.show', $object))
            ->assertSee('Last unclaim request sent')
            ->assertSee('Another request can be sent')
            ->assertSee('disabled', false);

        $this->actingAs($owner)->get(route('search.show', $object))
            ->assertSee('Last unclaim request sent')
            ->assertDontSee('Ask to unclaim');
    });
});

describe('asking to unclaim without a mail server', function () {
    it('picks the channel from the configured mailer unless it is forced', function () {
        config(['claims.release_request_channel' => 'auto']);

        foreach (['log', 'array', 'null'] as $mailer) {
            config(['mail.default' => $mailer]);
            expect(RequestClaimRelease::sendsMail())->toBeFalse();
        }

        config(['mail.default' => 'smtp']);
        expect(RequestClaimRelease::sendsMail())->toBeTrue();

        config(['claims.release_request_channel' => 'mailto']);
        expect(RequestClaimRelease::sendsMail())->toBeFalse();

        config(['mail.default' => 'log', 'claims.release_request_channel' => 'mail']);
        expect(RequestClaimRelease::sendsMail())->toBeTrue();
    });

    it('records the request and the wait, but sends nothing, and offers a mailto link', function () {
        Mail::fake();
        config(['claims.release_request_channel' => 'mailto']);
        $owner = User::factory()->create(['email' => 'olivia@example.test']);
        $requester = User::factory()->create();
        $object = claimableObject();
        $claim = claim($object, $owner);

        $this->actingAs($requester)->get(route('search.show', $object))
            ->assertSee('mailtoRequest', false)
            ->assertSee('olivia@example.test')
            ->assertSee('The button opens your own mail program.');

        $this->actingAs($requester)->postJson(route('claims.request-release', $object), ['message' => 'Need it'])->assertNoContent();

        Mail::assertNothingSent();
        expect($claim->refresh()->release_requested_at)->not->toBeNull()
            ->and(AuditLog::where('event', 'claim.release_requested')->first()->properties['via'])->toBe('mailto');

        $this->actingAs($requester)->postJson(route('claims.request-release', $object))
            ->assertUnprocessable()->assertJsonValidationErrors('message');
    });

    it('does not offer a mailto link when the server sends the email', function () {
        $object = claimableObject();
        claim($object, User::factory()->create());

        $this->actingAs(User::factory()->create())->get(route('search.show', $object))
            ->assertDontSee('mailtoRequest', false)
            ->assertDontSee('The button opens your own mail program.');
    });
});
