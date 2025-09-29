<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;
use Hypervel\Support\Facades\Log;

class TrackShipmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $requestData = $this->all();
        $attributes = [
            'carrier_service_id' => request()->getAttribute('carrier_service_id'),
            'carrier_service_slug' => request()->getAttribute('carrier_service_slug'),
            'carrier_id' => request()->getAttribute('carrier_id'),
            'carrier' => request()->getAttribute('carrier')
        ];
        $this->merge(array_merge($attributes, $requestData));
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'tracking_numbers' => 'required|array',
            'tracking_numbers.*' => 'required|string|max:100',
            'carrier' => 'required|string|max:50',
            'contract_credentials' => 'nullable|array',
            'carrier_service_id' => 'nullable',
            'carrier_service_slug' => 'nullable',
            'carrier_id' => 'nullable',
            'pickup_id' => 'nullable',
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
