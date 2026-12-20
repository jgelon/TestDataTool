<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tester's claim on a data object: while it exists the object stays out of the
 * search results, so nobody else uses the same test data.
 */
class DataObjectClaim extends Model
{
    protected $fillable = [
        'data_object_id',
        'user_id',
        'test_ids',
        'reason',
        'release_requested_at',
    ];

    protected function casts(): array
    {
        return [
            'release_requested_at' => 'datetime',
        ];
    }

    /**
     * The moment another "ask to unclaim" email may be sent, or null when that can be done now.
     */
    public function releaseRequestAvailableAt(): ?CarbonInterface
    {
        $hours = max(0, (int) config('limits.release_request_cooldown_hours'));

        if ($this->release_requested_at === null || $hours === 0) {
            return null;
        }

        $availableAt = $this->release_requested_at->copy()->addHours($hours);

        return $availableAt->isFuture() ? $availableAt : null;
    }


    /**
     * @return BelongsTo<DataObject, $this>
     */
    public function dataObject(): BelongsTo
    {
        return $this->belongsTo(DataObject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
