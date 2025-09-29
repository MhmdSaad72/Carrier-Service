<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;

class FindOptimalCarrierServicesRequest extends FormRequest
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
            'from_cities' => 'required|array',
            'from_cities.*' => 'required|string',
            'to_cities' => 'required|array',
            'to_cities.*' => 'required|string',
            'columns' => 'nullable|array',
            'is_default' => 'nullable|boolean',
            'shipping_types' => 'nullable|array',
            'shipping_types.*' => 'required|string',
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
