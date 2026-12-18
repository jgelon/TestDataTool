<?php

namespace App\Actions\Claims;

use App\Models\DataObject;
use App\Models\User;

/**
 * Claims several objects at once with the same test IDs and reason. Objects that somebody
 * claimed in the meantime are skipped. Every claim gets its own audit line, like a single claim.
 */
class ClaimDataObjects
{
    public function __construct(private readonly ClaimDataObject $claimDataObject) {}

    /**
     * @param  list<int>  $ids
     * @return array{claimed: int, skipped: int}
     */
    public function handle(array $ids, User $user, ?string $testIds = null, ?string $reason = null): array
    {
        $claimed = 0;
        $skipped = 0;

        DataObject::query()->whereKey($ids)->each(function (DataObject $object) use ($user, $testIds, $reason, &$claimed, &$skipped): void {
            try {
                $this->claimDataObject->handle($object, $user, $testIds, $reason);
                $claimed++;
            } catch (ObjectAlreadyClaimed) {
                $skipped++;
            }
        });

        return ['claimed' => $claimed, 'skipped' => $skipped];
    }
}
