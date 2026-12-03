<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataObject extends Model
{
    protected $fillable = [
        'data_type_id',
        'display_name',
        'data',
        'created_by',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function dataType()
    {
        return $this->belongsTo(DataType::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
