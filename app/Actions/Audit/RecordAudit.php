<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class RecordAudit
{
    /**
     * Add a line to the audit trail, made by the signed-in user (nobody, for example
     * for a failed sign-in or a user that is created by single sign-on). The actor can be
     * given for the moments the session does not know the user yet, such as a sign-in.
     *
     * Never put secrets in the properties: no passwords, tokens or client secrets.
     *
     * @param  array<string, mixed>  $properties
     */
    public function handle(string $event, ?Model $subject = null, array $properties = [], ?string $subjectLabel = null, ?Authenticatable $actor = null): AuditLog
    {
        // Only look at a user the request has already signed in: asking the guard to find
        // one itself would make it remember a user too early.
        $guard = Auth::guard();
        $actor ??= method_exists($guard, 'hasUser') && $guard->hasUser() ? $guard->user() : null;
        $request = request();

        if ($request->is('api/*')) {
            $properties['via'] = 'api';
        }

        return AuditLog::create([
            'user_id' => $actor?->getAuthIdentifier(),
            'actor_label' => $actor instanceof User ? $actor->name.' ('.$actor->email.')' : null,
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel ?? ($subject === null ? null : $this->labelFor($subject)),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $request->ip(),
        ]);
    }

    private function labelFor(Model $subject): string
    {
        return match (true) {
            $subject instanceof User => $subject->name.' ('.$subject->email.')',
            filled($subject->getAttribute('display_name')) => (string) $subject->getAttribute('display_name'),
            filled($subject->getAttribute('name')) => (string) $subject->getAttribute('name'),
            default => '#'.$subject->getKey(),
        };
    }
}
