<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\PhoneNumberService;
use Hyperf\Validation\Contract\Rule;

class PhoneValidator implements Rule
{
    protected $country_details;
    protected $countryCode;

    public function __construct(?string $countryCode = null)
    {
        $this->countryCode = strtoupper($countryCode ?? config("phone_config.country_code"));
        $this->country_details = config("phone_config.available_countries.{$this->countryCode}");
    }

    public function passes(string $attribute, mixed $value): bool
    {
        $minLength = $this->country_details['min_length'];
        $maxLength = $this->country_details['max_length'];
        $startPoint = $this->country_details['start_point'];
        $value = strval($value);

        if (strlen($value) !== $minLength && strlen($value) !== $maxLength) {
            return false;
        }

        if (strlen($value) === $minLength) {
            if ($value[0] != $this->country_details['start_point']) {
                return false;
            }
        }
        if (strlen($value) === $maxLength) {
            if (PhoneNumberService::preparePhone($value)[0] != $startPoint) {
                return false;
            }
        }
        return true;
    }

    public function message(): array|string
    {
        $minLength = $this->country_details['min_length'];
        $maxLength = $this->country_details['max_length'];
        $startPoint = $this->country_details['start_point'];
        return [
            'string' => 'The phone number must be a string.',
            'min' => "The phone number must be at least {$minLength} digits for {$this->countryCode}.",
            'max' => "The phone number must not exceed {$maxLength} digits for {$this->countryCode}.",
            'start' => "The phone number must start with {$startPoint} for {$this->countryCode}.",
            'invalid' => "The phone number format is invalid for {$this->countryCode}."
        ];
    }
}
