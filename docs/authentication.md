# Signing in

`AUTH_USER_SOURCE` in the environment decides where accounts come from:

| Value | Behaviour |
| --- | --- |
| `local` (default) | Accounts live in the application: people register themselves or an administrator creates them, and sign in with a password. The Users pages can create and edit accounts. |
| `oidc` | People sign in through an OpenID Connect provider (authentik, Keycloak, Entra ID, ...). Registration, password reset and creating or editing users are switched off; the provider owns the accounts. The Users and Roles pages stay, to look at accounts and their rights and to remove old accounts. |

People who register themselves (local accounts) get no role. They can sign in, but cannot search, claim or read data
until an administrator gives them a role under **Administration → Users**. Set `AUTH_REGISTRATION=false` to switch
self-registration off altogether.

## Single sign-on (OpenID Connect)

Set `AUTH_USER_SOURCE=oidc` and register the application at your provider with the callback URL
`https://<your host>/auth/oidc/callback`. A step-by-step setup for authentik, including Docker networking and troubleshooting, is in
[Single sign-on with authentik](oidc-authentik.md).

| Variable | Default | Purpose |
| --- | --- | --- |
| `OIDC_ISSUER` | | Issuer URL of the provider (https). **Required.** |
| `OIDC_CLIENT_ID` | | Client id. **Required.** |
| `OIDC_CLIENT_SECRET` | | Client secret. **Required.** |
| `OIDC_REDIRECT_URI` | `/auth/oidc/callback` | Callback URL registered at the provider. |
| `OIDC_SCOPES` | `openid profile email` | Requested scopes (add `groups` if your provider needs it). |
| `OIDC_LABEL` | `Single sign-on` | Text of the sign-in button. |
| `OIDC_GROUPS_CLAIM` | `groups` | Claim that holds the user's groups. |
| `OIDC_GROUP_PREFIX` | `TDT_` | Only groups with this prefix count; the rest is the role name. |
| `OIDC_DEFAULT_ROLE` | | Role for users without a matching group. |
| `OIDC_REQUIRE_ROLE` | `true` | Refuse sign-in when the user ends up without a role. |
| `OIDC_AUTO_CREATE_USERS` | `true` | Create an account at the first sign-in. |
| `OIDC_LINK_BY_EMAIL` | `false` | Link a first sign-in to an existing local account with the same email. Only enable this when the provider verifies email addresses. |
| `OIDC_LOCAL_LOGIN` | `false` | Keep the password form as a fallback next to single sign-on. |

**Groups become roles.** At every sign-in the groups from the provider are translated to existing roles: the group
`TDT_Admin` gives the role `Admin` (prefix removed; case and punctuation are ignored, so `TDT_Super-Admin` gives
`Super-Admin`). Roles are synchronised at each sign-in and never created from groups; what a role may do is managed in the
application under **Administration → Roles**. Make sure the roles exist (see [Installation](installation.md#the-first-administrator)).
