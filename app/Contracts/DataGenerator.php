<?php

namespace App\Contracts;

interface DataGenerator
{
    public function key(): string;

    public function name(): string;

    /**
     * @return array<string, array{label: string, options: array<string, string>, default: string}>
     */
    public function settings(): array;

    /**
     * @param  array<string, string>  $settings
     * @return array<string, string>
     */
    public function generate(array $settings = []): array;
}
