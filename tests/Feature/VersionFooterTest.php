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
