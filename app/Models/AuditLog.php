<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the audit trail: who did what, to what, and when. Lines are only ever added.
 * The actor and the subject are also stored as text, so a line stays readable after the
 * user or record it refers to has been deleted.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Every event that is recorded, with its label (translated when shown).
     *
     * @var array<string, string>
     */
    public const EVENTS = [
        'auth.login' => 'Signed in',
        'auth.login_failed' => 'Failed sign-in',
        'auth.oidc_failed' => 'Failed single sign-on',
        'user.created' => 'User created',
        'user.updated' => 'User updated',
        'user.roles_changed' => 'User roles changed',
        'user.deleted' => 'User deleted',
        'role.created' => 'Role created',
        'role.updated' => 'Role updated',
        'role.deleted' => 'Role deleted',
        'datatype.created' => 'Data type created',
        'datatype.updated' => 'Data type updated',
        'datatype.properties_changed' => 'Data type properties changed',
        'datatype.deleted' => 'Data type deleted',
        'dataobject.created' => 'Data object created',
        'dataobject.updated' => 'Data object updated',
        'dataobject.deleted' => 'Data object deleted',
        'dataobject.imported' => 'Data objects imported',
        'dataobject.import_removed' => 'Imported objects removed',
        'dataobject.import_resumed' => 'Import resumed',
        'dataobject.import_discarded' => 'Import removed',
        'claim.created' => 'Data object claimed',
        'claim.released' => 'Object unclaimed',
        'claim.expired' => 'Claim expired',
        'claim.release_requested' => 'Unclaim requested',
        'claim.bulk_released' => 'Claims removed in bulk',
        'token.created' => 'API token created',
        'token.revoked' => 'API token revoked',
    ];

    /**
     * The groups of events, as offered in the filter of the audit log.
     *
     * @var array<string, string>
     */
    public const GROUPS = [
        'auth' => 'Sign-ins',
        'user' => 'Users',
        'role' => 'Roles',
        'datatype' => 'Data types',
        'dataobject' => 'Data objects',
        'claim' => 'Claims',
        'token' => 'API tokens',
    ];

    protected $fillable = [
        'user_id',
        'actor_label',
        'event',
        'subject_type',
        'subject_id',
        'subject_label',
        'properties',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Lines made by the user, or about the user.
     *
     * @param  Builder<AuditLog>  $query
     */
    public function scopeInvolving(Builder $query, User|int $user): void
    {
        $id = $user instanceof User ? $user->getKey() : $user;

        $query->where(function (Builder $query) use ($id): void {
            $query->where('user_id', $id)
                ->orWhere(fn (Builder $query) => $query->where('subject_type', User::class)->where('subject_id', $id));
        });
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    public function scopeInGroup(Builder $query, string $group): void
    {
        $query->where('event', 'like', $group.'.%');
    }

    public function actorName(): string
    {
        return $this->actor_label ?? (str_starts_with($this->event, 'auth.') ? __('Unknown') : __('System'));
    }

    public function eventLabel(): string
    {
        return __(self::EVENTS[$this->event] ?? $this->event);
    }

    /**
     * The extra information of the line, ready to show.
     *
     * @return list<string>
     */
    public function details(): array
    {
        $lines = [];

        foreach ((array) $this->properties as $key => $value) {
            $lines[] = __(ucfirst(str_replace('_', ' ', (string) $key))).': '.$this->format($value);
        }

        return $lines;
    }

    private function format(mixed $value): string
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn (mixed $item, int|string $key): string => (is_int($key) ? '' : __(ucfirst(str_replace('_', ' ', (string) $key))).': ').$this->format($item))
                ->implode(', ');
        }

        if (is_bool($value)) {
            return $value ? __('yes') : __('no');
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }
}
