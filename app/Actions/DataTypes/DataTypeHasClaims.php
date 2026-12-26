<?php

namespace App\Actions\DataTypes;

use RuntimeException;

class DataTypeHasClaims extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('This data type has claimed objects. Unclaim them first.'));
    }
}
