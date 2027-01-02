# TestDataTool client for TypeScript / JavaScript

A small, dependency-free client for the [TestDataTool](https://github.com/jgelon/TestDataTool) API. Give it the address and an API key,
then search, claim and create test data with a fluent API. Works in Node 18+ (it uses the built-in `fetch`), with ESM and CommonJS.

## Install

The package is attached to every [release](https://github.com/jgelon/TestDataTool/releases) as `jgelon-testdatatool-client-<version>.tgz`:

```bash
npm install ./jgelon-testdatatool-client-1.2.3.tgz
# or straight from the release
npm install https://github.com/jgelon/TestDataTool/releases/download/v1.2.3/jgelon-testdatatool-client-1.2.3.tgz
```

## Use

```ts
import { TestDataTool } from '@jgelon/testdatatool-client';

const tdt = new TestDataTool({ url: 'https://tdt.example.com', apiKey: process.env.TDT_API_KEY! });

// Claim a free person from the Netherlands for this test, use it, give it back.
await tdt.claim('person').where('country', 'Netherlands').testIds('TC-12').use(async (person) => {
  await login(person.get<string>('email'));
});

// Or hold on to it yourself.
const person = await tdt.claim('person').text('Avery').next();   // throws NoFreeObjectError when nothing matches
console.log(person.values);                                      // the real values, because you claimed it
await person.release();

// Search (names and masked values are masked, like in the web interface).
const page = await tdt.search('person')
  .text('Avery')
  .where('country', 'Netherlands', 'Belgium')                    // any of these
  .between('birthday', '1990-01-01', '1999-12-31')
  .includeClaimed()
  .page(2)
  .get();
console.log(page.meta.total, page.data);

// Create objects.
await tdt.objects.create('person', { display_name: 'Avery', data: { email: 'avery@example.test' } });
const result = await tdt.objects.import('person', [{ display_name: 'A', data: {} }, { display_name: 'B', data: {} }]);
console.log(result.created, result.failed);
```

A data type can be given by its name (`'person'`) or its id. The name is looked up once, which needs the `datatype.read` permission;
with an id nothing is looked up.

## The API key

Create a token under **your name → API tokens** in TestDataTool. It has the permissions of your account; a *read* token can search but not
claim or create. The key is only sent in the `Authorization` header.

## Errors

Every failure is a `TestDataToolError` with `status`, `message` and (for validation) `errors` per field, plus `isUnauthorized`, `isForbidden`,
`isNotFound`, `isConflict`, `isValidation` and `isRateLimited` (with `retryAfterSeconds`).

## Development

```bash
npm install
npm test        # compiles and runs the tests with a fake API
npm run build   # dist/esm and dist/cjs
```
