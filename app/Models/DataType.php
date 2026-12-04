<?php

namespace App\Models;

use App\Models\DataObject;
use App\Models\DataTypeProperty;
use Illuminate\Database\Eloquent\Model;

class DataType extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function properties()
    {
        return $this->hasMany(DataTypeProperty::class)
            ->orderBy('sort_order');
    }

    public function objects()
    {
        return $this->hasMany(DataObject::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
