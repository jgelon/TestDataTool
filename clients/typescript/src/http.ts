import { TestDataToolError } from './errors.js';

export type FetchLike = (input: string, init?: RequestInit) => Promise<Response>;

export interface TestDataToolOptions {
  /** The address of TestDataTool, for instance `https://tdt.example.com`. */
  url: string;
  /** A personal access token (API keys page in TestDataTool). It is only sent in the Authorization header. */
  apiKey: string;
  /** Use another `fetch`, for instance to add a proxy or for tests. Defaults to the global `fetch` (Node 18+). */
  fetch?: FetchLike;
  /** Milliseconds before a request is given up. Default 30000. */
  timeoutMs?: number;
}

/** Query parameters; a list repeats the key, which is how Laravel reads `filters[country][]=a&filters[country][]=b`. */
export type Query = Record<string, string | number | boolean | undefined | null | string[]>;

/** The HTTP part: base URL, bearer token, JSON in and out, errors as TestDataToolError. */
export class HttpClient {
  private readonly baseUrl: string;
  private readonly apiKey: string;
  private readonly fetchImpl: FetchLike;
  private readonly timeoutMs: number;

  constructor(options: TestDataToolOptions) {
    if (!options?.url) throw new Error('TestDataTool: "url" is required.');
    if (!options.apiKey) throw new Error('TestDataTool: "apiKey" is required.');

    this.baseUrl = options.url.replace(/\/+$/, '') + '/api/v1';
    this.apiKey = options.apiKey;
    this.timeoutMs = options.timeoutMs ?? 30_000;

    const globalFetch = (globalThis as { fetch?: FetchLike }).fetch;
    const fetchImpl = options.fetch ?? globalFetch;
    if (!fetchImpl) throw new Error('TestDataTool: no fetch available. Use Node 18+ or pass options.fetch.');
    this.fetchImpl = fetchImpl;
  }

  get<T>(path: string, query?: Query): Promise<T> {
    return this.request<T>('GET', path, undefined, query);
  }

  post<T>(path: string, body?: unknown): Promise<T> {
    return this.request<T>('POST', path, body);
  }

  put<T>(path: string, body?: unknown): Promise<T> {
    return this.request<T>('PUT', path, body);
  }

  delete(path: string): Promise<void> {
    return this.request<void>('DELETE', path);
  }

  private async request<T>(method: string, path: string, body?: unknown, query?: Query): Promise<T> {
    const url = this.baseUrl + path + this.queryString(query);
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), this.timeoutMs);

    let response: Response;
    try {
      response = await this.fetchImpl(url, {
        method,
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${this.apiKey}`,
          ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: controller.signal,
      });
    } finally {
      clearTimeout(timer);
    }

    if (!response.ok) throw await this.toError(response);
    if (response.status === 204) return undefined as T;

    return (await response.json()) as T;
  }

  private queryString(query?: Query): string {
    if (!query) return '';
    const parts: string[] = [];
    for (const [key, value] of Object.entries(query)) {
      if (value === undefined || value === null) continue;
      for (const item of Array.isArray(value) ? value : [value]) {
        parts.push(`${encodeURIComponent(key)}=${encodeURIComponent(String(item))}`);
      }
    }
    return parts.length ? `?${parts.join('&')}` : '';
  }

  private async toError(response: Response): Promise<TestDataToolError> {
    let message = response.statusText || `HTTP ${response.status}`;
    let errors: Record<string, string[]> = {};

    try {
      const payload = (await response.json()) as { message?: string; errors?: Record<string, string[]> };
      if (payload.message) message = payload.message;
      if (payload.errors) errors = payload.errors;
    } catch {
      // not JSON: keep the status text
    }

    const error = new TestDataToolError(response.status, message, errors);
    const retryAfter = Number(response.headers.get('Retry-After'));
    if (response.status === 429 && Number.isFinite(retryAfter) && retryAfter > 0) error.retryAfterSeconds = retryAfter;

    return error;
  }
}
