<?php

declare(strict_types=1);

namespace App\Services;

class CsvLoader
{
    public static function fromPath(string $path): array
    {
        if (!file_exists($path)) return [];

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_map('str_getcsv', array_slice($lines, 1));
    }
}
