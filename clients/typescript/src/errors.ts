/** The API answered with an error. `status` is the HTTP status; `errors` holds validation messages per field (422). */
export class TestDataToolError extends Error {
  readonly status: number;
  readonly errors: Record<string, string[]>;

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message);
    this.name = 'TestDataToolError';
    this.status = status;
    this.errors = errors;
  }

  /** 401: the API key is missing, wrong, expired or revoked. */
  get isUnauthorized(): boolean {
    return this.status === 401;
  }

  /** 403: the key is valid but may not do this (no permission, or a read-only key for a write). */
  get isForbidden(): boolean {
    return this.status === 403;
  }

  /** 404: not found, or no free object matches. */
  get isNotFound(): boolean {
    return this.status === 404;
  }

  /** 409: already claimed. */
  get isConflict(): boolean {
    return this.status === 409;
  }

  /** 422: the input was refused, see `errors`. */
  get isValidation(): boolean {
    return this.status === 422;
  }

  /** 429: too many requests; `retryAfterSeconds` says when to try again. */
  get isRateLimited(): boolean {
    return this.status === 429;
  }

  retryAfterSeconds?: number;
}

/** `claim(...).next()` found no free object that matches. */
export class NoFreeObjectError extends TestDataToolError {
  constructor(message = 'No free object matches.') {
    super(404, message);
    this.name = 'NoFreeObjectError';
  }
}
