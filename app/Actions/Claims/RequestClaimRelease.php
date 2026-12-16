<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObjectClaim;
use App\Models\User;
use App\Support\ValueMasker;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class RequestClaimRelease
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Asks the person who claimed an object, by email, to unclaim it. Replying to the
     * email goes to the requester. The object is only named by its masked name.
     */
    public function handle(DataObjectClaim $claim, User $requester, ?string $message = null): void
    {
        $claim->loadMissing(['dataObject.dataType', 'user']);

        $dataObject = $claim->dataObject;
        $claimer = $claim->user;
        $maskedName = ValueMasker::mask($dataObject->display_name) ?? '';
        $message = filled($message) ? trim($message) : null;

        Mail::send(
            ['text' => 'mail.claim-release-request'],
            [
                'claimer' => $claimer,
                'requester' => $requester,
                'dataType' => $dataObject->dataType->display_name,
                'maskedName' => $maskedName,
                'claim' => $claim,
                'note' => $message,
                'url' => route('search.show', $dataObject),
            ],
            function (Message $mail) use ($claimer, $requester, $maskedName): void {
                $mail->to($claimer->email, $claimer->name)
                    ->replyTo($requester->email, $requester->name)
                    ->subject(__(':name asks you to unclaim :object', ['name' => $requester->name, 'object' => $maskedName]));
            },
        );

        $this->recordAudit->handle('claim.release_requested', $dataObject, array_filter([
            'claimed_by' => $claimer->name.' ('.$claimer->email.')',
            'message' => $message,
        ]), actor: $requester);
    }
}
