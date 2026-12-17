<?php

namespace App\Support;

use App\Contracts\DataGenerator;
use Faker\Factory;
use Faker\Generator;
use RuntimeException;

/**
 * Base class for generators that want the real Faker library, for the many kinds of
 * fake data it offers (addresses, companies, texts, ...).
 *
 * Faker is a development dependency, so the production image does not have it. A
 * generator that extends this class is only offered while Faker is installed: the
 * registry skips it otherwise. To have them in production too, make Faker a normal
 * dependency (`composer require fakerphp/faker`, which moves it from require-dev).
 *
 * Generators that do not need Faker should not extend this class, and the
 * generators that must always work (IBAN, person) must not use Faker at all.
 */
abstract class FakerGenerator implements DataGenerator
{
    public static function isAvailable(): bool
    {
        return class_exists(Factory::class);
    }

    /**
     * A Faker instance for the locale of the application (APP_FAKER_LOCALE).
     */
    protected function faker(): Generator
    {
        if (! static::isAvailable()) {
            throw new RuntimeException('Faker is not installed. Run "composer require fakerphp/faker" to use this generator.');
        }

        return Factory::create((string) config('app.faker_locale', 'en_US'));
    }
}
