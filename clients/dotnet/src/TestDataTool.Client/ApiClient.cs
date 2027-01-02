using System.Net;
using System.Net.Http.Headers;
using System.Text;
using System.Text.Json;

namespace TestDataTool.Client;

/// <summary>The HTTP part: base URL, bearer token, JSON in and out, errors as <see cref="TestDataToolException"/>.</summary>
internal sealed class ApiClient
{
    private readonly HttpClient _http;
    private readonly string _baseUrl;
    private readonly string _apiKey;

    public ApiClient(TestDataToolOptions options)
    {
        if (string.IsNullOrWhiteSpace(options.Url))
        {
            throw new ArgumentException("TestDataTool: Url is required.", nameof(options));
        }

        if (string.IsNullOrWhiteSpace(options.ApiKey))
        {
            throw new ArgumentException("TestDataTool: ApiKey is required.", nameof(options));
        }

        _baseUrl = options.Url.TrimEnd('/') + "/api/v1";
        _apiKey = options.ApiKey;
        _http = options.HttpClient ?? new HttpClient { Timeout = options.Timeout };
    }

    public Task<T> GetAsync<T>(string path, IEnumerable<KeyValuePair<string, string>>? query, CancellationToken cancellationToken) =>
        SendAsync<T>(HttpMethod.Get, path + QueryString(query), null, cancellationToken);

    public Task<T> PostAsync<T>(string path, object? body, CancellationToken cancellationToken) =>
        SendAsync<T>(HttpMethod.Post, path, body ?? new { }, cancellationToken);

    public Task<T> PutAsync<T>(string path, object body, CancellationToken cancellationToken) =>
        SendAsync<T>(HttpMethod.Put, path, body, cancellationToken);

    public async Task DeleteAsync(string path, CancellationToken cancellationToken) =>
        await SendAsync<JsonElement?>(HttpMethod.Delete, path, null, cancellationToken).ConfigureAwait(false);

    private async Task<T> SendAsync<T>(HttpMethod method, string path, object? body, CancellationToken cancellationToken)
    {
        using var request = new HttpRequestMessage(method, _baseUrl + path);
        request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", _apiKey);
        request.Headers.Accept.Add(new MediaTypeWithQualityHeaderValue("application/json"));

        if (body is not null)
        {
            request.Content = new StringContent(JsonSerializer.Serialize(body, Json.Options), Encoding.UTF8, "application/json");
        }

        using var response = await _http.SendAsync(request, cancellationToken).ConfigureAwait(false);
        var content = await response.Content.ReadAsStringAsync(cancellationToken).ConfigureAwait(false);

        if (!response.IsSuccessStatusCode)
        {
            throw ToException(response, content);
        }

        if (response.StatusCode == HttpStatusCode.NoContent || string.IsNullOrWhiteSpace(content))
        {
            return default!;
        }

        return JsonSerializer.Deserialize<T>(content, Json.Options)!;
    }

    private static string QueryString(IEnumerable<KeyValuePair<string, string>>? query)
    {
        var parts = (query ?? Array.Empty<KeyValuePair<string, string>>()).Select(pair => $"{Uri.EscapeDataString(pair.Key)}={Uri.EscapeDataString(pair.Value)}").ToList();

        return parts.Count == 0 ? "" : "?" + string.Join("&", parts);
    }

    private static TestDataToolException ToException(HttpResponseMessage response, string content)
    {
        var message = string.IsNullOrEmpty(response.ReasonPhrase) ? $"HTTP {(int)response.StatusCode}" : response.ReasonPhrase;
        Dictionary<string, string[]>? errors = null;

        try
        {
            using var document = JsonDocument.Parse(content);
            var root = document.RootElement;

            if (root.ValueKind == JsonValueKind.Object)
            {
                if (root.TryGetProperty("message", out var text) && text.ValueKind == JsonValueKind.String)
                {
                    message = text.GetString() ?? message;
                }

                if (root.TryGetProperty("errors", out var list) && list.ValueKind == JsonValueKind.Object)
                {
                    errors = list.EnumerateObject().ToDictionary(
                        field => field.Name,
                        field => field.Value.EnumerateArray().Select(item => item.GetString() ?? "").ToArray());
                }
            }
        }
        catch (JsonException)
        {
            // not JSON: keep the reason phrase
        }

        TimeSpan? retryAfter = response.Headers.RetryAfter?.Delta;

        return new TestDataToolException(response.StatusCode, message, errors, retryAfter);
    }
}
