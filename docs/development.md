# Development

For people who change the code. Everything for users and administrators is in the other documents.

## Running it locally

Requirements: PHP 8.3 or later, Composer, Node.js 22 and npm. See [Installation](installation.md#from-the-source-code):

```bash
touch database/database.sqlite
composer run setup
composer run dev
php artisan db:seed        # optional: sample accounts and data
```

For background imports start `php artisan queue:work` next to it (and set `IMPORT_QUEUE=true`).

## Tests

```bash
composer test
```

The tests use Laravel's testing environment and an in-memory SQLite database. Check the frontend build separately with `npm ci && npm run build`.
GitHub Actions runs both on every push and pull request; after they pass, a push to `main` builds and publishes the container image.

Code style is Laravel Pint (`./vendor/bin/pint`).

## Conventions

- Business logic lives in action classes under `app/Actions`, with a `handle()` method. Controllers stay thin.
- Validation rules for data objects are shared by the form, the API and the CSV import: change them in `App\Support\DataObjectRules`.
- Authorisation uses spatie/laravel-permission. A new permission needs an entry in `database/seeders/RolesSeeder.php` **and** a migration that
  adds it to existing installations.
- Anything that should be traceable goes through `App\Actions\Audit\RecordAudit`; never put secrets in the properties.
- A change to a new base folder under `app/` or to the dependencies is discussed first (see `AGENTS.md`).

## Security updates

The *Security updates* workflow audits the PHP and JavaScript packages on `main` every day, and can be started by hand
under **Actions**. When a package has a known problem it opens (or refreshes) a pull request from
`fix/security-updates`, which it overwrites, so do not add your own commits there. The run fails when a problem cannot
be solved within the version ranges. It needs **Settings → Actions → General → Allow GitHub Actions to create and
approve pull requests**.

## Translations

All text for people is wrapped in `__()` and translated in `lang/nl.json`. New text always gets a Dutch translation.

```bash
composer require --dev laravel-lang/publisher kkomelin/laravel-translatable-string-exporter   # once
php artisan lang:update nl           # framework translations
php artisan translatable:export nl   # find new strings in the code and add them to lang/nl.json
```

## Adding a generator

A generator is a class in `app/Generators` that implements `App\Contracts\DataGenerator`; it is picked up automatically and appears under
**Generators**. The IBAN and person generators work without Faker, because Faker is a development dependency that the production image does not
contain. A generator that wants Faker extends `App\Support\FakerGenerator` (it gets a `faker()` method with the locale `APP_FAKER_LOCALE`) and is only
offered where Faker is installed. To offer those in production, make Faker a normal dependency with `composer require fakerphp/faker`.

## The API documentation

The OpenAPI document behind `/admin/api-docs` is generated from the API routes, form requests and resources by [Scramble](https://scramble.dedoc.co), so it follows the code.
Type the return values of controllers and describe endpoints with PHPDoc to improve it. A test fails when an `api/v1` route is missing from the document.
