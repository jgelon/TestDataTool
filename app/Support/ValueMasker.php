<?php

namespace App\Support;

use App\Enums\StorageType;

/**
 * Partially obfuscates stored values so search results can be listed without
 * revealing them. Masking happens on the server; the original value must never
 * be sent to the browser until a claim has been approved.
 */
class ValueMasker
{
    public const MASK = '•';

    /** Never reveal more than this many characters of a value. */
    private const MAX_VISIBLE = 4;

    /** Cap the number of mask characters so the real length is not exposed. */
    private const MAX_MASK_LENGTH = 6;

    /**
     * Returns the masked representation, or null when there is nothing to show.
     */
    public static function mask(mixed $value, ?StorageType $type = null): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value) || is_array($value) || $type === StorageType::BOOLEAN) {
            return str_repeat(self::MASK, 4);
        }

        $string = trim((string) $value);

        if ($string === '') {
            return null;
        }

        if (
            in_array($type, [StorageType::DATE, StorageType::DATETIME], true)
            && preg_match('/^(\d{4})-\d{2}-\d{2}([T ]\d{2}:\d{2}(?::\d{2})?)?/', $string, $matches)
        ) {
            return $matches[1].'-'.str_repeat(self::MASK, 2).'-'.str_repeat(self::MASK, 2)
                .(isset($matches[2]) ? ' '.str_repeat(self::MASK, 2).':'.str_repeat(self::MASK, 2) : '');
        }

        return self::maskText($string);
    }

    private static function maskText(string $text): string
    {
        $characters = mb_str_split($text);
        $length = count($characters);

        // Reveal roughly a quarter of the value, split over its start and end.
        $visible = min(self::MAX_VISIBLE, intdiv($length, 4));
        $head = (int) ceil($visible / 2);
        $tail = $visible - $head;
        $hidden = min($length - $visible, self::MAX_MASK_LENGTH);

        return implode('', array_slice($characters, 0, $head))
            .str_repeat(self::MASK, $hidden)
            .($tail > 0 ? implode('', array_slice($characters, -$tail)) : '');
    }
}
