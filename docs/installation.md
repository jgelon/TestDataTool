# Installation

There are two ways to run TestDataTool: as a container (recommended for anything shared) or from
the source code on your own machine (for trying it out or for development).

## With Docker

The image is published to GitHub Container Registry on every change to `main`:
`ghcr.io/jgelon/testdatatool:latest`. If the package is private, run `docker login ghcr.io` first.

1. **Generate an application key** once and keep it stable (store it as a secret):

   ```bash
   docker run --rm ghcr.io/jgelon/testdatatool:latest php artisan key:generate --show
   ```

2. **Write an environment file**, for instance `.env.production`. At least:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:...        # from step 1
   APP_URL=https://tdt.example.com
   ```

   The default database is a SQLite file inside the container, which disappears with the container.
   For anything that matters, use MySQL (add `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) or mount a volume. See [Deployment](deployment.md).

3. **Start it**:

   ```bash
   docker run -d --name testdatatool --restart unless-stopped -p 8080:80 \
     --env-file .env.production ghcr.io/jgelon/testdatatool:latest
   ```

   The container applies the database migrations every time it starts. The application is now at
   <http://localhost:8080>.

4. **Create the roles and your first administrator** (next section).

## From the source code

You need PHP 8.3 or later, Composer, Node.js 22 and npm.

```bash
touch database/database.sqlite     # PowerShell: New-Item -ItemType File database\database.sqlite
composer run setup                 # installs dependencies, creates .env and the key, migrates, builds assets
composer run dev                   # starts the server, the queue listener and Vite
```

Open <http://localhost:8000>. The example environment uses SQLite and `APP_ENV=local`: use it on a
trusted development machine only.

## The first administrator

A fresh installation has no roles and no users. Do this once:

1. **Create the roles and their permissions** (safe to repeat):

   ```bash
   php artisan db:seed --class=RolesSeeder
   # in a container:  docker exec testdatatool php artisan db:seed --class=RolesSeeder --force
   ```

   This creates the roles *Super-Admin*, *Admin*, *User* and *ReadOnly* (see
   [Administration](administration.md#roles-and-permissions)).

2. **Register an account** on the sign-in page (**Register**), then make it Super-Admin:

   ```bash
   php artisan tinker --execute="App\Models\User::where('email', 'you@example.com')->firstOrFail()->assignRole('Super-Admin');"
   # in a container:  docker exec testdatatool php artisan tinker --execute="..."
   ```

   With single sign-on there is nothing to register: members of the provider group `TDT_Super-Admin`
   become Super-Admin when they sign in. See [Signing in](authentication.md).

From then on, everything else is done in the application, under **Administration**.

### Trying it out with sample data

```bash
php artisan db:seed                        # in a container: set RUN_SEEDERS=true instead
```

This creates the roles, two accounts (`admin@testdata.local` / `Admin123!` as Super-Admin and
`user@testdata.local` / `User123!` as User), and a sample data type with objects. **The passwords are
public**: never seed a production system, or change them straight away.

## First steps

1. Sign in as the administrator and open **Administration → Data Types** to create your first data type
   ([User guide](user-guide.md#data-types)).
2. Add objects by hand or [import them](importing.md).
3. Give your testers the *User* role (or a role of your own) under **Administration → Users**, so they
   can search and claim. Registered people without a role can sign in but cannot do much.
4. Set up outgoing mail if you want the *Ask to unclaim* emails to be sent ([Configuration](configuration.md#mail)).
