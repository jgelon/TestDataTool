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

## Searching and claiming data

Testers find test data under **Search Data**: pick a data type, enter a search value
and/or filters. Results never show everything: the name of an object is always
partly masked, and so are the properties of the data type that are marked as
*masked*. The values are masked on the server, so the real values are not in the page.

**Details.** *View details* on a result opens the object, still masked, with a form to claim it.

**Claiming.** A tester claims an object when using it for a test, with two optional
fields: *Test IDs* and *Reason*. An object can be held by one person at a time.

- The person who holds the claim sees **all values** of the object, each with a copy
  button (copies to the clipboard). Everybody else keeps seeing it masked, administrators included.
- Claimed objects are **left out of search results**, on the web and in the API. Switch
  on *Include claimed objects* in the search window (or pass `include_claimed=1` to
  `GET /api/v1/search`) to see them anyway; they show *Claimed by …*.
- **My data** (menu) lists everything you claimed, with real names. Tick objects and
  choose *Unclaim selected*, or use *Unclaim all*.
- On an object's details page the claimer has an **Unclaim** button. People with the
  permission `admin.claim.delete` (Admin and Super-Admin by default; run
  `php artisan migrate` on existing installations) have it for any claim, and `admin.claim.read` is needed to see the list of all claims.
- Everybody else sees who claimed the object, when, the test IDs and the reason, and
  can use **Ask to unclaim** to send the claimer an email with an optional message.
  The email only names the object masked, links to its details page and has the
  requester as reply address (the mailable `App\Mail\ClaimReleaseRequested`). It uses the normal Laravel mail settings (`MAIL_MAILER`,
  `MAIL_HOST`, ... in `.env`); with the default `log` mailer it is only written to the
  log. At most five requests a minute can be sent per user.
- Every unclaim (on the details page, My data and the administration page) asks for
  confirmation in a dialog of the application, not in the browser's own box.
- **Administration → Claims** (permission `admin.claim.read`) lists the claims of
  everybody. With `admin.claim.delete` an administrator can unclaim a single claim,
  or use *Remove claims…* to remove **all** claims or only the ones made **before a
  chosen moment**, for instance after a reset of a test environment. The moment is
  entered in the time zone of the application (`APP_TIMEZONE`). One audit line records
  such a bulk removal with the number of claims and the chosen moment.
- Deleting a user or an object also removes its claims. Claiming, unclaiming (also by
  an administrator) and unclaim requests are recorded in the [audit log](#audit-log)
  under the *Claims* group; the log keeps the test IDs and reasons.

## Data generators

Under **Generators** testers generate fictional values (an IBAN, a person with an email
address) and keep a history of what they generated. A generator is a class in
`app/Generators` that implements `App\Contracts\DataGenerator`; it is picked up automatically.

**Fictional IBANs.** The IBAN generator makes numbers that pass the IBAN check every
validator does (the ISO 13616 check digits) but can never belong to a real account:

| Country | How it is made fictional |
| ------- | ------------------------ |
| NL, GB  | The bank code is `TEST`, which is no bank (a real one comes from the bank's BIC, like `ABNA`). |
| DE      | The bank code (BLZ) starts with `0`, outside the clearing areas 1 to 8 that real German bank codes belong to. |
| BE, FR, ES | The national check digits in the account number are wrong on purpose. Every real number satisfies them, so these cannot be real. A system under test that also validates the national digits will refuse the number: that is the price of being certain. |

These are best-effort rules, checked against the public structure of the numbers, not
against a bank registry.

**Faker.** The generators that must always work (IBAN, person) do not use
[Faker](https://fakerphp.org): it is a development dependency, which the production
image (`composer install --no-dev`) does not contain. For richer generators later, extend
`App\Support\FakerGenerator`: it gives a `faker()` method with the locale of
`APP_FAKER_LOCALE`, and such a generator is only offered while Faker is installed, so it
simply does not show up where Faker is missing. To have these generators in production
too, make Faker a normal dependency with `composer require fakerphp/faker` (this moves it
from `require-dev` and updates `composer.lock`).

## Working with several objects at once

**Ticking objects in a list.** In the list of a data type (*View objects*) every object has a
checkbox, and the header has one for all objects on the page. With objects ticked:

- *Claim selected* (permission `dataobject.bulk_claim`) claims them all with the same test IDs and reason. Objects that somebody
  else claimed in the meantime are skipped. Each claim gets its own audit line, like a single claim.
- *Delete selected* (permission `dataobject.bulk_delete`) deletes them
  after a confirmation in a dialog. **Claimed objects are never deleted this way**: they are somebody's
  test data, so unclaim them first. Each deleted object gets its own audit line.
- Both permissions are given to Admin and Super-Admin by default (run `php artisan migrate` on existing
  installations); other roles only get them when you add them, so claiming and deleting a single object
  stays what everybody else uses. Every mass action has its own permission, so you can give a team
  claiming without deleting. The buttons and checkboxes only show for people who have one of them.
  Undoing an import needs `dataobject.bulk_delete` too, and the list itself needs `dataobject.read`
  (also for `GET /api/v1/dataobjects`).
- At most 100 objects at a time; claimed objects cannot be ticked and show a *Claimed* badge.

**Unique values.** A property of a data type can be marked *Unique value*. No two objects of that
data type may then have the same value for it, on the web form, in the API and in the mass import
(a CSV row or API object with a value that is taken is skipped and reported). Empty values do not count,
boolean properties are not checked, and a number matches whether it was stored as text or as a number.
Editing an object that keeps its own value always works, so objects that were created before the
setting was switched on (and may contain duplicates) can still be changed. The check looks at the
values in the database, so two requests at exactly the same moment could still both get through.

## Mass import of data objects

Users with the `dataobject.create` permission can create many objects at once.

**From a CSV file (web)**

1. Click **Import from CSV** next to *Add data object*, or **Import** on a data type (the type is then preselected).
2. Choose the data type, upload the file (`.csv`, `.txt` or `.tsv`) and tick *The first row contains column names* when it does.
3. Link each column to *Name of the object* or to a property of the type, or skip it. Columns are suggested from the header names. The name must be linked exactly once, every required property must be linked, and a property can only be linked once.
4. The import runs in the browser with a progress bar. Rows that are not valid (for instance a missing required value or a value that is not an option) are skipped and listed afterwards with their row number (the header counts as row 1); all other rows are created.

Notes:

- The delimiter (`,` `;` tab or `|`) is detected, UTF-8 and Windows-1252 files are supported, quoted fields may contain separators and line breaks, empty rows are ignored.
- For boolean properties `true/yes/y/ja/j/waar` and `false/no/n/nee/onwaar` are accepted; an empty cell is stored as empty.
- No queue worker is needed: the page processes the file in chunks. A closed browser tab only pauses the import; open it again from the import page to continue. Only the person who uploaded the file can see the import.
- The audit log gets one `dataobject.imported` line per import (with file name and counts), not one line per object.

| Setting | Default | Meaning |
| --- | --- | --- |
| `IMPORT_MAX_FILE_KB` | 5120 | Maximum size of the file |
| `IMPORT_MAX_ROWS` | 10000 | Maximum number of rows with data |
| `IMPORT_CHUNK_SIZE` | 100 | Rows handled per request |
| `IMPORT_API_MAX_OBJECTS` | 1000 | Maximum objects in one API request |
| `IMPORT_STALLED_MINUTES` | 5 | Minutes without progress after which a started import counts as stalled |

**Undoing an import.** When an import is finished, its page offers *Delete the imported objects* to people with
`dataobject.bulk_delete`, for instance after importing the wrong file. Objects that somebody claimed since stay.
One `dataobject.import_removed` audit line records it. Only objects created by CSV imports from now on
are linked to their import.

**Skipped rows.** The rows that were skipped are also kept in a CSV file: the original columns plus an *Import error*
column with the reason. The import page offers it as *Download the skipped rows*. Fix the rows (or the
data type, for instance a missing dropdown option) and import that file again. People who import also see their
five most recent imports on the first step of the import.

**Administration → Imports.** People with `admin.import.read` (Admin and Super-Admin by default; run
`php artisan migrate` on existing installations) see the imports of everybody, with a filter for the ones that
*need attention*: an import that stopped with an error (shown with its message), or that was started but made no
progress for `IMPORT_STALLED_MINUTES` (5), for instance because the browser was closed or no worker is running.
With `admin.import.manage` an administrator can:

- **Resume** such an import where it stopped. Nothing is imported twice. With a queue worker switched on it goes to the
  queue again; without one the administrator is sent to the import page, which carries on while it stays open.
  The objects are still created in the name of the person who uploaded the file.
- **Remove** an import that is not running, with its files. Objects that were created stay, but can no longer be
  undone as a whole import.
- Look at the details, the rows that were skipped and their reasons, and download the skipped rows of anybody.

Resuming and removing are recorded in the audit log (*Import resumed*, *Import removed*).

**In the background (queue worker).** By default the browser drives the import, which needs no extra
process. Set `IMPORT_QUEUE=true` to let a queue worker run imports instead, so the browser can be closed:

- It needs a real queue connection (`QUEUE_CONNECTION=database`, the default in `.env.example`) and a
  running worker: `php artisan queue:work` (in development, start it next to `composer run dev` if that does not already run one). With
  `QUEUE_CONNECTION=sync` imports stay in the browser.
- The import page then follows the progress and says the import runs in the background. When nothing
  moves for 30 seconds (for instance because no worker is running) it offers *Carry on in this browser*,
  so an import is never stuck. A worker works for `IMPORT_JOB_SECONDS` (25) at a time and then queues
  itself again.
- In the Docker image, `RUN_QUEUE_WORKER=true` starts a worker inside the container, next to the web
  server (see [Production container](#production-container)).

**Via the API**

`POST /api/v1/dataobjects/import` with a write token for a user that may create objects. Send a JSON array of objects instead of a CSV file:

```json
{
  "data_type_id": 1,
  "objects": [
    {"display_name": "Avery", "data": {"full_name": "Avery Jansen", "active": true}},
    {"display_name": "Bo", "data": {"full_name": "Bo Peters"}}
  ]
}
```

Valid objects are created, invalid ones are reported by their position (partial success):

```json
{"data": {"total": 2, "created": 1, "failed": 1, "results": [
  {"index": 0, "status": "created", "id": 12},
  {"index": 1, "status": "failed", "errors": ["The data.country field is invalid."]}
]}}
```

## Users, roles and authentication

### User and role administration

Users with the right permissions manage accounts under **Administration → Users**
and roles under **Administration → Roles**. Access is controlled by these
permissions, which are granted to roles:

| Permission                                                  | Allows                                   |
| ----------------------------------------------------------- | ---------------------------------------- |
| `user.read` / `user.create` / `user.update` / `user.delete` | viewing, creating, editing, deleting users |
| `role.read` / `role.create` / `role.update` / `role.delete` | the same for roles and their permissions |
| `audit.read`                                                | viewing the audit log (Admin and Super-Admin by default) |
| `admin.claim.read`                                          | seeing all claims under Administration → Claims (Admin and Super-Admin by default) |
| `admin.claim.delete`                                        | unclaiming objects claimed by somebody else, and removing claims in bulk (Admin and Super-Admin by default) |

A user can hold one or more roles; they are assigned on the user's create and edit
pages. A user's permissions are the combined permissions of their roles. Safeguards:

- Only a Super-Admin can grant the Super-Admin role, or edit or delete another Super-Admin.
- Nobody can delete their own account or change their own roles.
- Deleting a user keeps the data types and data objects they created.
- The Users pages show when each user last signed in and the permissions their roles give.

Run `php artisan migrate` after updating; the seeded roles (`php artisan db:seed`) are
Super-Admin, Admin, User and ReadOnly.

### Audit log

Under **Administration → Audit log** (permission `audit.read`) you can see who did what
and when. The same lines about one account show as *Recent activity* on that user's
details page. Lines can only be added, never edited or removed from the application.
Each line keeps the name of the actor and of what was touched as text, so it stays
readable after a user or record has been deleted. The page can be filtered by type,
user and period.

Recorded events:

- **Sign-ins**: successful sign-ins (also updating the *Last login* of the user), failed password sign-ins (with the email address that was tried) and failed single sign-on attempts (with the reason).
- **Users and roles**: created (also by registration or single sign-on), changed, roles changed (added and removed), deleted.
- **Data types and objects**: created, changed, deleted. A change lists what it was and became, for example `city: Utrecht → Leiden` for a data object value or `display_name: City → Town` for a property of a data type; properties that are added or removed are listed too. Values of masked properties are logged as well, so only people with `audit.read` should be trusted with them.
- **API tokens**: created and revoked. Token values are never stored.

Passwords and token values are never written to the log. Data object values are, when they change (masked ones too), so the log can contain sensitive test data. IP addresses are stored with every
line, so keep that in mind for privacy rules. Lines are not pruned automatically.

#### Sending the audit log to Graylog, Datadog and the like

Besides the database, audit lines can be copied to a log channel as JSON, one object
per line. Log platforms collect that with an agent, without credentials in the application.

| `.env` setting         | Meaning |
| ---------------------- | ------- |
| `AUDIT_LOG_CHANNEL`    | Channel from `config/logging.php`. Empty (default) = off. Ready to use: `audit_stdout` (container output) and `audit_file` (`storage/logs/audit-<date>.log`, `AUDIT_LOG_DAYS` days kept, default 30). |
| `AUDIT_LOG_VALUES`     | `true` (default) also sends the old and new values of changes. `false` sends only which fields changed, so data object values, masked ones too, stay in the application. |

Example line:

```json
{"message":"audit","context":{"audit_id":42,"event":"dataobject.updated","time":"2026-12-13T21:14:40+00:00","actor":{"id":1,"label":"Ada (ada@example.test)"},"subject":{"type":"App\\Models\\DataObject","id":7,"label":"Avery"},"ip":"10.0.0.5","properties":{"changes":{"city":"Utrecht → Leiden"}}},"level":200,"level_name":"INFO","channel":"production","datetime":"2026-12-13T21:14:40+00:00"}
```

- **Datadog**: use `AUDIT_LOG_CHANNEL=audit_stdout` in a container (the Datadog Agent collects container output and parses JSON) or `audit_file` with a file `logs:` entry of `type: file`, `service: testdatatool`, `source: laravel`.
- **Graylog**: have a Filebeat or Graylog Sidecar tail `audit_file` and send it to a Beats input, or collect the container output. Parse the JSON; `context.event`, `context.actor.label` and `context.subject.label` are good fields to index.
- A failing log channel never blocks the action that is recorded; the error is only reported. The copy is made at the moment of the action, so lines from before you switch it on are not sent.
- Retention of the shipped copy is up to the log platform; the database keeps its own lines.

### Where accounts come from

`AUTH_USER_SOURCE` in `.env` decides how people sign in:

| Value             | Behaviour                                                                                           |
| ----------------- | --------------------------------------------------------------------------------------------------- |
| `local` (default) | Accounts live in the application: registration, password login and the Users pages are available. |
| `oidc`            | People sign in through an OpenID Connect provider. Registration, password reset and creating or editing users are switched off. The Users pages stay, to look at accounts and their effective rights and to remove old accounts; the Roles pages stay too. |

### OpenID Connect (`AUTH_USER_SOURCE=oidc`)

Sign-in uses Laravel Socialite with the `socialiteproviders/openidconnect` driver (discovery,
PKCE, nonce and ID token validation). Set these in `.env`:

| Variable                 | Default            | Purpose                                                                                   |
| ------------------------ | ------------------ | ----------------------------------------------------------------------------------------- |
| `OIDC_ISSUER`            |                    | Issuer URL of the provider (https). **Required.**                                         |
| `OIDC_CLIENT_ID`         |                    | Client id. **Required.**                                                                  |
| `OIDC_CLIENT_SECRET`     |                    | Client secret. **Required.**                                                              |
| `OIDC_REDIRECT_URI`      | `/auth/oidc/callback` | Callback URL registered at the provider.                                               |
| `OIDC_SCOPES`            | `openid profile email` | Requested scopes (add `groups` if your provider needs it).                            |
| `OIDC_LABEL`             | `Single sign-on`   | Text of the sign-in button.                                                               |
| `OIDC_GROUPS_CLAIM`      | `groups`           | Claim that holds the user's groups.                                                       |
| `OIDC_GROUP_PREFIX`      | `TDT_`             | Only groups with this prefix count; the rest is the role name.                            |
| `OIDC_DEFAULT_ROLE`      |                    | Role for users without a matching group.                                                  |
| `OIDC_REQUIRE_ROLE`      | `true`             | Refuse sign-in when the user ends up without a role.                                      |
| `OIDC_AUTO_CREATE_USERS` | `true`             | Create an account at the first sign-in.                                                   |
| `OIDC_LINK_BY_EMAIL`     | `false`            | Link a first sign-in to an existing local account with the same email. Only enable when the provider verifies email addresses. |
| `OIDC_LOCAL_LOGIN`       | `false`            | Keep the password form as a fallback next to single sign-on.                              |

**Groups become roles.** On every sign-in the groups from the provider are translated to
existing roles: `TDT_Admin` gives the role `Admin` (prefix removed; case and punctuation are
ignored, so `TDT_Super-Admin` gives `Super-Admin`, and `CN=TDT_Admin,OU=...` is reduced to
`TDT_Admin`). Roles are synchronised at each sign-in, never created from groups, and their
permissions stay managed in the application.

A step-by-step setup for authentik, with troubleshooting, is in
[docs/oidc-authentik.md](docs/oidc-authentik.md).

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

## Rate limits

Requests over a limit get a `429` answer with a `Retry-After` header. The limits are per minute and can be
changed in `.env` (see `config/limits.php`):

| Setting | Default | Applies to |
| --- | --- | --- |
| `RATE_LIMIT_API` | 60 | All API requests, per IP address and before authentication, so guessing tokens is limited too |
| `RATE_LIMIT_API_IMPORT` | 6 | `POST /api/v1/dataobjects/import`, per user (each request can hold many objects) |
| `RATE_LIMIT_IMPORT_UPLOAD` | 10 | Uploading a CSV file for import, per user |
| `RATE_LIMIT_BULK` | 20 | Bulk delete and bulk claim, per user |

Fixed limits: 5 *Ask to unclaim* emails a minute per user, 120 search suggestions a minute, and 5 failed sign-ins
per account and address. Behind a reverse proxy the real client address is used (trusted proxies are enabled).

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
apply pending migrations (skip this with `RUN_MIGRATIONS=false`, for a second
container that shares the database). If `RUN_SEEDERS=true` is set, it also runs
`php artisan db:seed --force`. Seeding is disabled by default; the sample
seeders include development accounts and data, so review them before enabling
seeding in production.

### Queue worker

To run [imports in the background](#mass-import-of-data-objects), set `IMPORT_QUEUE=true` and
`QUEUE_CONNECTION=database` (the jobs table is created by the migrations) and run a worker in one of two ways:

- **In the same container:** set `RUN_QUEUE_WORKER=true`. The entrypoint starts `php artisan queue:work` as the
  web server's user next to Apache, restarts it when it stops (it stops itself every hour, so a new version
  is picked up) and the worker stops with the container. This is the simplest setup.
- **As its own container**, from the same image, with the same environment, database and storage:

  ```yaml
  services:
    app:
      image: ghcr.io/jgelon/testdatatool:latest
      env_file: .env.production
      volumes: [storage:/var/www/html/storage]
    worker:
      image: ghcr.io/jgelon/testdatatool:latest
      command: php artisan queue:work --sleep=3 --tries=1 --max-time=3600
      env_file: .env.production
      environment: { RUN_MIGRATIONS: "false" }
      restart: unless-stopped
      volumes: [storage:/var/www/html/storage]
  volumes:
    storage:
  ```

  The uploaded CSV files are in `storage/`, so both containers must share it (and an SQLite database file,
  if you use one; with MySQL they share the database). The default cache and queue drivers use the database.

Without a worker nothing breaks: the import page offers to carry on in the browser.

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
