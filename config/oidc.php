<?php

/*
|--------------------------------------------------------------------------
| OpenID Connect
|--------------------------------------------------------------------------
|
| Only used when AUTH_USER_SOURCE=oidc. Users then sign in through the identity
| provider, and their roles are taken from the groups it reports. The permissions
| of those roles stay managed in the application.
|
| The connection itself (issuer, client id and secret, redirect, scopes) is set in
| the "openidconnect" entry of config/services.php.
|
*/

return [

    /* Text of the sign-in button. */
    'label' => env('OIDC_LABEL', 'Single sign-on'),

    /* Claim that holds the groups of the user. */
    'groups_claim' => env('OIDC_GROUPS_CLAIM', 'groups'),

    /* Only groups starting with this prefix count; the rest of the name is the role (TDT_Admin -> Admin). */
    'group_prefix' => env('OIDC_GROUP_PREFIX', 'TDT_'),

    /* Role for users without a matching group. Leave empty for none. */
    'default_role' => env('OIDC_DEFAULT_ROLE'),

    /* Refuse sign-in for users who end up without any role. */
    'require_role' => env('OIDC_REQUIRE_ROLE', true),

    /* Create an account on first sign-in. When false, accounts must exist and be linked beforehand. */
    'auto_create_users' => env('OIDC_AUTO_CREATE_USERS', true),

    /* Link a first sign-in to an existing local account with the same email address. Only enable when the provider verifies email addresses. */
    'link_by_email' => env('OIDC_LINK_BY_EMAIL', false),

    /* Keep the password form next to single sign-on, for example as a fallback when the provider is down. */
    'local_login' => env('OIDC_LOCAL_LOGIN', false),

];
