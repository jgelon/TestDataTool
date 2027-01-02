# TestDataTool.Client (C#)

A fluent client for the [TestDataTool](https://github.com/jgelon/TestDataTool) API. You give it the address and an API key, TestDataTool does the rest: claim test data for a test, search, create and import objects.

Targets .NET 8 or newer. No dependencies.

## Install

The package is published as a file on every [release](https://github.com/jgelon/TestDataTool/releases): download `TestDataTool.Client.<version>.nupkg` and put it in a folder that is a NuGet source.

```sh
mkdir -p ./packages && mv TestDataTool.Client.*.nupkg ./packages/
dotnet nuget add source "$(pwd)/packages" --name testdatatool
dotnet add package TestDataTool.Client
```

## Use

Create an API key in TestDataTool (API tokens page; a read key can only search and read).

```csharp
using TestDataTool.Client;

var tdt = new TestDataToolClient("https://tdt.example.com", Environment.GetEnvironmentVariable("TDT_API_KEY")!);

// Claim a free object for the length of your test; disposing gives it back.
await using var person = await tdt.Claim("person")
    .Where("country", "Netherlands")
    .TestIds("TC-12")
    .Reason("checkout flow")
    .NextAsync();

var email = person.Get<string>("email");
var age = person.Get<int>("age");

// Or let the client release for you:
await tdt.Claim("person").Where("country", "Netherlands").UseAsync(async claimed =>
{
    await LoginAsync(claimed.Get<string>("email")!, claimed.Get<string>("password")!);
});

// No free object? TryNextAsync returns null, NextAsync throws NoFreeObjectException.
var maybe = await tdt.Claim("person").Where("country", "Belgium").TryNextAsync();
```

### Search

```csharp
var page = await tdt.Search("person")
    .Text("Avery")
    .Where("country", "Netherlands", "Belgium")      // any of these
    .Between("birthday", new DateOnly(1990, 1, 1), null)
    .IncludeClaimed()
    .GetAsync();

Console.WriteLine($"{page.Meta.Total} matches");

var everything = await tdt.Search("person").Where("country", "NL").AllAsync();
var first = await tdt.Search("person").FirstOrDefaultAsync();
var count = await tdt.Search("person").CountAsync();
```

### Create, read, import

```csharp
var created = await tdt.Objects.CreateAsync("person", new NewObject("Avery Test", new Dictionary<string, object?>
{
    ["email"] = "avery@example.test",
}));

var again = await tdt.Objects.GetAsync(created.Id);
var summary = await tdt.Objects.ImportAsync("person", rows);   // up to 1000 at a time
var types = await tdt.DataTypes.ListAsync();
```

A data type is given by name (`"person"`) or by numeric id. Names are resolved once and remembered.

### Errors

Every API error is a `TestDataToolException` with `StatusCode`, `Errors` (per field, for 422) and helpers `IsUnauthorized`, `IsForbidden`, `IsNotFound`, `IsConflict`, `IsValidation`, `IsRateLimited` (with `RetryAfter`).

### Options

```csharp
var tdt = new TestDataToolClient(new TestDataToolOptions
{
    Url = "https://tdt.example.com",
    ApiKey = key,
    Timeout = TimeSpan.FromSeconds(10),
    HttpClient = httpClientFromFactory, // optional
});
```

## Development

```sh
cd clients/dotnet
dotnet test
dotnet pack src/TestDataTool.Client -c Release -p:Version=1.2.3
```
