<?php

namespace App\Actions\Claims;

use App\Actions\Audit\RecordAudit;
use App\Models\DataObjectClaim;
use App\Models\User;
use Carbon\CarbonInterface;

class ReleaseClaimsInBulk
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * Removes every claim, or only the ones made before $before (for instance after a
     * reset of a test environment). One audit line covers the whole batch.
     *
     * @return int the number of claims removed
     */
    public function handle(User $releasedBy, ?CarbonInterface $before = null): int
    {
        $count = DataObjectClaim::query()
            ->when($before !== null, fn ($query) => $query->where('created_at', '<', $before))
            ->delete();

        if ($count > 0) {
            $this->recordAudit->handle('claim.bulk_released', properties: [
                'count' => $count,
                'before' => $before?->toDateTimeString() ?? 'all',
            ], actor: $releasedBy);
        }

        return $count;
    }
}
