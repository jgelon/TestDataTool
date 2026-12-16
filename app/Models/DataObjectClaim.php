<?php

namespace App\Models;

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
    ];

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
