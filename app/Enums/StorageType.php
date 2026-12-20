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
            self::STRING => __('Text'),
            self::TEXT => __('Long text'),
            self::INTEGER => __('Integer'),
            self::DECIMAL => __('Decimal'),
            self::BOOLEAN => __('Yes/No'),
            self::DATE => __('Date'),
            self::DATETIME => __('DateTime'),
        };
    }
}