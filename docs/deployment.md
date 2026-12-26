# Deployment

How to run TestDataTool for other people. The first start is described in [Installation](installation.md); all settings are in
[Configuration](configuration.md).

## The container

The image `ghcr.io/jgelon/testdatatool:latest` listens on port 80. Every push to `main` that adds changes publishes it, tagged `latest` and
with its version (`ghcr.io/jgelon/testdatatool:<version>`, for example `0.2.0`). Use a version to pin it. The version is worked out
from the git history and also becomes a `v<version>` tag and a GitHub release; a merged `feature/*` branch raises the minor number,
`breaking/*` the major number and anything else the patch number. Put `+semver: major`, `+semver: minor`, `+semver: patch` or
`+semver: none` in the pull request title to choose differently.

```bash
docker run -d --name testdatatool --restart unless-stopped -p 8080:80 \
  --env-file .env.production ghcr.io/jgelon/testdatatool:latest
```

- Put it behind a reverse proxy that terminates HTTPS (Traefik, nginx, ...). Forwarded headers are only
  believed from addresses in `TRUSTED_PROXIES`, so that the real client address is used for rate limits and the audit log.
  The default trusts private network addresses. Set it to the address of your proxy if other people share that network,
  and always when the proxy has a public address.
- Set at least `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL` and the database settings. Keep the environment file and the key secret.
- On every start the container applies the database migrations. Updating is therefore: pull the new image, replace the container.

### Data that must survive

- **The database.** Use MySQL, or with SQLite mount a volume for the database file and point `DB_DATABASE` at it. The SQLite file
  inside the container disappears with the container.
- **`storage/`** holds uploaded CSV files while an import runs, the file with skipped rows, and log files. Mount a volume if imports
  must survive a restart of the container.

Back up the database. The application keeps no other state.

### Building the image yourself

```bash
docker build -t testdatatool:local .
```

If your network inspects TLS, pass the company root certificate as a build secret (it is used while building and is not part of the image):
`docker build --secret id=zscaler-ca,src=/path/to/company-root-ca.crt -t testdatatool:local .`

## Background imports

By default the browser of the person who imports drives the import, which needs nothing extra. To let imports run without a browser,
set `IMPORT_QUEUE=true` (with `QUEUE_CONNECTION=database`, the default) and run a worker, in one of two ways:

- **Inside the same container:** set `RUN_QUEUE_WORKER=true`. A worker then runs next to the web server and is restarted when it stops
  (it restarts itself every hour so a new version is picked up). This is the simplest setup.
- **As a container of its own**, from the same image, with the same environment, database and `storage/`:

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

  Both containers must share `storage/` (the uploaded files are there) and the database.

From source, run `php artisan queue:work` next to the web server.

Nothing breaks without a worker: when a background import makes no progress for 30 seconds, the import page offers to carry on in the browser,
and administrators can resume stalled imports under **Administration → Imports**.

## Sending the audit log to a log platform

See [Administration](administration.md#sending-the-audit-log-to-graylog-datadog-and-the-like). In a container, `AUDIT_LOG_CHANNEL=audit_stdout` puts the lines in the container output.

## Health check

`/up` answers `200` when the application is running; use it for container or load balancer checks.
