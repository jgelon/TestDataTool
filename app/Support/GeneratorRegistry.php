<?php

namespace App\Support;

use App\Contracts\DataGenerator;
use Illuminate\Support\Facades\File;
use LogicException;

class GeneratorRegistry
{
    /**
     * @return array<string, DataGenerator>
     */
    public function all(): array
    {
        $generators = [];

        foreach (File::files(app_path('Generators')) as $file) {
            $class = 'App\\Generators\\'.$file->getFilenameWithoutExtension();

            if (! class_exists($class) || ! is_subclass_of($class, DataGenerator::class)) {
                throw new LogicException("Generator class [$class] must implement ".DataGenerator::class.'.');
            }

            // Generators built on Faker are only offered while Faker is installed (it is a dev dependency).
            if (is_subclass_of($class, FakerGenerator::class) && ! FakerGenerator::isAvailable()) {
                continue;
            }

            $generator = app($class);
            $key = $generator->key();

            if (isset($generators[$key])) {
                throw new LogicException("Generator key [$key] is registered more than once.");
            }

            $generators[$key] = $generator;
        }

        uasort($generators, fn (DataGenerator $left, DataGenerator $right): int => strcasecmp($left->name(), $right->name()));

        return $generators;
    }

    public function find(string $key): ?DataGenerator
    {
        return $this->all()[$key] ?? null;
    }
}
