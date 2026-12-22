<?php

it('ships the logo and the mark as separate files', function () {
    expect(public_path('logo.svg'))->toBeFile()
        ->and(public_path('logo-mark.svg'))->toBeFile()
        ->and(public_path('favicon.ico'))->toBeFile()
        ->and(public_path('apple-touch-icon.png'))->toBeFile()
        ->and(file_get_contents(public_path('logo.svg')))->toContain('TestDataTool', 'TEST DATA MANAGEMENT')
        ->and(file_get_contents(public_path('logo-mark.svg')))->not->toContain('<text');
});

it('uses the full logo on the landing, login and dashboard pages and the mark in the navbar and favicon', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('TEST DATA MANAGEMENT', false)
        ->assertSee(asset('logo-mark.svg'), false);

    $this->get(route('login'))->assertOk()->assertSee('TEST DATA MANAGEMENT', false);

    $this->actingAs(adminUser())->get(route('dashboard'))->assertOk()->assertSee('TEST DATA MANAGEMENT', false);

    // The navbar shows the mark only.
    $this->actingAs(adminUser())->get(route('datatypes.index'))->assertOk()->assertDontSee('TEST DATA MANAGEMENT', false)
        ->assertSee('tdt-grad-top-left', false);
});
