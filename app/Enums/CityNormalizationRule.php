<?php

declare(strict_types=1);

namespace App\Enums;

enum CityNormalizationRule: string
{
    case TRIM = 'trim';
    case EXACT_MATCH = 'exact_match';
    case REMOVE_QUOTES = 'remove_quotes';
    case NORMALIZE_SPACES = 'normalize_spaces';
    case REMOVE_PREFIXES = 'remove_prefixes';
    case NORMALIZE_ARABIC = 'normalize_arabic';
    case REMOVE_DESCRIPTORS = 'remove_descriptors';

    public function apply(string $value): string
    {
        return match ($this) {
            self::EXACT_MATCH => $value,
            self::TRIM => trim($value),
            self::REMOVE_QUOTES => str_replace(['"', "'", '`'], '', $value),
            self::NORMALIZE_SPACES => preg_replace('/\s+/', ' ', $value),
            self::REMOVE_PREFIXES => $this->removePrefixes($value),
            self::NORMALIZE_ARABIC => $this->normalizeArabic($value),
            self::REMOVE_DESCRIPTORS => $this->removeDescriptors($value),
        };
    }

    private function removePrefixes(string $value): string
    {
        $prefixes = ['al ', 'al-', 'Al ', 'Al-', 'AL', 'ال', 'أل'];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($value, $prefix)) {
                return substr($value, strlen($prefix));
            }
        }
        return $value;
    }

    private function normalizeArabic(string $value): string
    {
        return strtr($value, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي'
        ]);
    }

    private function removeDescriptors(string $value): string
    {
        $descWords = ['province', 'district', 'governorate', 'محافظة', 'مقاطعة', 'منطقة'];
        return trim(str_ireplace($descWords, '', $value));
    }
}
