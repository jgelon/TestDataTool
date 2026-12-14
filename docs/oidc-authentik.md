# Single sign-on with OpenID Connect (authentik)

TestDataTool can let an identity provider handle the sign-in. This guide uses
[authentik](https://goauthentik.io), but any OpenID Connect provider that reports
group names works the same way.

The sign-in itself is done by Laravel Socialite with the
[`socialiteproviders/openidconnect`](https://packagist.org/packages/socialiteproviders/openidconnect)
driver: it reads the provider's discovery document, uses PKCE and a nonce, and validates
the ID token (signature, issuer, audience, expiry). TestDataTool adds the group to role
translation and the account handling on top.

With single sign-on **accounts and group membership live in the identity provider**,
and **the permissions of a role stay managed in TestDataTool**
(Administration → Roles).

## How a group becomes a role

A user is a member of one or more groups in your directory (for example Active
Directory). On every sign-in TestDataTool reads the groups from the token and turns
them into roles:

| Group in the directory                    | Role in TestDataTool | Why                                          |
| ----------------------------------------- | -------------------- | -------------------------------------------- |
| `TDT_Admin`                               | `Admin`              | prefix `TDT_` removed, rest is the role name |
| `tdt_admin`                               | `Admin`              | case is ignored                              |
| `TDT_Super-Admin` / `TDT_SuperAdmin`      | `Super-Admin`        | punctuation is ignored                       |
| `TDT_Read_Only` / `TDT_Read-Only`         | `ReadOnly`           | punctuation is ignored                       |
| `CN=TDT_Admin,OU=Groups,DC=corp,DC=local` | `Admin`              | a distinguished name is reduced to its `CN`  |
| `Domain Users`                            | _(ignored)_          | does not start with the prefix               |
| `TDT_Auditor` (no such role)              | _(ignored)_          | roles are never created from groups          |

Things to know:

- A user in several `TDT_` groups gets several roles; their permissions add up.
- Roles are **synchronised on every sign-in**: they are replaced by what the groups say.
  A change in the directory applies at the next sign-in (an open session keeps its
  roles until then). Roles assigned by hand in TestDataTool are overwritten.
- A role must exist in TestDataTool before a group can map to it. Create it under
  Administration → Roles and tick its permissions there.
- A user without any matching group is refused (`OIDC_REQUIRE_ROLE=true`). Use
  `OIDC_DEFAULT_ROLE` to give such users a role instead, for example `ReadOnly`.
- Whoever controls the `TDT_Super-Admin` group controls full access to the application.
- The prefix is configurable (`OIDC_GROUP_PREFIX`). An empty prefix matches the whole
  group name against the role names.

## 1. Prepare the groups in authentik

If your users come from Active Directory through an LDAP source in authentik, the
AD groups are synchronised as authentik groups with the same names; make sure the
LDAP source covers the `TDT_*` groups and the membership attribute (`member`).
Without AD, create the groups in authentik directly.

1. **Directory → Groups**: confirm or create `TDT_Admin`, `TDT_User`, `TDT_ReadOnly`
   and, if you need it, `TDT_Super-Admin`.
2. Put your own account in `TDT_Super-Admin` (or `TDT_Admin`) **before** you switch
   TestDataTool over, otherwise nobody can administer it afterwards.

## 2. Create the provider and application

1. **Applications → Providers → Create → OAuth2/OpenID Provider**
   - Name: `TestDataTool`
   - Authorization flow: _default-provider-authorization-explicit-consent_ (or implicit)
   - Client type: **Confidential**
   - Redirect URIs/Origins (strict): `https://tdt.example.com/auth/oidc/callback`
   - Scopes: keep _openid_, _email_ and _profile_. In authentik the `profile` scope also
     carries the **`groups`** claim.
   - Keep the default subject mode (hashed user ID). The subject is how TestDataTool
     recognises a returning user, so it has to stay stable.
   - Copy the **Client ID** and **Client Secret**.
2. **Applications → Applications → Create**: name `TestDataTool`, slug `tdt`,
   provider `TestDataTool`.
3. Optional but recommended: on the application, bind the `TDT_*` groups under
   **Policy / Group / User bindings** so only those users can open it at all.
4. The issuer is shown on the provider page. For slug `tdt` it is
   `https://authentik.example.com/application/o/tdt/`.
5. Use the provider's **Preview** tab to check that the token contains a `groups`
   claim with the group names.

## 3. Configure TestDataTool

Add this to the `.env` (or the environment of the container). The connection settings end
up in the `openidconnect` entry of `config/services.php`, the rest in `config/oidc.php`:

```dotenv
AUTH_USER_SOURCE=oidc

OIDC_ISSUER=https://authentik.example.com/application/o/tdt/
OIDC_CLIENT_ID=<client id from authentik>
OIDC_CLIENT_SECRET=<client secret from authentik>
OIDC_LABEL=authentik

# Optional, shown with their defaults
# OIDC_REDIRECT_URI=                 # default: <APP_URL>/auth/oidc/callback
# OIDC_SCOPES="openid profile email"
# OIDC_GROUPS_CLAIM=groups
# OIDC_GROUP_PREFIX=TDT_
# OIDC_DEFAULT_ROLE=
# OIDC_REQUIRE_ROLE=true
# OIDC_AUTO_CREATE_USERS=true
# OIDC_LINK_BY_EMAIL=false
# OIDC_LOCAL_LOGIN=false
```

The issuer has to be an `https://` address. The driver also supports presets for
Keycloak, Entra ID, Auth0, Okta and Google and more settings than listed here; add them to
the `openidconnect` entry in `config/services.php` as described in the package's README.

Make sure `APP_URL` is the public `https://` address, so the callback URL matches the
one registered in authentik, then run `php artisan config:clear` if the configuration
was cached. The provider's discovery document and keys are cached by the driver
(`php artisan cache:clear` refreshes them).

The login page now shows a **Sign in with authentik** button. With
`AUTH_USER_SOURCE=oidc`:

- Registration, password reset and creating or editing users are switched off; users are
  managed in the identity provider. The Users pages stay, so administrators can look at
  an account (roles, effective permissions, last login) and delete accounts of people who
  have left. Deleting here does not remove the person from the provider: if they still
  belong to a `TDT_` group they get a new account at their next sign-in. The Roles pages
  remain.
- The password form is hidden unless `OIDC_LOCAL_LOGIN=true`.

### Moving from local accounts

- Accounts are matched on the provider's stable subject. A first sign-in whose email
  address belongs to an existing local account is **refused** by default. Set
  `OIDC_LINK_BY_EMAIL=true` for the migration to link them instead, then switch it
  off again. Only do this when the provider verifies email addresses: anyone who can
  set an arbitrary email address in the provider could otherwise take over that
  account. Note that authentik does not mark email addresses as verified by default.
- While you test, set `OIDC_LOCAL_LOGIN=true` so the local administrator can still sign
  in if something is wrong with the provider. Switch it off afterwards.
- Set `OIDC_AUTO_CREATE_USERS=false` if only accounts that already exist (and are
  linked) may sign in.

## Running in Docker behind a reverse proxy (Traefik)

TestDataTool calls the issuer from the server side (discovery document, keys, token
exchange), and the browser is redirected to the same address. So `OIDC_ISSUER` must be
the **public** address of authentik, for example `https://auth.example.nl/application/o/testdatatool/`.
Do not use a container name such as `http://authentik:9000/...`: authentik reports its
public URL as `iss` in the discovery document and the ID token, the issuer check then
fails, and your browser cannot resolve a container name anyway.

The catch is that inside the TestDataTool container the name `auth.example.nl` usually
resolves through the host's DNS to your public IP. Many routers do not loop that traffic
back to the NAS, so the request never reaches Traefik (_"The identity provider could not
be reached"_). Make the name resolve to Traefik from inside the container, in order of
preference:

1. **Network alias on Traefik.** Put TestDataTool and Traefik on one shared network and give
   Traefik the hostname as an alias there. TestDataTool then reaches Traefik directly over
   HTTPS, with your real certificate and no change to `.env`. This assumes Traefik
   listens on 443 inside its container (the usual `websecure` entrypoint).

   ```yaml
   services:
     traefik:
       networks:
         proxy:
           aliases:
             - auth.example.nl
     tdt:
       networks:
         - proxy
   networks:
     proxy:
   ```

2. **`extra_hosts` on the TestDataTool service**, when Traefik publishes port 443 on the host:

   ```yaml
   tdt:
     extra_hosts:
       - "auth.example.nl:host-gateway"
   ```

3. **Fix it on the network:** add a local DNS record for `auth.example.nl` that points to
   the LAN address of the host (Pi-hole, router, ...), or enable NAT loopback on the router.

Test from inside the container, which shows which case you have:

```sh
docker exec <tdt-container> curl -sv https://auth.example.nl/application/o/<slug>/.well-known/openid-configuration
```

- A timeout or the wrong IP address: a DNS or routing problem, use option 1, 2 or 3.
- A certificate error: Traefik serves its default certificate (check that the authentik
  router matches the hostname), or the certificate comes from an internal CA that the
  container does not trust.
- A JSON document: the connection is fine and the problem is elsewhere.

Behind a proxy also set the public address of TestDataTool itself, otherwise the
redirect URI can end up as `http://`:

```dotenv
APP_URL=https://tdt.example.nl
OIDC_REDIRECT_URI=https://tdt.example.nl/auth/oidc/callback
```

## Troubleshooting

| Symptom                                       | Check                                                                                          |
| --------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| authentik: _redirect URI mismatch_            | The registered URI must equal `<APP_URL>/auth/oidc/callback` exactly (scheme, host, no slash). |
| "Your account has no access to this application" | The user has no `TDT_` group that matches an existing role. Check the token Preview.        |
| "The identity provider could not be reached"  | `OIDC_ISSUER` (with trailing slash) must be reachable from the TestDataTool server; in Docker see _Running in Docker behind a reverse proxy_. |
| "The identity provider did not accept the sign-in" | Wrong client secret or redirect URI, an expired login attempt, or a clock that is off. The cause is in `storage/logs`. |
| "Another account already uses your email"     | A local account has this email; see _Moving from local accounts_.                              |
| Groups arrive as ids, not names               | Other providers (for example Entra ID) report group object ids by default; configure the provider to send names. |

## What is not included

- Single logout: signing out of TestDataTool does not sign the user out of the provider.
- Provisioning or removing accounts ahead of sign-in (SCIM); an account is created at the
  first sign-in, and a user removed from the directory simply can no longer sign in.
