namespace TestDataTool.Client;

/// <summary>What the client needs: where TestDataTool runs and the API key.</summary>
public sealed class TestDataToolOptions
{
    /// <summary>The address of TestDataTool, for instance <c>https://tdt.example.com</c>.</summary>
    public string Url { get; set; } = "";

    /// <summary>A personal access token (API tokens page in TestDataTool). It is only sent in the Authorization header.</summary>
    public string ApiKey { get; set; } = "";

    /// <summary>Time before a request is given up. Default 30 seconds.</summary>
    public TimeSpan Timeout { get; set; } = TimeSpan.FromSeconds(30);

    /// <summary>Use your own <see cref="HttpClient"/> (from IHttpClientFactory, with a proxy, or for tests). Leave empty to let the client create one.</summary>
    public HttpClient? HttpClient { get; set; }
}
