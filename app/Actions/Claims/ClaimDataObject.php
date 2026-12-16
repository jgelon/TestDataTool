<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObject;
use App\Models\DataObjectClaim;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

class ClaimDataObject
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * @throws ObjectAlreadyClaimed when somebody else (or the same person) already holds the claim
     */
    public function handle(DataObject $dataObject, User $user, ?string $testIds = null, ?string $reason = null): DataObjectClaim
    {
        try {
            $claim = DataObjectClaim::query()->create([
                'data_object_id' => $dataObject->id,
                'user_id' => $user->id,
                'test_ids' => filled($testIds) ? trim($testIds) : null,
                'reason' => filled($reason) ? trim($reason) : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ObjectAlreadyClaimed;
        }

        $this->recordAudit->handle('claim.created', $dataObject, array_filter([
            'test_ids' => $claim->test_ids,
            'reason' => $claim->reason,
        ]), actor: $user);

        return $claim;
    }
}
