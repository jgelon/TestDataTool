<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Roles and permissions belong to the web guard. Without this, requests
     * authenticated through the api guard would look them up under 'api'.
     */
    protected $guard_name = 'web';

    /**
     * The personal access token this user authenticated with, for API requests.
     */
    private ?PersonalAccessToken $accessToken = null;

    /**
     * @return HasMany<PersonalAccessToken, $this>
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(PersonalAccessToken::class);
    }

    public function dataObjectClaims(): HasMany
    {
        return $this->hasMany(DataObjectClaim::class);
    }

    /**
     * @return HasMany<GeneratorHistory, $this>
     */
    public function generatorHistories(): HasMany
    {
        return $this->hasMany(GeneratorHistory::class);
    }

    public function withAccessToken(PersonalAccessToken $token): static
    {
        $this->accessToken = $token;

        return $this;
    }

    public function currentAccessToken(): ?PersonalAccessToken
    {
        return $this->accessToken;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
