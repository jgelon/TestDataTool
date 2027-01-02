using System.Globalization;
using System.Text.Json;

namespace TestDataTool.Client;

/// <summary>
/// The entry point. Give it the address and an API key, then chain:
/// <code>
/// var tdt = new TestDataToolClient("https://tdt.example.com", apiKey);
/// await using var person = await tdt.Claim("person").Where("country", "Netherlands").TestIds("TC-12").NextAsync();
/// </code>
/// </summary>
public sealed class TestDataToolClient
{
    internal ApiClient Api { get; }

    public TestDataToolClient(string url, string apiKey)
        : this(new TestDataToolOptions { Url = url, ApiKey = apiKey })
    {
    }

    public TestDataToolClient(TestDataToolOptions options)
    {
        Api = new ApiClient(options);
        DataTypes = new DataTypesApi(Api);
        Objects = new ObjectsApi(Api, DataTypes);
    }

    public DataTypesApi DataTypes { get; }

    public ObjectsApi Objects { get; }

    /// <summary>Search the objects of a data type (by name or id).</summary>
    public SearchBuilder Search(DataTypeRef dataType) => new(this, dataType);

    /// <summary>Claim an object of a data type (by name or id) for a test.</summary>
    public ClaimBuilder Claim(DataTypeRef dataType) => new(this, dataType);
}

/// <summary>An object you have claimed: its values are visible, and it stays yours until you release it. Disposing releases it.</summary>
public sealed class ClaimedObject : IAsyncDisposable
{
    private readonly ObjectsApi _objects;
    private bool _released;

    internal ClaimedObject(ObjectsApi objects, DataObject value)
    {
        _objects = objects;
        Value = value;
    }

    public DataObject Value { get; }

    public int Id => Value.Id;

    public string DisplayName => Value.DisplayName;

    /// <summary>The values by property name.</summary>
    public IReadOnlyDictionary<string, JsonElement> Values => Value.Data;

    /// <summary>One value, typed by you: <c>claimed.Get&lt;string&gt;("email")</c>.</summary>
    public T? Get<T>(string property) => Value.Get<T>(property);

    /// <summary>Gives the object back so others can claim it. Safe to call twice.</summary>
    public async Task ReleaseAsync(CancellationToken cancellationToken = default)
    {
        if (_released)
        {
            return;
        }

        await _objects.ReleaseAsync(Value.Id, cancellationToken).ConfigureAwait(false);
        _released = true;
    }

    public async ValueTask DisposeAsync()
    {
        try
        {
            await ReleaseAsync().ConfigureAwait(false);
        }
        catch (TestDataToolException)
        {
            // releasing while disposing must not hide the real outcome of your test
        }
    }
}

/// <c>tdt.Search("person").Where("country", "NL").Text("Avery").GetAsync()</c>
public sealed class SearchBuilder : CriteriaBuilder<SearchBuilder>
{
    private readonly TestDataToolClient _client;
    private readonly DataTypeRef _dataType;
    private int _page = 1;

    internal SearchBuilder(TestDataToolClient client, DataTypeRef dataType)
    {
        _client = client;
        _dataType = dataType;
    }

    protected override SearchBuilder Self => this;

    /// <summary>Also return objects somebody claimed (they are left out by default).</summary>
    public SearchBuilder IncludeClaimed(bool include = true)
    {
        ClaimedIncluded = include;

        return this;
    }

    /// <summary>Which page (15 results per page), starting at 1.</summary>
    public SearchBuilder Page(int page)
    {
        _page = page;

        return this;
    }

    /// <summary>One page of results. Masked properties are masked, like in the web interface.</summary>
    public async Task<Page<SearchResult>> GetAsync(CancellationToken cancellationToken = default)
    {
        var id = await _client.DataTypes.ResolveIdAsync(_dataType, cancellationToken).ConfigureAwait(false);

        return await _client.Api.GetAsync<Page<SearchResult>>("/search", ToQuery(id, _page), cancellationToken).ConfigureAwait(false);
    }

    /// <summary>The first result, or null.</summary>
    public async Task<SearchResult?> FirstOrDefaultAsync(CancellationToken cancellationToken = default) =>
        (await GetAsync(cancellationToken).ConfigureAwait(false)).Data.FirstOrDefault();

    /// <summary>The total number of matches.</summary>
    public async Task<int> CountAsync(CancellationToken cancellationToken = default) =>
        (await GetAsync(cancellationToken).ConfigureAwait(false)).Meta.Total;

    /// <summary>Every match, page after page. Stops after <paramref name="maxPages"/> (default 100) as a safety.</summary>
    public async Task<IReadOnlyList<SearchResult>> AllAsync(int maxPages = 100, CancellationToken cancellationToken = default)
    {
        var results = new List<SearchResult>();
        var page = _page;

        for (var fetched = 0; fetched < maxPages; fetched++)
        {
            _page = page;
            var current = await GetAsync(cancellationToken).ConfigureAwait(false);
            results.AddRange(current.Data);

            if (current.Meta.CurrentPage >= current.Meta.LastPage)
            {
                break;
            }

            page = current.Meta.CurrentPage + 1;
        }

        return results;
    }
}

/// <c>tdt.Claim("person").Where("country", "NL").TestIds("TC-12").NextAsync()</c>
public sealed class ClaimBuilder : CriteriaBuilder<ClaimBuilder>
{
    private readonly TestDataToolClient _client;
    private readonly DataTypeRef _dataType;
    private string? _testIds;
    private string? _reason;

    internal ClaimBuilder(TestDataToolClient client, DataTypeRef dataType)
    {
        _client = client;
        _dataType = dataType;
    }

    protected override ClaimBuilder Self => this;

    /// <summary>The test ids or names of your test, shown with the claim.</summary>
    public ClaimBuilder TestIds(string testIds)
    {
        _testIds = testIds;

        return this;
    }

    /// <summary>Why you claim it, shown with the claim.</summary>
    public ClaimBuilder Reason(string reason)
    {
        _reason = reason;

        return this;
    }

    /// <summary>Claims the first free object that matches. Throws <see cref="NoFreeObjectException"/> when there is none.</summary>
    public async Task<ClaimedObject> NextAsync(CancellationToken cancellationToken = default) =>
        await TryNextAsync(cancellationToken).ConfigureAwait(false) ?? throw new NoFreeObjectException();

    /// <summary>Like <see cref="NextAsync"/>, but returns null when nothing matches.</summary>
    public async Task<ClaimedObject?> TryNextAsync(CancellationToken cancellationToken = default)
    {
        var id = await _client.DataTypes.ResolveIdAsync(_dataType, cancellationToken).ConfigureAwait(false);
        var body = ToBody(id);

        if (!string.IsNullOrEmpty(_testIds))
        {
            body["test_ids"] = _testIds;
        }

        if (!string.IsNullOrEmpty(_reason))
        {
            body["reason"] = _reason;
        }

        try
        {
            var response = await _client.Api.PostAsync<Envelope<DataObject>>("/claims/next", body, cancellationToken).ConfigureAwait(false);

            return new ClaimedObject(_client.Objects, response.Data);
        }
        catch (TestDataToolException exception) when (exception.IsNotFound)
        {
            return null;
        }
    }

    /// <summary>
    /// Claims an object, runs your code with it, and always releases it afterwards, also when your code throws.
    /// </summary>
    public async Task<T> UseAsync<T>(Func<ClaimedObject, Task<T>> action, CancellationToken cancellationToken = default)
    {
        var claimed = await NextAsync(cancellationToken).ConfigureAwait(false);

        try
        {
            return await action(claimed).ConfigureAwait(false);
        }
        finally
        {
            await claimed.DisposeAsync().ConfigureAwait(false);
        }
    }

    /// <summary>Like the generic overload, for code that returns nothing.</summary>
    public Task UseAsync(Func<ClaimedObject, Task> action, CancellationToken cancellationToken = default) =>
        UseAsync<bool>(
            async claimed =>
            {
                await action(claimed).ConfigureAwait(false);

                return true;
            },
            cancellationToken);
}

public sealed class DataTypesApi
{
    private readonly ApiClient _api;
    private IReadOnlyList<DataType>? _cache;

    internal DataTypesApi(ApiClient api)
    {
        _api = api;
    }

    /// <summary>All data types with their properties.</summary>
    public async Task<IReadOnlyList<DataType>> ListAsync(CancellationToken cancellationToken = default)
    {
        var response = await _api.GetAsync<Envelope<List<DataType>>>("/datatypes", null, cancellationToken).ConfigureAwait(false);
        _cache = response.Data;

        return response.Data;
    }

    public async Task<DataType> GetAsync(int id, CancellationToken cancellationToken = default) =>
        (await _api.GetAsync<Envelope<DataType>>($"/datatypes/{id}", null, cancellationToken).ConfigureAwait(false)).Data;

    /// <summary>The numeric id of a data type given by id or by name. The list is fetched once and remembered.</summary>
    public async Task<int> ResolveIdAsync(DataTypeRef reference, CancellationToken cancellationToken = default)
    {
        if (reference.Id is { } id)
        {
            return id;
        }

        var name = reference.Name;
        var found = (_cache ?? await ListAsync(cancellationToken).ConfigureAwait(false)).FirstOrDefault(type => type.Name == name)
            ?? (await ListAsync(cancellationToken).ConfigureAwait(false)).FirstOrDefault(type => type.Name == name);

        return found?.Id ?? throw new TestDataToolException(System.Net.HttpStatusCode.NotFound, $"There is no data type named \"{name}\".");
    }
}

public sealed class ObjectsApi
{
    private readonly ApiClient _api;
    private readonly DataTypesApi _dataTypes;

    internal ObjectsApi(ApiClient api, DataTypesApi dataTypes)
    {
        _api = api;
        _dataTypes = dataTypes;
    }

    /// <summary>Objects without their values, newest first.</summary>
    public async Task<Page<DataObjectSummary>> ListAsync(DataTypeRef? dataType = null, int? perPage = null, int? page = null, CancellationToken cancellationToken = default)
    {
        var query = new List<KeyValuePair<string, string>>();

        if (dataType is { } type)
        {
            var id = await _dataTypes.ResolveIdAsync(type, cancellationToken).ConfigureAwait(false);
            query.Add(new("data_type", id.ToString(CultureInfo.InvariantCulture)));
        }

        if (perPage is { } size)
        {
            query.Add(new("per_page", size.ToString(CultureInfo.InvariantCulture)));
        }

        if (page is { } number)
        {
            query.Add(new("page", number.ToString(CultureInfo.InvariantCulture)));
        }

        return await _api.GetAsync<Page<DataObjectSummary>>("/dataobjects", query, cancellationToken).ConfigureAwait(false);
    }

    /// <summary>One object. Its values are masked unless you claimed it (or may see them).</summary>
    public async Task<DataObject> GetAsync(int id, CancellationToken cancellationToken = default) =>
        (await _api.GetAsync<Envelope<DataObject>>($"/dataobjects/{id}", null, cancellationToken).ConfigureAwait(false)).Data;

    public async Task<DataObject> CreateAsync(DataTypeRef dataType, NewObject value, CancellationToken cancellationToken = default)
    {
        var body = new Dictionary<string, object?>
        {
            ["data_type_id"] = await _dataTypes.ResolveIdAsync(dataType, cancellationToken).ConfigureAwait(false),
            ["display_name"] = value.DisplayName,
            ["data"] = value.Data,
        };

        return (await _api.PostAsync<Envelope<DataObject>>("/dataobjects", body, cancellationToken).ConfigureAwait(false)).Data;
    }

    public async Task<DataObject> UpdateAsync(int id, NewObject value, CancellationToken cancellationToken = default) =>
        (await _api.PutAsync<Envelope<DataObject>>($"/dataobjects/{id}", value, cancellationToken).ConfigureAwait(false)).Data;

    /// <summary>Creates many objects at once (up to 1000). Objects that are not valid are reported in <c>Results</c>, the rest is created.</summary>
    public async Task<ImportResult> ImportAsync(DataTypeRef dataType, IEnumerable<NewObject> objects, CancellationToken cancellationToken = default)
    {
        var body = new Dictionary<string, object?>
        {
            ["data_type_id"] = await _dataTypes.ResolveIdAsync(dataType, cancellationToken).ConfigureAwait(false),
            ["objects"] = objects.ToList(),
        };

        var response = await _api.PostAsync<JsonElement>("/dataobjects/import", body, cancellationToken).ConfigureAwait(false);
        var payload = response.ValueKind == JsonValueKind.Object && response.TryGetProperty("data", out var inner) ? inner : response;

        return payload.Deserialize<ImportResult>(Json.Options)!;
    }

    /// <summary>Claims one specific object. Throws a <see cref="TestDataToolException"/> with <c>IsConflict</c> when somebody has it.</summary>
    public async Task<ClaimedObject> ClaimAsync(int id, string? testIds = null, string? reason = null, CancellationToken cancellationToken = default)
    {
        var body = new Dictionary<string, object?>();

        if (!string.IsNullOrEmpty(testIds))
        {
            body["test_ids"] = testIds;
        }

        if (!string.IsNullOrEmpty(reason))
        {
            body["reason"] = reason;
        }

        var response = await _api.PostAsync<Envelope<DataObject>>($"/dataobjects/{id}/claim", body, cancellationToken).ConfigureAwait(false);

        return new ClaimedObject(this, response.Data);
    }

    /// <summary>Releases a claim: yours, or anybody's with the right permission.</summary>
    public Task ReleaseAsync(int id, CancellationToken cancellationToken = default) =>
        _api.DeleteAsync($"/dataobjects/{id}/claim", cancellationToken);
}

internal sealed record Envelope<T>(T Data);
