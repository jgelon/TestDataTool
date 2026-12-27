<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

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
    public function handle(string $event, ?Model $subject = null, array $properties = [], ?string $subjectLabel = null, ?Authenticatable $actor = null, bool $system = false): AuditLog
    {
        // Only look at a user the request has already signed in: asking the guard to find
        // one itself would make it remember a user too early.
        $guard = Auth::guard();
        // The system's own actions have no actor, even when somebody's request set them off.
        if (! $system) {
            $actor ??= method_exists($guard, 'hasUser') && $guard->hasUser() ? $guard->user() : null;
        }
        $request = request();

        if (! $system && $request->is('api/*')) {
            $properties['via'] = 'api';
        }

        $line = AuditLog::create([
            'user_id' => $actor?->getAuthIdentifier(),
            'actor_label' => $actor instanceof User ? $actor->name.' ('.$actor->email.')' : null,
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel ?? ($subject === null ? null : $this->labelFor($subject)),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $system ? null : $request->ip(),
        ]);

        $this->ship($line);

        return $line;
    }

    /**
     * Copy the line to the configured log channel. A broken log channel must never get
     * in the way of the action that is being recorded, so failures are only reported.
     */
    private function ship(AuditLog $line): void
    {
        $channel = config('audit.log_channel');

        if (blank($channel)) {
            return;
        }

        try {
            Log::channel($channel)->info('audit', [
                'audit_id' => $line->id,
                'event' => $line->event,
                'time' => $line->created_at?->toIso8601String(),
                'actor' => ['id' => $line->user_id, 'label' => $line->actor_label],
                'subject' => ['type' => $line->subject_type, 'id' => $line->subject_id, 'label' => $line->subject_label],
                'ip' => $line->ip_address,
                'properties' => $this->shippedProperties((array) $line->properties),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function shippedProperties(array $properties): array
    {
        if (config('audit.log_values')) {
            return $properties;
        }

        // Keep which fields changed, drop what they were and became.
        if (isset($properties['changes']) && is_array($properties['changes'])) {
            $properties['changes'] = array_keys($properties['changes']);
        }

        if (isset($properties['changed']) && is_array($properties['changed'])) {
            $properties['changed'] = array_map(fn (mixed $fields): mixed => is_array($fields) ? array_keys($fields) : $fields, $properties['changed']);
        }

        return $properties;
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
