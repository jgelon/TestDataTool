using System.Net;
using System.Text;
using TestDataTool.Client;

namespace TestDataTool.Client.Tests;

public class ClientTests
{
    private sealed record Call(HttpMethod Method, string Url, string? Authorization, string? Body);

    private sealed class FakeHandler : HttpMessageHandler
    {
        private readonly Func<Call, (HttpStatusCode Status, string Body)> _respond;

        public FakeHandler(Func<Call, (HttpStatusCode Status, string Body)> respond)
        {
            _respond = respond;
        }

        public List<Call> Calls { get; } = new();

        protected override async Task<HttpResponseMessage> SendAsync(HttpRequestMessage request, CancellationToken cancellationToken)
        {
            var body = request.Content is null ? null : await request.Content.ReadAsStringAsync(cancellationToken);
            var call = new Call(request.Method, request.RequestUri!.ToString(), request.Headers.Authorization?.ToString(), body);
            Calls.Add(call);

            var (status, content) = _respond(call);

            return new HttpResponseMessage(status) { Content = new StringContent(content, Encoding.UTF8, "application/json") };
        }
    }

    private const string PersonType = """{"data":[{"id":7,"name":"person","display_name":"Person","description":null,"is_active":true,"properties":[]}]}""";

    private const string ClaimedJson = """{"data":{"id":42,"data_type_id":7,"display_name":"Avery","data":{"email":"avery@example.test","age":31},"masked":false,"created_at":"2027-01-01T10:00:00Z","updated_at":"2027-01-01T10:00:00Z"}}""";

    private static (TestDataToolClient Client, FakeHandler Handler) Make(Func<Call, (HttpStatusCode, string)> respond)
    {
        var handler = new FakeHandler(respond);
        var client = new TestDataToolClient(new TestDataToolOptions
        {
            Url = "https://tdt.example.com/",
            ApiKey = "secret-key",
            HttpClient = new HttpClient(handler),
        });

        return (client, handler);
    }

    private static (HttpStatusCode, string) Route(Call call) => call.Url switch
    {
        var url when url.EndsWith("/datatypes") => (HttpStatusCode.OK, PersonType),
        var url when url.EndsWith("/claims/next") => (HttpStatusCode.Created, ClaimedJson),
        var url when url.EndsWith("/claim") => (HttpStatusCode.NoContent, ""),
        _ => (HttpStatusCode.NotFound, """{"message":"Not found"}"""),
    };

    [Fact]
    public void Url_and_api_key_are_required()
    {
        Assert.Throws<ArgumentException>(() => new TestDataToolClient("", "key"));
        Assert.Throws<ArgumentException>(() => new TestDataToolClient("https://tdt.example.com", ""));
    }

    [Fact]
    public async Task Claim_resolves_the_name_sends_the_bearer_token_and_the_criteria()
    {
        var (client, handler) = Make(Route);

        await using var person = await client.Claim("person").Where("country", "NL", "BE").Text("Avery").TestIds("TC-1").Reason("smoke").NextAsync();

        Assert.Equal(42, person.Id);
        Assert.Equal("avery@example.test", person.Get<string>("email"));
        Assert.Equal(31, person.Get<int>("age"));

        var claim = handler.Calls.Single(call => call.Url.EndsWith("/claims/next"));
        Assert.Equal("https://tdt.example.com/api/v1/claims/next", claim.Url);
        Assert.Equal("Bearer secret-key", claim.Authorization);
        Assert.Contains("\"data_type\":7", claim.Body);
        Assert.Contains("\"q\":\"Avery\"", claim.Body);
        Assert.Contains("\"test_ids\":\"TC-1\"", claim.Body);
        Assert.Contains("\"filters\":{\"country\":[\"NL\",\"BE\"]}", claim.Body);
    }

    [Fact]
    public async Task Data_types_are_fetched_once()
    {
        var (client, handler) = Make(Route);

        await client.Claim("person").TryNextAsync();
        await client.Claim("person").TryNextAsync();

        Assert.Single(handler.Calls, call => call.Url.EndsWith("/datatypes"));
    }

    [Fact]
    public async Task NextAsync_throws_when_nothing_is_free_and_TryNextAsync_returns_null()
    {
        var (client, _) = Make(call => call.Url.EndsWith("/datatypes")
            ? (HttpStatusCode.OK, PersonType)
            : (HttpStatusCode.NotFound, """{"message":"No free object"}"""));

        await Assert.ThrowsAsync<NoFreeObjectException>(() => client.Claim("person").NextAsync());
        Assert.Null(await client.Claim("person").TryNextAsync());
    }

    [Fact]
    public async Task UseAsync_releases_also_when_the_action_throws()
    {
        var (client, handler) = Make(Route);

        await Assert.ThrowsAsync<InvalidOperationException>(() =>
            client.Claim("person").UseAsync<int>(_ => throw new InvalidOperationException("boom")));

        var release = Assert.Single(handler.Calls, call => call.Method == HttpMethod.Delete);
        Assert.EndsWith("/dataobjects/42/claim", release.Url);
    }

    [Fact]
    public async Task Release_is_idempotent()
    {
        var (client, handler) = Make(Route);
        var person = await client.Claim("person").NextAsync();

        await person.ReleaseAsync();
        await person.DisposeAsync();

        Assert.Single(handler.Calls, call => call.Method == HttpMethod.Delete);
    }

    [Fact]
    public async Task Search_builds_the_query_string()
    {
        var (client, handler) = Make(call => call.Url.Contains("/search")
            ? (HttpStatusCode.OK, """{"data":[{"id":1,"display_name":"A","claimed":false,"values":[]}],"meta":{"current_page":1,"last_page":1,"per_page":15,"total":1}}""")
            : (HttpStatusCode.OK, PersonType));

        var page = await client.Search(7)
            .Where("country", "NL")
            .Between("birthday", new DateOnly(2000, 1, 1), null)
            .IncludeClaimed()
            .Page(2)
            .GetAsync();

        Assert.Equal(1, page.Meta.Total);

        var url = Uri.UnescapeDataString(handler.Calls.Single().Url);
        Assert.Contains("data_type=7", url);
        Assert.Contains("filters[country][]=NL", url);
        Assert.Contains("ranges[birthday][from]=2000-01-01", url);
        Assert.DoesNotContain("ranges[birthday][to]", url);
        Assert.Contains("include_claimed=1", url);
        Assert.Contains("page=2", url);
    }

    [Fact]
    public async Task AllAsync_follows_the_pages()
    {
        var (client, handler) = Make(call =>
        {
            var page = call.Url.Contains("page=2") ? 2 : 1;

            return (HttpStatusCode.OK, $$$"""{"data":[{"id":{{{page}}},"display_name":"x","claimed":false,"values":[]}],"meta":{"current_page":{{{page}}},"last_page":2,"per_page":1,"total":2}}""");
        });

        var all = await client.Search(7).AllAsync();

        Assert.Equal(new[] { 1, 2 }, all.Select(result => result.Id).ToArray());
        Assert.Equal(2, handler.Calls.Count);
    }

    [Fact]
    public async Task Errors_are_mapped()
    {
        var (client, _) = Make(_ => ((HttpStatusCode)422, """{"message":"Invalid","errors":{"display_name":["Required"]}}"""));

        var exception = await Assert.ThrowsAsync<TestDataToolException>(() =>
            client.Objects.CreateAsync(7, new NewObject("")));

        Assert.True(exception.IsValidation);
        Assert.Equal("Invalid", exception.Message);
        Assert.Equal(new[] { "Required" }, exception.Errors["display_name"]);
    }

    [Fact]
    public async Task Import_accepts_a_wrapped_response()
    {
        var (client, handler) = Make(_ => (HttpStatusCode.OK, """{"data":{"total":1,"created":1,"failed":0,"results":[{"index":0,"status":"created"}]}}"""));

        var result = await client.Objects.ImportAsync(7, [new NewObject("A", new Dictionary<string, object?> { ["email"] = "a@example.test" })]);

        Assert.Equal(1, result.Created);
        Assert.Contains("\"display_name\":\"A\"", handler.Calls.Single().Body);
        Assert.Contains("\"data_type_id\":7", handler.Calls.Single().Body);
    }
}
