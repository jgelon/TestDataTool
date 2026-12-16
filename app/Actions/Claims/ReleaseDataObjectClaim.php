<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObjectClaim;
use App\Models\User;

class ReleaseDataObjectClaim
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Releases the claim, so the object shows up in the search again. $releasedBy is
     * the person doing it, which is somebody else when an administrator steps in.
     */
    public function handle(DataObjectClaim $claim, User $releasedBy): void
    {
        $claim->loadMissing(['dataObject', 'user']);

        $properties = ['claimed_by' => $claim->user?->name.' ('.$claim->user?->email.')'];

        if ($claim->user_id !== $releasedBy->id) {
            $properties['released_by_other'] = true;
        }

        $dataObject = $claim->dataObject;
        $claim->delete();

        $this->recordAudit->handle('claim.released', $dataObject, $properties, actor: $releasedBy);
    }
}
