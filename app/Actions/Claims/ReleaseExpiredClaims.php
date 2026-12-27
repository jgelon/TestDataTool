<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObjectClaim;

/**
 * Releases claims older than CLAIM_EXPIRY_HOURS, so forgotten claims do not keep test data locked.
 */
class ReleaseExpiredClaims
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function handle(): int
    {
        $hours = (int) config('claims.expiry_hours');

        if ($hours <= 0) {
            return 0;
        }

        $released = 0;

        DataObjectClaim::query()
            ->where('created_at', '<=', now()->subHours($hours))
            ->with(['dataObject', 'user'])
            ->eachById(function (DataObjectClaim $claim) use (&$released): void {
                // Another request may have released it in the meantime; only one writes the audit line.
                if (DataObjectClaim::query()->whereKey($claim->id)->delete() === 0) {
                    return;
                }

                $released++;

                $this->recordAudit->handle('claim.expired', $claim->dataObject, [
                    'claimed_by' => $claim->user?->name.' ('.$claim->user?->email.')',
                ], system: true);
            });

        return $released;
    }
}
