using System.Text.Json;

namespace TestDataTool.Client;

public sealed record DataTypeProperty(
    int Id,
    string Name,
    string DisplayName,
    string StorageType,
    string ControlType,
    bool Required,
    bool Searchable,
    bool ShowInResults,
    bool Sortable,
    bool UniqueValue,
    bool Masked,
    IReadOnlyList<string>? Options,
    int SortOrder);

public sealed record DataType(
    int Id,
    string Name,
    string DisplayName,
    string? Description,
    bool IsActive,
    IReadOnlyList<DataTypeProperty>? Properties);

/// <summary>An object with its values. They are masked (<see cref="Masked"/>) unless you claimed the object.</summary>
public sealed record DataObject(
    int Id,
    int DataTypeId,
    string DisplayName,
    Dictionary<string, JsonElement> Data,
    bool Masked,
    DateTimeOffset CreatedAt,
    DateTimeOffset UpdatedAt)
{
    /// <summary>One value, converted to the type you ask for: <c>obj.Get&lt;string&gt;("email")</c>. Null when the property has no value.</summary>
    public T? Get<T>(string property)
    {
        if (!Data.TryGetValue(property, out var element) || element.ValueKind == JsonValueKind.Null)
        {
            return default;
        }

        return element.Deserialize<T>(Json.Options);
    }
}

public sealed record DataObjectSummary(int Id, int DataTypeId, string DisplayName, DateTimeOffset CreatedAt);

public sealed record SearchResultValue(string Name, string Label, JsonElement Value);

public sealed record SearchResult(int Id, string DisplayName, bool Claimed, IReadOnlyList<SearchResultValue> Values);

public sealed record PageMeta(int CurrentPage, int LastPage, int PerPage, int Total);

public sealed record Page<T>(IReadOnlyList<T> Data, PageMeta Meta);

/// <summary>What to create: the name shown in lists, and the values by property name.</summary>
public sealed record NewObject(string DisplayName, IDictionary<string, object?>? Data = null);

public sealed record ImportItemResult(int Index, string Status);

public sealed record ImportResult(int Total, int Created, int Failed, IReadOnlyList<ImportItemResult> Results);

/// <summary>Identifies a data type by its numeric id or by its name (for instance <c>person</c>).</summary>
public readonly record struct DataTypeRef
{
    private DataTypeRef(int? id, string? name)
    {
        Id = id;
        Name = name;
    }

    public int? Id { get; }

    public string? Name { get; }

    public static implicit operator DataTypeRef(int id) => new(id, null);

    public static implicit operator DataTypeRef(string name) => new(null, name);

    public override string ToString() => Id?.ToString() ?? Name ?? "";
}
