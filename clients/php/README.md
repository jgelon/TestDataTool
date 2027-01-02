# testdatatool-client (PHP / Laravel)

A fluent client for the [TestDataTool](https://github.com/jgelon/TestDataTool) API. You give it the address and an API key, TestDataTool does the rest: claim test data for a test, search, create and import objects.

Needs PHP 8.2 or newer and Guzzle (already there in Laravel). Works in any PHP project; in Laravel it also registers a config file and a facade.

## Install

The package is attached as a file to every [release](https://github.com/jgelon/TestDataTool/releases): `testdatatool-client-php-<version>.zip`. Tell Composer where to fetch it, in the `composer.json` of your project:

```json
{
    "repositories": [
        {
            "type": "package",
            "package": {
                "name": "jgelon/testdatatool-client",
                "version": "1.2.3",
                "dist": {
                    "url": "https://github.com/jgelon/TestDataTool/releases/download/v1.2.3/testdatatool-client-php-1.2.3.zip",
                    "type": "zip"
                },
                "require": { "php": "^8.2", "guzzlehttp/guzzle": "^7.8" },
                "autoload": { "psr-4": { "JGelon\\TestDataTool\\": "src/" } },
                "extra": {
                    "laravel": {
                        "providers": ["JGelon\\TestDataTool\\Laravel\\TestDataToolServiceProvider"],
                        "aliases": { "Tdt": "JGelon\\TestDataTool\\Laravel\\Tdt" }
                    }
                }
            }
        }
    ]
}
```

Then `composer require jgelon/testdatatool-client`. To upgrade, change the version and the URL.

## Use

Create an API key in TestDataTool (API tokens page; a read key can only search and read).

```php
use JGelon\TestDataTool\TestDataTool;

$tdt = new TestDataTool('https://tdt.example.com', getenv('TDT_API_KEY'));

// Claim a free object for your test and give it back when you are done.
$person = $tdt->claim('person')
    ->where('country', 'Netherlands')
    ->testIds('TC-12')
    ->reason('checkout flow')
    ->next();

$email = $person->get('email');
$person->release();

// Or let the client release for you, also when the callback throws:
$tdt->claim('person')->where('country', 'Netherlands')->use(function ($person) {
    login($person->get('email'), $person->get('password'));
});

// No free object? tryNext() returns null, next() throws NoFreeObjectException.
$maybe = $tdt->claim('person')->where('country', 'Belgium')->tryNext();
```

### Search

```php
$page = $tdt->search('person')
    ->text('Avery')
    ->where('country', 'Netherlands', 'Belgium')     // any of these
    ->between('birthday', '1990-01-01')              // strings or DateTimeInterface
    ->includeClaimed()
    ->get();                                         // ['data' => [...], 'meta' => ['total' => ...]]

$all = $tdt->search('person')->where('country', 'NL')->all();
$first = $tdt->search('person')->first();
$count = $tdt->search('person')->count();
```

### Create, read, import

```php
$object = $tdt->objects()->create('person', 'Avery Test', ['email' => 'avery@example.test']);
$again = $tdt->objects()->get($object['id']);
$summary = $tdt->objects()->import('person', $rows);   // up to 1000 at a time, rows: ['display_name' => ..., 'data' => [...]]
$types = $tdt->dataTypes()->list();
```

A data type is given by name (`'person'`) or by numeric id. Names are resolved once and remembered.

### Errors

Every API error is a `TestDataToolException` with `status`, `errors` (per field, for 422), `retryAfterSeconds` (429) and the helpers `isUnauthorized()`, `isForbidden()`, `isNotFound()`, `isConflict()`, `isValidation()`, `isRateLimited()`.

### Laravel

The service provider and the `Tdt` facade are discovered automatically. Put this in your `.env`:

```
TDT_URL=https://tdt.example.com
TDT_API_KEY=...
```

```php
use JGelon\TestDataTool\Laravel\Tdt;

$person = Tdt::claim('person')->where('country', 'Netherlands')->next();
// or inject JGelon\TestDataTool\TestDataTool
```

Publish the config with `php artisan vendor:publish --tag=testdatatool-config` if you want to change it.

## Development

```sh
cd clients/php
composer install
composer test
```
