<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Resolvers\CityQryRequestResolver;
use App\Models\Country;
use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;

class QryCitiesValidationRequest extends FormRequest
{
    protected CityQryRequestResolver $qry_resolver;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    public function prepareForValidation(): void
    {
        $data = $this->all();
        $this->qry_resolver = new CityQryRequestResolver($this);
        $this->merge(array_merge($data, $this->qry_resolver->resolve()));
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'carrier_service_id' => 'nullable|integer|exists:carrier_services,id',
            'services_ids' => 'nullable|array',
            'services_ids.*' => 'nullable|integer|exists:carrier_services,id',
            'country_id' => 'nullable|integer|exists:countries,id',
            'country_code' => ['nullable', 'string', 'min:2', 'max:3', function ($attribute, $value, $fail) {
                if (empty(Country::resolveInstance($value))) {
                    $fail("The '{$value}' {$attribute} is invalid");
                }
            }],
            'names' => ['nullable', 'array'],
            'names.*' => ['required', 'string'],
            'pickable' => ['nullable', 'boolean'],
            'is_shipper' => ['nullable', 'boolean'],
            'is_consignee' => ['nullable', 'boolean'],
            'group_by_country' => ['nullable', 'boolean'],
            'exclude_country_id' => ['nullable', 'integer'],
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
