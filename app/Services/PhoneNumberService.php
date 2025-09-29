<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Country;
use App\Rules\PhoneValidator;
use Hypervel\Support\Str;

class PhoneNumberService
{

    public static function detectCountryISOFromStr(string $country): string
    {
        $country = strtoupper($country);
        return match (true) {
            Str::contains($country, ['SAUDIA', 'KSA', 'SAUDI ARABIA', 'السعودية', '+966', '00966']) || $country == 'SA' => 'SA',
            Str::contains($country, ['KUWAIT', 'KW', 'KUWAITI', 'كويت', '+965', '00965']) || $country == 'KW' => 'KW',
            Str::contains($country, ['QATAR', 'QATAR', 'قطر', '+974', '00974']) || $country == 'QA' => 'QA',
            Str::contains($country, ['OMAN', 'OM', 'OMANI', 'عمان', '+968', '00968']) || $country == 'OM' => 'OM',
            Str::contains($country, ['EGYPT', 'EGY', 'EGYPTI', 'مصر', '+20', '0020']) || $country == 'EG' => 'EG',
            Str::contains($country, ['Bahrain', 'BH', 'BAHRAIN', 'البحرين', '+973', '00973']) || $country == 'BH' => 'BH',
            Str::contains($country, ['JORDAN', 'JO', 'JORDANI', 'الاردن', '+962', '00962']) || $country == 'JO' => 'JO',
            Str::contains($country, ['UNITED ARAB EMIRATES', 'UAE', 'الامارات', 'AE', '+971', '00971']) || $country == 'AE' => 'AE',
            default => config('phone_config.country_code')
        };
    }
    /**
     * Formats a phone number by adding the country code to it
     *
     * @param string $phoneNumber
     * @return string
     */
    public static function format(string $phone, ?string $countryCode = null)
    {
        $countryDetails = self::getCountryDetails($countryCode);
        $phone = self::preparePhone($phone, $countryCode);
        return "{$countryDetails['letter_code']}{$phone}";
    }

    /**
     * Prepares a phone number by applying country-specific rules.
     *
     * @param string $phone
     * @param string|null $countryCode
     * @return string
     */
    public static function preparePhone(?string $phone, ?string $countryCode = null): string
    {
        if (empty($phone)) return '';
        $phone = trim(str_replace('+', '',  str_replace(' ', '', $phone)));

        $countryDetails = self::getCountryDetails($countryCode);
        foreach ($countryDetails['prefixes'] as  $key => $value) {
            if (Str::startsWith($phone, $key)) return $value . substr($phone, strlen("{$key}"));
        }

        return $phone;
    }

    /**
     * Generates validation rules for phone numbers.
     *
     * @param array $attributes
     * @param string|null $countryCode
     * @return array
     */
    public static function validate(array $attributes, mixed $country = null): array
    {
        $countryCode = (empty($country)) ? config('phone_config.country_code') : Country::resolveInstance($country)?->iso_2;
        if (empty($countryCode)) return throw new \Exception('Country undeifined to validate phone number');
        $length = self::getCountryDetails($countryCode)['min_length'];
        return array_merge(['numeric', "digits:{$length}", new PhoneValidator($countryCode)], $attributes);
    }

    /**
     * Removes country-specific prefixes from a phone number.
     *
     * @param string $phoneNumber
     * @return string
     */
    public static function set(string $phone, ?string $countryCode = null)
    {
        return self::preparePhone($phone, $countryCode);
    }

    /**
     *
     * @param string $phoneNumber
     * @return string
     */
    public static function get(string $phone, ?string $countryCode = null)
    {
        $code = self::getCountryDetails($countryCode)['number_code'];
        return "{$code}" . self::preparePhone($phone, $countryCode);
    }

    /**
     * Retrieves country details based on the provided country code.
     *
     * @param string|null $countryCode
     * @return array
     */
    private static function getCountryDetails(?string $countryCode = null): array
    {
        $config = config('phone_config');
        $countryCode = is_null($countryCode) ? strtoupper($config['country_code']) : strtoupper($countryCode);
        return $config['available_countries'][$countryCode];
    }

    public static function getCountryCode(?string $countryCode = null): string
    {
        $countryCode = $countryCode ?? config('phone_config.country_code'); // override country_code
        if ($countryCode && in_array(strtoupper($countryCode), self::countriesCodes())) return strtoupper($countryCode);
        return config('phone_config.country_code');
    }

    public static function countriesCodes(?string $type = null): array
    {
        $allKeys = array_keys(config('phone_config.available_countries'));
        if (is_null($type)) return  $allKeys;
        if ($type == 'shipper') return [config('phone_config.country_code')];
        return array_diff_key($allKeys, config('phone_config.country_code'));
    }
}
