# TestDataTool

TestDataTool is a web application for **managing test data**. You describe the kinds of data your
tests need (a *data type*, such as "Customer" with a name, an IBAN and a status), fill it with
objects (by hand, from a CSV file or through the API), and testers find, *claim* and use that data
without stepping on each other.

- **Data types and objects** with typed properties, required and unique values, dropdowns, and masked values.
- **Search** with filters. Values stay masked until a tester claims an object.
- **Claims** so two testers never use the same record, with *My data*, unclaim requests by email and an overview for administrators.
- **Mass import** from CSV or through the API, with a progress bar, a list of skipped rows and an overview for administrators.
- **Generators** for fictional values such as IBANs and persons.
- **Users, roles and permissions**, local accounts or single sign-on (OpenID Connect, for instance authentik), and an **audit log**.
- **REST API** with personal access tokens and Swagger documentation.
- English and Dutch.

## Quick start

With Docker (see [Installation](docs/installation.md) for the details):

```bash
docker run -d --name testdatatool -p 8080:80 \
  -e APP_KEY="$(docker run --rm ghcr.io/jgelon/testdatatool:latest php artisan key:generate --show)" \
  -e RUN_SEEDERS=true \
  ghcr.io/jgelon/testdatatool:latest
```

Open <http://localhost:8080> and sign in with `admin@testdata.local` / `Admin123!`.
`RUN_SEEDERS=true` loads sample accounts and data: use it to try the application out, not in production.

## Documentation

| Document | For | Contents |
| --- | --- | --- |
| [Installation](docs/installation.md) | whoever sets it up | Docker or local, first administrator, first steps |
| [User guide](docs/user-guide.md) | testers | Data types, objects, searching, claiming, generators |
| [Importing data](docs/importing.md) | testers | CSV import, skipped rows, importing through the API |
| [Administration](docs/administration.md) | administrators | Users, roles and permissions, claims, imports, audit log |
| [Signing in](docs/authentication.md) | whoever sets it up | Local accounts or single sign-on |
| [Single sign-on with authentik](docs/oidc-authentik.md) | whoever sets it up | Step-by-step setup and troubleshooting |
| [API](docs/api.md) | developers, automation | Tokens, endpoints, examples, limits, TypeScript and C# client packages |
| [Configuration](docs/configuration.md) | whoever sets it up | All settings in one place |
| [Deployment](docs/deployment.md) | whoever runs it | Production container, background worker, mail, backups |
| [Development](docs/development.md) | contributors | Local development, tests, translations, new generators |
