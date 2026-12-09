<?php

namespace App\Http\Controllers;

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Actions\Tokens\RevokePersonalAccessToken;
use App\Enums\TokenScope;
use App\Models\PersonalAccessToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Lets users manage their own personal access tokens. Every query goes through
 * the signed-in user, so nobody can see or revoke somebody else's token.
 */
class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        return view('profile.api-tokens', [
            'tokens' => $request->user()->apiTokens()->orderByDesc('created_at')->orderByDesc('id')->get(),
            'scopes' => TokenScope::cases(),
            'expiryOptions' => PersonalAccessToken::EXPIRY_OPTIONS_IN_DAYS,
            'defaultExpiry' => PersonalAccessToken::DEFAULT_EXPIRY_IN_DAYS,
        ]);
    }

    public function store(Request $request, CreatePersonalAccessToken $createToken): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scope' => ['required', Rule::enum(TokenScope::class)],
            'expires_in' => ['required', 'integer', Rule::in(PersonalAccessToken::EXPIRY_OPTIONS_IN_DAYS)],
        ]);

        $user = $request->user();

        if ($user->apiTokens()->active()->count() >= PersonalAccessToken::MAX_ACTIVE_PER_USER) {
            throw ValidationException::withMessages([
                'name' => __('You have reached the maximum of :max active tokens. Revoke a token first.', [
                    'max' => PersonalAccessToken::MAX_ACTIVE_PER_USER,
                ]),
            ]);
        }

        $new = $createToken->handle(
            $user,
            trim($validated['name']),
            TokenScope::from($validated['scope']),
            now()->addDays((int) $validated['expires_in']),
        );

        // Flashed, so the plain-text token is shown once and not on any later request.
        return to_route('api-tokens.index')
            ->with('new_token', $new->plainText)
            ->with('new_token_name', $new->token->name);
    }

    public function destroy(Request $request, int $token, RevokePersonalAccessToken $revokeToken): RedirectResponse
    {
        $personalAccessToken = $request->user()->apiTokens()->findOrFail($token);

        $revokeToken->handle($personalAccessToken);

        return to_route('api-tokens.index')
            ->with('status', __('Token ":name" has been revoked.', ['name' => $personalAccessToken->name]));
    }
}
