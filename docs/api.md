# API

Everything testers do in the web interface for data types, objects and searching is also available as a REST API under
`/api/v1`, for instance to prepare test data from a pipeline.

**Interactive documentation** (Swagger UI) is at `/admin/api-docs`, linked from the **Administration** menu for every signed-in
person. Create a token, enter it under **Authorize**, and try the requests from the page.

## Tokens

Create a personal access token under **your name → API tokens** (you are asked for your password) or on the command line:

```bash
php artisan api:token you@example.com --scope=write --days=90 --name="CI pipeline"
php artisan api:token you@example.com --revoke      # revoke all tokens of the user
```

- A token is shown once. Send it as `Authorization: Bearer <token>`; tokens in the URL are not accepted.
- A **read** token can only make `GET` requests; a **write** token can do everything the owner may do.
- A token has the permissions of its owner, the same as in the web interface. Up to 25 active tokens per user.
- Tokens expire (7 to 365 days) and can be revoked on the same page.
- Changing or resetting a password, by you or by an administrator, leaves your tokens working.

## Endpoints

| Method and path | Needs | What it does |
| --- | --- | --- |
| `GET /api/v1/datatypes`, `GET /api/v1/datatypes/{id}` | `datatype.read` | List and show data types with their properties |
| `POST /api/v1/datatypes` | `datatype.create` | Create a data type |
| `PUT /api/v1/datatypes/{id}` | `datatype.update` | Change a data type |
| `DELETE /api/v1/datatypes/{id}` | `datatype.delete` | Delete a data type and its objects (`409` while one of them is claimed) |
| `GET /api/v1/dataobjects` | `dataobject.read` | List objects (names only), `?data_type=`, `?per_page=` (max 100) |
| `GET /api/v1/dataobjects/{id}` | `dataobject.read` | Show an object with its values |
| `POST /api/v1/dataobjects` | `dataobject.create` | Create an object |
| `PUT /api/v1/dataobjects/{id}` | `dataobject.update` | Change an object |
| `POST /api/v1/dataobjects/import` | `dataobject.create` | Create many objects, see [Importing data](importing.md#through-the-api) |
| `POST /api/v1/claims/next` | `dataobject.search` and `dataobject.claim` | Claim the first free object that matches a search |
| `POST /api/v1/dataobjects/{id}/claim` | `dataobject.claim` | Claim one object (`409` if claimed) |
| `DELETE /api/v1/dataobjects/{id}/claim` | your claim, or `admin.claim.delete` | Release a claim |
| `GET /api/v1/search` | `dataobject.search` | Search the objects of one data type (masked, like the web) |

Creating an object:

```bash
curl -X POST https://tdt.example.com/api/v1/dataobjects \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"data_type_id": 1, "display_name": "Avery", "data": {"full_name": "Avery Jansen", "active": true}}'
```

Searching: `data_type` is required; a value and filters are optional (without them every unclaimed object is returned, paginated). Claimed objects are left out unless you pass `include_claimed=1`.

```bash
curl -G https://tdt.example.com/api/v1/search -H "Authorization: Bearer $TOKEN" \
  --data-urlencode "data_type=1" --data-urlencode "q=Avery" \
  --data-urlencode "filters[country][]=Netherlands" \
  --data-urlencode "ranges[birthday][from]=1990-01-01" --data-urlencode "ranges[birthday][to]=1999-12-31"
```

Claiming for an automated test. `claims/next` takes the same `data_type`, `q`, `filters` and `ranges` as a search, plus
optional `test_ids` and `reason`. The `201` response holds the object with its values; `404` means no free object matches.
A filter on an unknown or unfilterable property is refused (`422`). Release the object when the test is done.

```bash
curl -X POST https://tdt.example.com/api/v1/claims/next \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"data_type": 1, "filters": {"country": ["Netherlands"]}, "test_ids": "TC-12"}'

curl -X DELETE https://tdt.example.com/api/v1/dataobjects/42/claim -H "Authorization: Bearer $TOKEN"
```

Errors are JSON: `401` (no valid token), `403` (no permission, or a read token for a write), `404`, `422` (validation, with the
messages per field) and `429` (too many requests).

## Limits

Requests over a limit get a `429` with a `Retry-After` header. Defaults, per minute (see [Configuration](configuration.md#rate-limits)):

- 60 requests per IP address for the whole API,
- 6 requests per user for `POST /api/v1/dataobjects/import`, with at most 1000 objects each.

## Client packages

To use the API from other test tools you do not have to write the HTTP calls yourself. Three ready-made clients take the
address and an API key and give you a fluent interface for claiming, searching, creating and importing test data:

| Package | Language | Readme |
| --- | --- | --- |
| `@jgelon/testdatatool-client` | TypeScript / JavaScript (Node 18+) | [clients/typescript](../clients/typescript/README.md) |
| `TestDataTool.Client` | C# (.NET 8+) | [clients/dotnet](../clients/dotnet/README.md) |
| `jgelon/testdatatool-client` | PHP 8.2+ and Laravel | [clients/php](../clients/php/README.md) |

Both are attached as files (`.tgz`, `.nupkg` and `.zip`) to every [release](https://github.com/jgelon/TestDataTool/releases); the
readmes explain how to install them. A short look:

```ts
const tdt = new TestDataTool({ url: 'https://tdt.example.com', apiKey: process.env.TDT_API_KEY! });
await tdt.claim('person').where('country', 'Netherlands').testIds('TC-12').use(async (person) => {
  await login(person.get<string>('email'));
}); // released afterwards, also when the test fails
```

```csharp
var tdt = new TestDataToolClient("https://tdt.example.com", apiKey);
await using var person = await tdt.Claim("person").Where("country", "Netherlands").TestIds("TC-12").NextAsync();
```

```php
$tdt = new TestDataTool('https://tdt.example.com', $apiKey);
$tdt->claim('person')->where('country', 'Netherlands')->testIds('TC-12')->use(fn ($person) => login($person->get('email')));
```
