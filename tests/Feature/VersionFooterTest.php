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

it('shows the copyright and version to visitors', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('jgelon and contributors')
        ->assertSee('Version 9.8.7');
})->with(['home', 'login', 'register', 'password.request']);

it('runs the copyright up to the current year', function () {
    $this->travelTo('2027-03-01');

    $this->get(route('home'))->assertOk()->assertSee('© 2026–2027 jgelon and contributors');
});
