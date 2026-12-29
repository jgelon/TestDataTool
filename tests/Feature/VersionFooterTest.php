<?php

use App\Models\User;

beforeEach(function () {
    config(['app.version' => '9.8.7']);
});

it('shows the running version to signed in users', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Version 9.8.7');
});

it('keeps the version from visitors', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('9.8.7');
});

it('shows the copyright to everyone, up to the current year', function () {
    $this->travelTo('2027-03-01');

    $this->get(route('home'))->assertOk()->assertSee('© 2026–2027 jgelon and contributors');
});

it('shows the copyright but not the version on the sign-in pages', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('jgelon and contributors')
        ->assertDontSee('9.8.7');
})->with(['login', 'register', 'password.request']);
