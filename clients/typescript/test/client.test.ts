import assert from 'node:assert/strict';
import { test } from 'node:test';
import { NoFreeObjectError, TestDataTool, TestDataToolError } from '../src/index.js';

interface Call {
  method: string;
  url: string;
  headers: Record<string, string>;
  body: unknown;
}

/** A fake API: answers are looked up by "METHOD /path" (without the query string). */
function fake(answers: Record<string, { status?: number; body?: unknown; headers?: Record<string, string> } | Array<{ status?: number; body?: unknown }>>) {
  const calls: Call[] = [];
  const fetch = async (input: string, init?: RequestInit): Promise<Response> => {
    const url = new URL(input);
    const key = `${init?.method} ${url.pathname.replace('/api/v1', '')}`;
    calls.push({
      method: String(init?.method),
      url: input,
      headers: init?.headers as Record<string, string>,
      body: init?.body ? JSON.parse(String(init.body)) : undefined,
    });

    let answer = answers[key];
    if (Array.isArray(answer)) answer = answer.shift();
    if (!answer) throw new Error(`Unexpected request: ${key}`);

    const status = answer.status ?? 200;
    return new Response(status === 204 ? null : JSON.stringify(answer.body ?? {}), { status, headers: (answer as { headers?: Record<string, string> }).headers });
  };

  return { calls, tdt: new TestDataTool({ url: 'https://tdt.example.test/', apiKey: 'secret-key', fetch }) };
}

const personType = { data: [{ id: 7, name: 'person', display_name: 'Person', description: null, is_active: true, created_at: '', updated_at: '' }] };
const claimedObject = { data: { id: 42, data_type_id: 7, display_name: 'Avery Jansen', data: { email: 'avery@example.test' }, masked: false, created_at: '', updated_at: '' } };

test('needs a url and an api key', () => {
  assert.throws(() => new TestDataTool({ url: '', apiKey: 'x' }), /"url" is required/);
  assert.throws(() => new TestDataTool({ url: 'https://x.test', apiKey: '' }), /"apiKey" is required/);
});

test('sends the key as a bearer token, and looks a data type up by name once', async () => {
  const { tdt, calls } = fake({
    'GET /datatypes': { body: personType },
    'GET /search': [{ body: { data: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 } } }, { body: { data: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 } } }],
  });

  await tdt.search('person').get();
  await tdt.search('person').get();

  assert.equal(calls.filter((call) => call.url.includes('/datatypes')).length, 1);
  assert.equal(calls[0]?.headers.Authorization, 'Bearer secret-key');
  assert.ok(calls[0]?.url.startsWith('https://tdt.example.test/api/v1/datatypes'));
});

test('builds the search query from the fluent calls', async () => {
  const { tdt, calls } = fake({
    'GET /search': { body: { data: [{ id: 1, display_name: 'A••••', claimed: false, values: [] }], meta: { current_page: 2, last_page: 2, per_page: 15, total: 16 } } },
  });

  const page = await tdt
    .search(7)
    .text(' Avery ')
    .where('country', 'Netherlands', 'Belgium')
    .where('status', 'active')
    .between('birthday', '1990-01-01', new Date('1999-12-31T12:00:00Z'))
    .includeClaimed()
    .page(2)
    .get();

  const url = decodeURIComponent(calls[0]?.url ?? '');
  assert.match(url, /data_type=7/);
  assert.match(url, /q=Avery&/);
  assert.match(url, /filters\[country\]\[\]=Netherlands&filters\[country\]\[\]=Belgium/);
  assert.match(url, /filters\[status\]\[\]=active/);
  assert.match(url, /ranges\[birthday\]\[from\]=1990-01-01&ranges\[birthday\]\[to\]=1999-12-31/);
  assert.match(url, /include_claimed=1/);
  assert.match(url, /page=2/);
  assert.equal(page.meta.total, 16);
});

test('all() follows the pages', async () => {
  const meta = (current: number) => ({ current_page: current, last_page: 2, per_page: 1, total: 2 });
  const { tdt } = fake({
    'GET /search': [
      { body: { data: [{ id: 1, display_name: 'a', claimed: false, values: [] }], meta: meta(1) } },
      { body: { data: [{ id: 2, display_name: 'b', claimed: false, values: [] }], meta: meta(2) } },
    ],
  });

  assert.deepEqual((await tdt.search(7).all()).map((result) => result.id), [1, 2]);
});

test('claims the next object with the criteria, test ids and reason', async () => {
  const { tdt, calls } = fake({ 'POST /claims/next': { status: 201, body: claimedObject } });

  const claimed = await tdt.claim(7).text('Avery').where('country', 'NL').between('birthday', undefined, '2000-01-01').testIds('TC-12').reason('Checkout').next();

  assert.deepEqual(calls[0]?.body, {
    data_type: 7,
    q: 'Avery',
    filters: { country: ['NL'] },
    ranges: { birthday: { to: '2000-01-01' } },
    test_ids: 'TC-12',
    reason: 'Checkout',
  });
  assert.equal(claimed.id, 42);
  assert.equal(claimed.get<string>('email'), 'avery@example.test');
});

test('next() throws when nothing matches, tryNext() returns null', async () => {
  const { tdt } = fake({ 'POST /claims/next': [{ status: 404, body: { message: 'No free object matches.' } }, { status: 404, body: { message: 'No free object matches.' } }] });

  await assert.rejects(tdt.claim(7).next(), NoFreeObjectError);
  assert.equal(await tdt.claim(7).tryNext(), null);
});

test('use() releases the object, also when the code throws', async () => {
  const { tdt, calls } = fake({
    'POST /claims/next': [{ status: 201, body: claimedObject }, { status: 201, body: claimedObject }],
    'DELETE /dataobjects/42/claim': [{ status: 204 }, { status: 204 }],
  });

  const result = await tdt.claim(7).use(async (person) => person.get<string>('email'));
  assert.equal(result, 'avery@example.test');

  await assert.rejects(
    tdt.claim(7).use(() => {
      throw new Error('test failed');
    }),
    /test failed/,
  );

  assert.equal(calls.filter((call) => call.method === 'DELETE').length, 2);
});

test('release() is safe to call twice', async () => {
  const { tdt, calls } = fake({ 'POST /dataobjects/42/claim': { status: 201, body: claimedObject }, 'DELETE /dataobjects/42/claim': [{ status: 204 }] });

  const claimed = await tdt.objects.claim(42, { testIds: 'TC-1' });
  await claimed.release();
  await claimed.release();

  assert.deepEqual(calls[0]?.body, { test_ids: 'TC-1' });
  assert.equal(calls.filter((call) => call.method === 'DELETE').length, 1);
});

test('creates, updates and imports objects', async () => {
  const { tdt, calls } = fake({
    'GET /datatypes': { body: personType },
    'POST /dataobjects': { status: 201, body: claimedObject },
    'PUT /dataobjects/42': { body: claimedObject },
    'POST /dataobjects/import': { body: { data: { total: 2, created: 1, failed: 1, results: [{ index: 0, status: 'created' }, { index: 1, status: 'failed' }] } } },
  });

  await tdt.objects.create('person', { display_name: 'Avery', data: { email: 'a@example.test' } });
  await tdt.objects.update(42, { display_name: 'Avery 2' });
  const result = await tdt.objects.import('person', [{ display_name: 'A' }, { display_name: 'B' }]);

  assert.deepEqual(calls[1]?.body, { data_type_id: 7, display_name: 'Avery', data: { email: 'a@example.test' } });
  assert.equal(result.created, 1);
  assert.equal(result.results[1]?.status, 'failed');
});

test('turns API errors into TestDataToolError with the messages per field', async () => {
  const { tdt } = fake({
    'POST /dataobjects': { status: 422, body: { message: 'The data.email field is required.', errors: { 'data.email': ['The data.email field is required.'] } } },
    'GET /dataobjects/9': { status: 401, body: { message: 'Unauthenticated.' } },
    'GET /dataobjects/8': { status: 429, body: { message: 'Too Many Attempts.' }, headers: { 'Retry-After': '12' } },
  });

  await assert.rejects(tdt.objects.create(7, { display_name: 'x' }), (error: unknown) => {
    assert.ok(error instanceof TestDataToolError);
    assert.equal(error.isValidation, true);
    assert.deepEqual(error.errors['data.email'], ['The data.email field is required.']);
    return true;
  });
  await assert.rejects(tdt.objects.get(9), (error: unknown) => error instanceof TestDataToolError && error.isUnauthorized);
  await assert.rejects(tdt.objects.get(8), (error: unknown) => error instanceof TestDataToolError && error.isRateLimited && error.retryAfterSeconds === 12);
});

test('reports an unknown data type name', async () => {
  const { tdt } = fake({ 'GET /datatypes': [{ body: personType }, { body: personType }] });

  await assert.rejects(tdt.search('nope').get(), /no data type named "nope"/);
});
