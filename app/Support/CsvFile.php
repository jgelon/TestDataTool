<?php

namespace App\Support;

/**
 * Small helpers for reading CSV files: a record can span several lines when a field is
 * quoted, so a file is read record by record and a position is a byte offset.
 */
class CsvFile
{
    /**
     * Picks the separator that occurs most in the first line: comma, semicolon (Excel in
     * many European languages), tab or pipe.
     */
    public static function detectDelimiter(string $firstLine): string
    {
        $best = ',';
        $bestCount = 0;

        foreach ([',', ';', "\t", '|'] as $candidate) {
            $count = substr_count($firstLine, $candidate);

            if ($count > $bestCount) {
                $best = $candidate;
                $bestCount = $count;
            }
        }

        return $best;
    }

    /**
     * The contents as UTF-8 without a byte order mark. Files saved by Excel are often Windows-1252.
     */
    public static function normalize(string $contents): string
    {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return $contents;
    }

    /**
     * The next record, or null at the end of the file.
     *
     * @param  resource  $handle
     * @return list<string|null>|null
     */
    public static function read($handle, string $delimiter): ?array
    {
        $record = fgetcsv($handle, null, $delimiter, '"', '');

        return $record === false ? null : $record;
    }

    /**
     * A blank line, or a line with only empty fields.
     *
     * @param  list<string|null>  $record
     */
    public static function isBlank(array $record): bool
    {
        foreach ($record as $field) {
            if ($field !== null && trim($field) !== '') {
                return false;
            }
        }

        return true;
    }
}
