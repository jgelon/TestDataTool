<?php

use App\Generators\PersonGenerator;
use App\Support\PersonThemes;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

function themeDirectory(array $themes): string
{
    $directory = sys_get_temp_dir().'/tdt-themes-'.Str::random(8);
    File::makeDirectory($directory);

    foreach ($themes as $file => $content) {
        File::put($directory.'/'.$file, is_array($content) ? json_encode($content) : $content);
    }

    return $directory;
}

it('ships valid themes, each with domains that cannot belong to a real person', function () {
    $themes = app(PersonThemes::class)->all();

    expect(array_keys($themes))->toContain('dutch', 'lord-of-the-rings', 'spices', 'actors')
        ->and(count(glob(resource_path('person-themes/*.json'))))->toBe(count($themes));

    foreach ($themes as $key => $theme) {
        foreach ($theme['email_domains'] as $domain) {
            expect($domain)->toMatch('/(^example\.(com|org|net)$|\.(example|test)$)/', "theme $key uses $domain");
        }
    }
});

it('makes an email address that matches the name, in a domain of the theme', function () {
    $themes = app(PersonThemes::class);

    foreach (range(1, 25) as $ignored) {
        $person = $themes->person('spices');
        [$local, $domain] = explode('@', $person['email']);

        expect($local)->toBe(trim(preg_replace('/[^a-z0-9]+/', '.', strtolower(Str::ascii($person['name']))), '.'))
            ->and($themes->find('spices')['email_domains'])->toContain($domain)
            ->and($person['email'])->toBeEmail();
    }

    expect($themes->find('spices')['names'])->toContain('C. Innamon')
        ->and($themes->find('lord-of-the-rings')['email_domains'])->toContain('middleearth.example');
});

it('combines first and last names and numbers the address for the Dutch theme', function () {
    $person = app(PersonThemes::class)->person('dutch');

    expect($person['name'])->toContain(' ')
        ->and($person['email'])->toMatch('/^[a-z0-9.]+\d{1,2}@example\.(com|org|net)$/');
});

it('offers the themes as a setting of the person generator, and generates in the chosen theme', function () {
    $generator = app(PersonGenerator::class);
    $settings = $generator->settings();

    expect($settings['theme']['default'])->toBe('dutch')
        ->and(array_keys($settings['theme']['options']))->toContain('dutch', 'actors');

    $actors = app(PersonThemes::class)->find('actors')['names'];
    $data = $generator->generate(['theme' => 'actors']);

    expect($actors)->toContain($data['Name'])
        ->and($data['Email'])->toEndWith('.example');
});

it('generates through the page with the chosen theme and stores it in the history', function () {
    $user = userWithRole('User');

    $this->actingAs($user)->get(route('generators.show', ['generator' => 'person']))
        ->assertOk()
        ->assertSee('name="settings[theme]"', false)
        ->assertSee('Famous actors');

    $this->actingAs($user)->post(route('generators.generate', ['generator' => 'person']), ['settings' => ['theme' => 'lord-of-the-rings']])
        ->assertRedirect();

    $history = $user->generatorHistories()->firstOrFail();

    expect($history->settings)->toBe(['Theme' => 'Lord of the Rings characters'])
        ->and($history->data['Email'])->toMatch('/@(middleearth|shire)\.example$/');

    $this->actingAs($user)->post(route('generators.generate', ['generator' => 'person']), ['settings' => ['theme' => 'nope']])
        ->assertSessionHasErrors('settings.theme');
});

it('picks up extra themes from PERSON_THEMES_PATH, lets them replace built-in ones, and skips invalid files', function () {
    $directory = themeDirectory([
        'elves.json' => ['label' => 'Elves', 'email_domains' => ['elves.test'], 'first_names' => ['Lúthien'], 'last_names' => ['Tinúviel']],
        'actors.json' => ['label' => 'My actors', 'email_domains' => ['cast.test'], 'names' => ['Jane Doe']],
        'no-domains.json' => ['label' => 'Broken', 'names' => ['A B']],
        'bad-domain.json' => ['label' => 'Bad', 'email_domains' => ['gmail'], 'names' => ['A B']],
        'no-names.json' => ['label' => 'Empty', 'email_domains' => ['x.test'], 'first_names' => ['Only']],
        'not-json.json' => '{nope',
    ]);

    config(['generators.person_themes_path' => $directory]);
    $themes = app(PersonThemes::class);

    expect(array_keys($themes->all()))->toContain('elves', 'dutch', 'actors');
    expect(array_keys($themes->all()))->not->toContain('no-domains');
    expect(array_keys($themes->all()))->not->toContain('bad-domain');
    expect(array_keys($themes->all()))->not->toContain('no-names');
    expect(array_keys($themes->all()))->not->toContain('not-json');
    expect($themes->find('actors')['label'])->toBe('My actors');
    expect($themes->person('elves')['email'])->toMatch('/^luthien\.tinuviel\d{1,2}@elves\.test$/');
    expect($themes->person('actors')['name'])->toBe('Jane Doe');
    expect($themes->person('actors')['email'])->toMatch('/^jane\.doe\d{1,2}@cast\.test$/');

    File::deleteDirectory($directory);
});
