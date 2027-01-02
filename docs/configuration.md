# Configuration

Settings are environment variables, in the `.env` file when running from source and in the environment (or
`--env-file`) of a container. `.env.example` lists them with comments. Only what you want to change needs to be set.

## Application

| Setting | Default | Meaning |
| --- | --- | --- |
| `APP_ENV` | `local` | Use `production` for anything shared. |
| `APP_DEBUG` | `true` | Must be `false` in production. |
| `APP_KEY` | | Encryption key. Required; generate once with `php artisan key:generate --show` and keep it stable. |
| `APP_URL` | `http://localhost:8000` | The address people use. |
| `TRUSTED_PROXIES` | `PRIVATE_SUBNETS` | Addresses or CIDR ranges of your reverse proxy, comma separated. `*` trusts whoever connects. |
| `APP_LOCALE` | `en` | Default language (`en` or `nl`); every person can switch. |
| `AUTH_USER_SOURCE` | `local` | `local` or `oidc`, see [Signing in](authentication.md). |
| `AUTH_REGISTRATION` | `true` | Set to `false` to stop people registering their own local account. |

## Database

SQLite is the default (a file in `database/`). For MySQL set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME` and `DB_PASSWORD`.

## Mail

Used for the *Ask to unclaim* emails. With the default `MAIL_MAILER=log` mails are only written to the log. For real mail
set for instance:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=tdt@example.com
MAIL_FROM_NAME="TestDataTool"
```

Without a real mailer (`log`, `array` or `null`) the application cannot send email. *Ask to unclaim* then still works:
the button records the request (audit log and the wait between requests) and opens the user's own mail program with a
prepared message, through a `mailto:` link. With a mailer configured the server sends the email itself.
`CLAIM_RELEASE_REQUEST_CHANNEL` forces one of the two: `mail`, `mailto`, or `auto` (the default: `mail` when a real mailer
is configured). In `mailto` mode the user sees the email address of the person who claimed the object.

## Imports

| Setting | Default | Meaning |
| --- | --- | --- |
| `IMPORT_MAX_FILE_KB` | 5120 | Maximum size of a CSV file |
| `IMPORT_MAX_ROWS` | 10000 | Maximum rows with data in one file |
| `IMPORT_CHUNK_SIZE` | 100 | Rows handled per step while an import runs |
| `IMPORT_API_MAX_OBJECTS` | 1000 | Maximum objects in one API request |
| `IMPORT_STALLED_MINUTES` | 5 | Minutes without progress after which a started import shows as stalled |
| `IMPORT_QUEUE` | `false` | Run imports on a background worker, see [Deployment](deployment.md#background-imports) |
| `IMPORT_JOB_SECONDS` | 25 | Seconds a background import works before it queues itself again |

## Rate limits

Requests per minute. A request over the limit gets a `429` answer with a `Retry-After` header.

| Setting | Default | Applies to |
| --- | --- | --- |
| `RATE_LIMIT_API` | 60 | All API requests, per IP address (also failed authentication) |
| `RATE_LIMIT_API_IMPORT` | 6 | `POST /api/v1/dataobjects/import`, per user |
| `RATE_LIMIT_IMPORT_UPLOAD` | 10 | Uploading a CSV file, per user |
| `RATE_LIMIT_BULK` | 20 | Bulk claim and bulk delete, per user |
| `CLAIM_EXPIRY_HOURS` | 0 | Claims older than this are released (0 = never). Switching it on also releases existing old claims. |
| `PERSON_THEMES_PATH` | – | Extra directory with person generator themes (`*.json`), see [Development](development.md#person-themes) |
| `CLAIM_RELEASE_REQUEST_COOLDOWN_HOURS` | 24 | Hours before a second *Ask to unclaim* email can be sent for the same claim (0 = no wait) |

Fixed limits: 5 *Ask to unclaim* emails a minute per user, 120 search suggestions a minute, and 5 failed sign-ins per
account and address. Behind a reverse proxy the real client address is used.

## Audit log

`AUDIT_LOG_CHANNEL`, `AUDIT_LOG_VALUES` and `AUDIT_LOG_DAYS`: see [Administration](administration.md#sending-the-audit-log-to-graylog-datadog-and-the-like).

## Single sign-on

All `OIDC_*` settings are listed in [Signing in](authentication.md#single-sign-on-openid-connect).

## Container only

| Setting | Default | Meaning |
| --- | --- | --- |
| `RUN_MIGRATIONS` | `true` | Apply database migrations at start. Set `false` on a second container that shares the database. |
| `RUN_SEEDERS` | `false` | Load the sample accounts and data at start. Never in production: the passwords are public. |
| `RUN_QUEUE_WORKER` | `false` | Run a background worker inside the container, see [Deployment](deployment.md#background-imports). |
