<?php

namespace App\Enums;

enum StorageType: string
{
    case STRING = 'string';
    case TEXT = 'text';
    case INTEGER = 'integer';
    case DECIMAL = 'decimal';
    case BOOLEAN = 'boolean';
    case DATE = 'date';
    case DATETIME = 'datetime';

    public function label(): string
    {
        return match ($this) {
            self::STRING => 'Text',
            self::TEXT => 'Long text',
            self::INTEGER => 'Integer',
            self::DECIMAL => 'Decimal',
            self::BOOLEAN => 'Yes/No',
            self::DATE => 'Date',
            self::DATETIME => 'DateTime',
        };
    }
}