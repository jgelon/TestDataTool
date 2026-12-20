<?php

use App\Mail\ClaimReleaseRequested;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

describe('the API', function () {
    it('limits all requests per address, with a limit that can be set', function () {
        config(['limits.api_per_minute' => 3]);

        $statuses = collect(range(1, 5))->map(fn () => $this->getJson('/api/v1/datatypes')->status())->all();

        expect($statuses)->toBe([401, 401, 401, 429, 429]);
    });

    it('limits the mass import per user, stricter than other requests', function () {
        config(['limits.api_import_per_minute' => 2]);
        $type = importType();
        $payload = ['data_type_id' => $type->id, 'objects' => [['display_name' => 'x', 'data' => ['full_name' => 'x']]]];
        $user = adminUser();

        apiAs($user)->postJson('/api/v1/dataobjects/import', $payload)->assertOk();
        apiAs($user)->postJson('/api/v1/dataobjects/import', $payload)->assertOk();
        $refused = apiAs($user)->postJson('/api/v1/dataobjects/import', $payload)->assertStatus(429);

        expect($refused->headers->get('Retry-After'))->not->toBeNull();

        // Another person has their own allowance, and other requests are not affected.
        apiAs(adminUser())->postJson('/api/v1/dataobjects/import', $payload)->assertOk();
        apiAs($user)->getJson('/api/v1/datatypes')->assertOk();
    });
});

describe('the web application', function () {
    it('limits uploads of CSV files per user', function () {
        config(['limits.import_upload_per_minute' => 2]);
        $user = adminUser();

        $this->actingAs($user)->post(route('dataobjects.import.store'), [])->assertSessionHasErrors();
        $this->actingAs($user)->post(route('dataobjects.import.store'), [])->assertSessionHasErrors();
        $this->actingAs($user)->post(route('dataobjects.import.store'), [])->assertStatus(429);
    });

    it('limits bulk actions per user', function () {
        config(['limits.bulk_per_minute' => 2]);
        $user = adminUser();

        $this->actingAs($user)->delete(route('dataobjects.bulk.destroy'), [])->assertSessionHasErrors('objects');
        $this->actingAs($user)->post(route('dataobjects.bulk.claim'), [])->assertSessionHasErrors('objects');
        $this->actingAs($user)->delete(route('dataobjects.bulk.destroy'), [])->assertStatus(429);
        $this->actingAs(adminUser())->delete(route('dataobjects.bulk.destroy'), [])->assertSessionHasErrors('objects');
    });

    it('limits the number of requests to unclaim an object', function () {
        Mail::fake();
        config(['limits.release_request_cooldown_hours' => 0]);
        $requester = User::factory()->create();
        $object = claimableObject();
        claim($object, User::factory()->create());

        $statuses = collect(range(1, 6))->map(fn () => $this->actingAs($requester)->post(route('claims.request-release', $object))->status())->all();

        expect($statuses)->toBe([302, 302, 302, 302, 302, 429]);
        Mail::assertSent(ClaimReleaseRequested::class, 5);
    });
});

describe('the unclaim email', function () {
    it('is a mailable to the claimer, replying to the requester', function () {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'olivia@example.test']);
        $requester = User::factory()->create(['name' => 'Rob Requester', 'email' => 'rob@example.test']);
        $object = claimableObject();
        claim($object, $owner, ['test_ids' => 'T-5']);

        $this->actingAs($requester)->post(route('claims.request-release', $object), ['message' => 'Need it today']);

        Mail::assertSent(ClaimReleaseRequested::class, function (ClaimReleaseRequested $mail) {
            $mail->assertTo('olivia@example.test');
            $mail->assertHasReplyTo('rob@example.test');
            $mail->assertSeeInText('Need it today');
            $mail->assertSeeInText('T-5');
            $mail->assertDontSeeInText('Customer A');

            return str_contains($mail->envelope()->subject, 'Rob Requester');
        });
    });
});
