using System.Globalization;

namespace TestDataTool.Client;

/// <summary>The fluent methods that search and claim have in common. The builder itself is returned so calls chain.</summary>
public abstract class CriteriaBuilder<TSelf> where TSelf : CriteriaBuilder<TSelf>
{
    private readonly Dictionary<string, List<string>> _filters = new();
    private readonly Dictionary<string, (string? From, string? To)> _ranges = new();
    private string? _term;

    protected bool ClaimedIncluded { get; set; }

    protected abstract TSelf Self { get; }

    /// <summary>Matches text in the searchable properties and the name.</summary>
    public TSelf Text(string term)
    {
        _term = string.IsNullOrWhiteSpace(term) ? null : term.Trim();

        return Self;
    }

    /// <summary>Only objects where the property has this value; several values mean "any of these". Calling it again for the same property adds values.</summary>
    public TSelf Where(string property, params object[] values)
    {
        if (!_filters.TryGetValue(property, out var list))
        {
            list = new List<string>();
            _filters[property] = list;
        }

        list.AddRange(values.Select(value => Convert.ToString(value, CultureInfo.InvariantCulture) ?? ""));

        return Self;
    }

    /// <summary>Only objects where a date property lies between two days, both included. Pass null for an open end.</summary>
    public TSelf Between(string property, DateOnly? from, DateOnly? to) =>
        Between(property, from?.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture), to?.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture));

    /// <summary>Only objects where a date property lies between two days, both included. Pass null for an open end.</summary>
    public TSelf Between(string property, DateTime? from, DateTime? to) =>
        Between(property, from?.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture), to?.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture));

    /// <summary>Only objects where a date property lies between two days (as <c>yyyy-MM-dd</c>), both included. Pass null for an open end.</summary>
    public TSelf Between(string property, string? from, string? to)
    {
        _ranges[property] = (from, to);

        return Self;
    }

    /// <summary>The query string pairs of <c>GET /search</c>.</summary>
    internal List<KeyValuePair<string, string>> ToQuery(int dataTypeId, int page)
    {
        var query = new List<KeyValuePair<string, string>>
        {
            new("data_type", dataTypeId.ToString(CultureInfo.InvariantCulture)),
            new("page", page.ToString(CultureInfo.InvariantCulture)),
        };

        if (_term is not null)
        {
            query.Add(new("q", _term));
        }

        foreach (var (name, values) in _filters)
        {
            query.AddRange(values.Select(value => new KeyValuePair<string, string>($"filters[{name}][]", value)));
        }

        foreach (var (name, range) in _ranges)
        {
            if (!string.IsNullOrEmpty(range.From))
            {
                query.Add(new($"ranges[{name}][from]", range.From));
            }

            if (!string.IsNullOrEmpty(range.To))
            {
                query.Add(new($"ranges[{name}][to]", range.To));
            }
        }

        if (ClaimedIncluded)
        {
            query.Add(new("include_claimed", "1"));
        }

        return query;
    }

    /// <summary>The JSON body of <c>POST /claims/next</c>.</summary>
    internal Dictionary<string, object?> ToBody(int dataTypeId)
    {
        var body = new Dictionary<string, object?> { ["data_type"] = dataTypeId };

        if (_term is not null)
        {
            body["q"] = _term;
        }

        if (_filters.Count > 0)
        {
            body["filters"] = _filters.ToDictionary(pair => pair.Key, pair => pair.Value);
        }

        if (_ranges.Count > 0)
        {
            body["ranges"] = _ranges.ToDictionary(
                pair => pair.Key,
                pair =>
                {
                    var range = new Dictionary<string, string>();

                    if (!string.IsNullOrEmpty(pair.Value.From))
                    {
                        range["from"] = pair.Value.From;
                    }

                    if (!string.IsNullOrEmpty(pair.Value.To))
                    {
                        range["to"] = pair.Value.To;
                    }

                    return range;
                });
        }

        return body;
    }
}
