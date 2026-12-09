<?php

namespace App\Enums;

/**
 * What a personal access token may do. A token never gives more than its
 * owner is allowed: the owner's permissions always apply on top of the scope.
 */
enum TokenScope: string
{
    case Read = 'read';
    case Write = 'write';

    public function label(): string
    {
        return match ($this) {
            self::Read => __('Read only'),
            self::Write => __('Read and write'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Read => __('Can search and read data, but not create, change or delete anything.'),
            self::Write => __('Can also create and change data, as far as your own permissions allow.'),
        };
    }
}
