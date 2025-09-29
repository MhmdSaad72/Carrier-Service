<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;

class CarrierCityPairRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'from_city' => 'required|string',
            'to_city' => 'required|string',
            'carrier' => 'required_without:carrier_service_slug|string',
            'carrier_service_slug' => 'required_without:carrier|string'
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
