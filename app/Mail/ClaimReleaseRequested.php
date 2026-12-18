<?php

namespace App\Mail;

use App\Models\DataObjectClaim;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Asks the person who claimed an object to unclaim it. Replying to the email goes to the
 * requester. The object is only named by its masked name, so no value is revealed to the
 * mailbox of the claimer or to the mail server.
 */
class ClaimReleaseRequested extends Mailable
{
    public function __construct(
        public readonly DataObjectClaim $claim,
        public readonly User $requester,
        public readonly string $maskedName,
        public readonly ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->requester->email, $this->requester->name)],
            subject: __(':name asks you to unclaim :object', ['name' => $this->requester->name, 'object' => $this->maskedName]),
        );
    }

    public function content(): Content
    {
        $dataObject = $this->claim->dataObject;

        return new Content(
            text: 'mail.claim-release-request',
            with: [
                'claimer' => $this->claim->user,
                'requester' => $this->requester,
                'dataType' => $dataObject->dataType->display_name,
                'maskedName' => $this->maskedName,
                'claim' => $this->claim,
                'note' => $this->note,
                'url' => route('search.show', $dataObject),
            ],
        );
    }
}
