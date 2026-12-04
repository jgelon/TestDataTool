<?php

it('persists the selected Dutch language across page requests', function () {
    $this->post(route('language.switch'), [
        'locale' => 'nl',
    ])->assertRedirect();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="nl">', false)
        ->assertSee('Hoe het werkt')
        ->assertSee('Taal')
        ->assertSee(route('language.switch'), false)
        ->assertSee('English')
        ->assertSee('Nederlands');
});

it('rejects unsupported languages without changing the selected language', function () {
    $this->post(route('language.switch'), [
        'locale' => 'fr',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('locale');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('How it works');
});
