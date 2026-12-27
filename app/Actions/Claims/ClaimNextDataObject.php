<?php

namespace App\Actions\Claims;

use App\Models\DataObject;
use App\Models\DataType;
use App\Models\User;
use App\Support\DataObjectSearch;

/**
 * Claims the first free object that matches a search, in one step, so test runs that work
 * in parallel each get an object of their own.
 */
class ClaimNextDataObject
{
    private const MAX_ATTEMPTS = 25;

    public function __construct(private readonly ClaimDataObject $claimDataObject) {}

    /**
     * @param  array<string, list<string>>  $filters
     * @param  array<string, array{from: string|null, to: string|null}>  $ranges
     * @return DataObject|null null when no free object matches
     *
     * @throws ObjectAlreadyClaimed when others kept claiming every candidate first
     */
    public function handle(DataType $dataType, ?string $term, array $filters, array $ranges, User $user, ?string $testIds = null, ?string $reason = null): ?DataObject
    {
        for ($attempt = 1; ; $attempt++) {
            $dataObject = DataObjectSearch::query($dataType, $term, $filters, $ranges)
                ->whereDoesntHave('claim')
                ->orderBy('id')
                ->first();

            if ($dataObject === null) {
                return null;
            }

            try {
                $this->claimDataObject->handle($dataObject, $user, $testIds, $reason);

                return $dataObject->load('claim');
            } catch (ObjectAlreadyClaimed $exception) {
                if ($attempt === self::MAX_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }
}
