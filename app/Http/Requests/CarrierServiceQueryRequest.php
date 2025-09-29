<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;
use Hypervel\Support\Facades\Log;

class CarrierServiceQueryRequest extends FormRequest
{

    protected static array $serviceAliases = [
        'aramex_dom_dry_stddlv_stdwt' => ['aramex_salla', 'aramex_cold', 'aramex'],
        'smsa_dom_cold_stddlv_stdwt' => ['smsa_cold'],
        'smsa_dom_dry_stddlv_stdwt' => ['smsa_salla'],
        'smsa_dom_dry_stddlv_hvywt' => ['smsa_pallet'],
        'smsa_dom_dry_r2r' => ['smsa_r2r'],
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $carrierInput = $this->input('carrier');
        if ($carrierInput) {
            foreach (self::$serviceAliases as $key => $aliases) {
                if (in_array($carrierInput, $aliases, true)) {
                    $this->merge(['slugs' => [$key], 'carrier' => null, 'is_default' => null]);
                    break;
                }
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:carrier_services,id'],
            'slugs' => ['nullable', 'array'],
            'slugs.*' => ['required', 'string'],
            'name' => ['nullable', 'string'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['required', 'integer'],
            'is_default' => ['nullable', 'boolean'],
            'is_international' => ['nullable', 'boolean'],
            'cod_available' => ['nullable', 'boolean'],
            'coverage_type' => ['nullable', 'string'],
            'is_shipping_service' => ['nullable', 'boolean'],
            'is_return_service' => ['nullable', 'boolean'],
            'is_return_available' => ['nullable', 'boolean'],
            'carrier' => ['nullable', 'string'],
            'with_carriers' => ['nullable', 'boolean'],
            'with_branches' => ['nullable', 'boolean'],
            'operator' => ['nullable', 'string', 'in:or,and'],
            'columns' => ['nullable', 'array'],
            'columns.*' => ['required', 'string'],
            'dry' => 'nullable|boolean',
            'cold' => 'nullable|boolean',
            'heavy' => 'nullable|boolean',
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
