<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The themes of the person generator. A theme is one JSON file: see docs/development.md.
 *
 * @phpstan-type Theme array{label: string, email_domains: list<string>, names: list<string>, first_names: list<string>, last_names: list<string>, email_numbers: bool}
 */
class PersonThemes
{
    public const DEFAULT = 'dutch';

    /** @var array<string, Theme>|null */
    private ?array $themes = null;

    /**
     * @return array<string, Theme>
     */
    public function all(): array
    {
        if ($this->themes !== null) {
            return $this->themes;
        }

        $themes = [];

        foreach ($this->directories() as $directory) {
            foreach (File::glob($directory.'/*.json') ?: [] as $path) {
                $theme = $this->load($path);

                if ($theme !== null) {
                    $themes[pathinfo($path, PATHINFO_FILENAME)] = $theme;
                }
            }
        }

        uasort($themes, fn (array $left, array $right): int => strcasecmp($left['label'], $right['label']));

        return $this->themes = $themes;
    }

    /**
     * @return Theme|null
     */
    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    public function defaultKey(): string
    {
        $themes = $this->all();

        return isset($themes[self::DEFAULT]) ? self::DEFAULT : (string) array_key_first($themes);
    }

    /**
     * @return array{name: string, email: string}
     */
    public function person(string $key): array
    {
        $theme = $this->find($key) ?? $this->find($this->defaultKey());

        if ($theme === null) {
            throw new \RuntimeException('There are no person themes.');
        }

        $name = $this->name($theme);

        return ['name' => $name, 'email' => $this->email($theme, $name)];
    }

    /**
     * @return list<string>
     */
    private function directories(): array
    {
        $extra = config('generators.person_themes_path');

        return array_values(array_filter([
            resource_path('person-themes'),
            is_string($extra) && $extra !== '' ? $extra : null,
        ], fn (?string $directory): bool => $directory !== null && File::isDirectory($directory)));
    }

    /**
     * @return Theme|null
     */
    private function load(string $path): ?array
    {
        $data = json_decode((string) file_get_contents($path), true);

        $strings = fn (mixed $list): array => is_array($list)
            ? array_values(array_unique(array_filter(array_map(fn (mixed $item): string => is_string($item) ? trim($item) : '', $list))))
            : [];

        $theme = [
            'label' => is_array($data) && is_string($data['label'] ?? null) ? trim($data['label']) : '',
            'email_domains' => $strings($data['email_domains'] ?? null),
            'names' => $strings($data['names'] ?? null),
            'first_names' => $strings($data['first_names'] ?? null),
            'last_names' => $strings($data['last_names'] ?? null),
            'email_numbers' => (bool) ($data['email_numbers'] ?? true),
        ];

        $hasNames = $theme['names'] !== [] || ($theme['first_names'] !== [] && $theme['last_names'] !== []);
        $validDomains = $theme['email_domains'] !== [] && array_filter(
            $theme['email_domains'],
            fn (string $domain): bool => ! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', $domain),
        ) === [];

        if ($theme['label'] === '' || ! $hasNames || ! $validDomains) {
            Log::warning('Person theme skipped: it needs a label, email_domains, and names or first_names with last_names.', ['file' => $path]);

            return null;
        }

        return $theme;
    }

    /**
     * @param  Theme  $theme
     */
    private function name(array $theme): string
    {
        $combined = $theme['first_names'] !== [] && $theme['last_names'] !== [];

        if ($theme['names'] !== [] && (! $combined || random_int(0, 1) === 0)) {
            return $theme['names'][array_rand($theme['names'])];
        }

        return $theme['first_names'][array_rand($theme['first_names'])].' '.$theme['last_names'][array_rand($theme['last_names'])];
    }

    /**
     * @param  Theme  $theme
     */
    private function email(array $theme, string $name): string
    {
        $local = trim((string) preg_replace('/[^a-z0-9]+/', '.', strtolower(Str::ascii($name))), '.');

        if ($theme['email_numbers']) {
            $local .= random_int(1, 99);
        }

        return $local.'@'.$theme['email_domains'][array_rand($theme['email_domains'])];
    }
}
