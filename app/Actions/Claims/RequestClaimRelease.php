<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Mail\ClaimReleaseRequested;
use App\Models\DataObjectClaim;
use App\Models\User;
use App\Support\ValueMasker;
use Illuminate\Support\Facades\Mail;

class RequestClaimRelease
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Whether TestDataTool sends the email itself (a mailer is configured), or leaves it to the
     * user's own mail program through a mailto: link.
     */
    public static function sendsMail(): bool
    {
        return match (config('claims.release_request_channel')) {
            'mail' => true,
            'mailto' => false,
            default => ! in_array(config('mail.default'), ['log', 'array', 'null'], true),
        };
    }

    /**
     * Asks the person who claimed an object, by email, to unclaim it. Without a configured mailer
     * nothing is sent here: the user's own mail program does that (mailto:), and this only records the request. Replying to the
     * email goes to the requester. The object is only named by its masked name. Whether
     * another email may be sent yet is up to the caller (see DataObjectClaim::releaseRequestAvailableAt).
     */
    public function handle(DataObjectClaim $claim, User $requester, ?string $message = null): void
    {
        $claim->loadMissing(['dataObject.dataType', 'user']);

        $dataObject = $claim->dataObject;
        $claimer = $claim->user;
        $maskedName = ValueMasker::mask($dataObject->display_name) ?? '';
        $message = filled($message) ? trim($message) : null;

        $viaMail = self::sendsMail();

        if ($viaMail) {
            Mail::to($claimer->email, $claimer->name)->send(new ClaimReleaseRequested($claim, $requester, $maskedName, $message));
        }

        $claim->forceFill(['release_requested_at' => now()])->save();

        $this->recordAudit->handle('claim.release_requested', $dataObject, array_filter([
            'claimed_by' => $claimer->name.' ('.$claimer->email.')',
            'message' => $message,
            'via' => $viaMail ? 'email' : 'mailto',
        ]), actor: $requester);
    }
}
