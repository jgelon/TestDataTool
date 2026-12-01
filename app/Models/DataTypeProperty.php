<?php

namespace App\Models;

use App\Enums\StorageType;
use App\Enums\ControlType;
use Illuminate\Database\Eloquent\Model;

class DataTypeProperty extends Model
{
    protected $fillable = [
        'data_type_id',
        'name',
        'display_name',
        'storage_type',
        'control_type',
        'required',
        'searchable',
        'sortable',
        'unique_value',
        'options',
        'sort_order',
    ];

    protected $casts = [
        'required' => 'boolean',
        'searchable' => 'boolean',
        'sortable' => 'boolean',
        'unique_value' => 'boolean',
        'options' => 'array',
        'storage_type' => StorageType::class,
        'control_type' => ControlType::class,
    ];

    public function dataType()
    {
        return $this->belongsTo(DataType::class);
    }
}
