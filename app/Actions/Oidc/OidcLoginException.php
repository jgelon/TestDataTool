<?php

namespace App\Actions\Oidc;

use RuntimeException;

/**
 * A failed single sign-on attempt whose message is safe to show to the user.
 */
class OidcLoginException extends RuntimeException {}
