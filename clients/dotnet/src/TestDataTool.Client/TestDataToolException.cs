using System.Net;

namespace TestDataTool.Client;

/// <summary>The API answered with an error.</summary>
public class TestDataToolException : Exception
{
    public TestDataToolException(HttpStatusCode statusCode, string message, IReadOnlyDictionary<string, string[]>? errors = null, TimeSpan? retryAfter = null)
        : base(message)
    {
        StatusCode = statusCode;
        Errors = errors ?? new Dictionary<string, string[]>();
        RetryAfter = retryAfter;
    }

    public HttpStatusCode StatusCode { get; }

    /// <summary>Validation messages per field (422).</summary>
    public IReadOnlyDictionary<string, string[]> Errors { get; }

    /// <summary>For 429: how long to wait before trying again.</summary>
    public TimeSpan? RetryAfter { get; }

    /// <summary>401: the key is missing, wrong, expired or revoked.</summary>
    public bool IsUnauthorized => StatusCode == HttpStatusCode.Unauthorized;

    /// <summary>403: the key is valid but may not do this (no permission, or a read-only key for a write).</summary>
    public bool IsForbidden => StatusCode == HttpStatusCode.Forbidden;

    /// <summary>404: not found, or no free object matches.</summary>
    public bool IsNotFound => StatusCode == HttpStatusCode.NotFound;

    /// <summary>409: already claimed.</summary>
    public bool IsConflict => StatusCode == HttpStatusCode.Conflict;

    /// <summary>422: the input was refused, see <see cref="Errors"/>.</summary>
    public bool IsValidation => (int)StatusCode == 422;

    /// <summary>429: too many requests.</summary>
    public bool IsRateLimited => (int)StatusCode == 429;
}

/// <summary><c>Claim(...).NextAsync()</c> found no free object that matches.</summary>
public sealed class NoFreeObjectException : TestDataToolException
{
    public NoFreeObjectException(string message = "No free object matches.")
        : base(HttpStatusCode.NotFound, message)
    {
    }
}
