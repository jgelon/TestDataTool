# TestDataTool

TestDataTool is a Laravel application for defining reusable data types and their
properties, then representing test records as structured data objects. The goal
is to make it easier to create consistent, realistic data for testing.

## Local development

Requirements: PHP 8.3 or later, Composer, Node.js 22, and npm.

From the project directory:

```powershell
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
composer run setup
composer run dev
```

Create the SQLite file if it is missing; Laravel requires it before connecting.
The setup script installs dependencies, creates `.env` if needed, generates an
application key, runs local migrations, and builds the frontend assets. The
development command starts the Laravel server, queue listener, and Vite.

Open [http://localhost:8000](http://localhost:8000). The example environment
uses SQLite, `APP_ENV=local`, and `APP_DEBUG=true`. Use this mode only on a
trusted development machine.

To load the sample roles, users, data types, and data objects locally:

```powershell
php artisan db:seed
```

The sample users and data are intended for development and testing. Review the
seeders before using them in a shared or production environment.

### Translations

The application uses Laravel's translation system for all user-facing text. Text displayed in views and controllers should be wrapped in translation helpers such as:

```php
{{ __('View details') }}
```

To manage translations, the following packages are used:

```Shell
composer require --dev laravel-lang/publisher
composer require --dev kkomelin/laravel-translatable-string-exporter
```

Laravel framework translations can be added or updated with:

```Shell
php artisan lang:add nl
php artisan lang:update nl
```

Application-specific translations can be extracted from the codebase with:

```Shell
php artisan translatable:export nl
```

This generates or updates lang/nl.json with all translation strings found in the project. Translate the values in this file to provide support for additional languages.

When adding new user-facing text, always use translation helpers instead of hardcoded strings to ensure future language support.

## Authentication

By default accounts are managed in the application (Administration → Users). Set
`AUTH_USER_SOURCE=oidc` to sign in through an OpenID Connect provider instead, with
roles taken from the user's groups. See [docs/oidc-authentik.md](docs/oidc-authentik.md).

## API documentation

The REST API (`/api/v1`) is documented with Swagger UI at `/admin/api-docs`,
linked from the **Administration** menu for signed-in users. Create a personal
access token on the API tokens page and enter it under **Authorize** to try
requests from the page.

The OpenAPI document behind it is generated at request time by
[Scramble](https://scramble.dedoc.co) from the API routes, form requests and
API resources, so it follows the code and needs no manual upkeep. To improve
what is generated, type your controller return values and describe endpoints
with PHPDoc. The test suite fails when an `api/v1` route is missing from the
document. The document is served to signed-in users only, at
`/admin/api-docs/openapi.json`, and Swagger UI is bundled with the frontend
build, so the page needs no external CDN.

## Tests

Run the PHP test suite with:

```powershell
composer test
```

The tests use Laravel's testing environment and an in-memory SQLite database.
To check the frontend build separately:

```powershell
npm ci
npm run build
```

GitHub Actions runs the tests and frontend build on pushes and pull requests.
After those checks pass, a push to `main` builds and publishes the container
image to GitHub Container Registry (GHCR).

## Production container

Build the image locally:

```powershell
docker build -t testdatatool:local .
```

If your network uses TLS inspection, pass the company CA as a local BuildKit
secret:

```powershell
docker build --secret id=zscaler-ca,src=/path/to/company-root-ca.crt -t testdatatool:local .
```

The CA is used only while installing build dependencies; it is not included in
the image. GitHub Actions does not pass this secret.

The container listens on port 80. Before running it, generate an application
key once with `php artisan key:generate --show` and provide it as `APP_KEY`.
Keep that key stable and store it as a deployment secret. For production, use a
reachable database service and configure its connection with `DB_CONNECTION`,
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. The
image includes the MySQL PDO driver. The default SQLite database is inside the
container filesystem; use persistent storage or an external database if its
data must survive container replacement.

For example, with a deployment environment file named `.env.production`:

```powershell
docker run -d --name testdatatool --restart unless-stopped -p 8080:80 --env-file .env.production ghcr.io/jgelon/testdatatool:latest
```

Set at least `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, and the
appropriate database settings in that file. Do not commit production
environment files or secrets.

On container startup, the entrypoint runs `php artisan migrate --force` to
apply pending migrations. If `RUN_SEEDERS=true` is set, it also runs
`php artisan db:seed --force`. Seeding is disabled by default; the sample
seeders include development accounts and data, so review them before enabling
seeding in production.

## GHCR images

Each successful push to `main` publishes:

- `ghcr.io/jgelon/testdatatool:latest`
- `ghcr.io/jgelon/testdatatool:<run-number>` — the GitHub Actions workflow run
  number for that build

Pull the latest image with:

```powershell
docker pull ghcr.io/jgelon/testdatatool:latest
```

If the GHCR package is private, authenticate with `docker login ghcr.io` first.
