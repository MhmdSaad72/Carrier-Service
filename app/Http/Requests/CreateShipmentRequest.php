<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Traits\CarrierResolutionTrait;
use App\Http\Requests\Traits\CityResolutionTrait;
use App\Http\Requests\Traits\WeightResolutionTrait;
use App\Models\CarrierService;
use Hyperf\Contract\ValidatorInterface;
use Hyperf\Validation\ValidationException;
use Hypervel\Foundation\Http\FormRequest;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;
use Psr\Container\ContainerInterface;

class CreateShipmentRequest extends FormRequest
{
    use CityResolutionTrait, CarrierResolutionTrait, WeightResolutionTrait;
    protected ?CarrierService $service;

    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);
        $this->service = $this->getAttribute('carrier_service');
    }
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();
        $data['shipping_company'] = $data['carrier'] = $this->input('shipping_company') ?? $this->input('carrier') ?? $this->getAttribute('carrier');
        $this->resolveCityData($data);
        $data['awb_reference'] = $this->input('awb_reference', sprintf('%s-%d', Str::random(8), strtotime(date('Y-m-d H:i:s'))));
        $this->resolvePairingStatus($data);
        $this->resolveCarrierIds($data);
        $this->resolveWeight($data);
        $data['description'] = $this->input('description') ?? $this->parseItemsAsString($this->input('items', []));
        $this->merge(array_merge($data, [
            'price' => $this->input('payment_type') == 'cod' ? $this->input('price') : 0,
            'shipper_country_code' => $this->input('shipper_country_code', 'SA'),
            'consignee_country_code' => $this->input('consignee_country_code', 'SA'),
            'number_of_pieces' => (int) $this->input('number_of_pieces', 1),
            'cod_available' => $this?->service?->cod_available,
            'shipment_direction' => $this->input('shipment_direction', 'shipment')
        ]));

        Log::info('Create Shipment Request After Prepared Data: ', $this->all());
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $maxPermittedWeight = $this->service?->weight?->max_permitted_weight;
        $maxParcelsCount =  $this->service?->weight?->max_parcels_count ? ['max:' . $this->service?->weight?->max_parcels_count] : [];
        $shipmentDirection = $this->service?->is_return_available ? 'shipment,return' : 'shipment';
        return [
            'payment_type' => ['required', 'string', 'in:cod,cc'],
            'price' => ['required', 'numeric', 'max:15000'],
            'shipper_name' => ['required', 'string'],
            'shipper_company_name' => ['required', 'string'],
            'shipper_address_line_1' => ['required', 'string', 'min:5'],
            'shipper_line_2' => ['nullable', 'string'],
            'shipper_city' => ['required', 'string'],
            'shipper_city_id' => ['nullable', 'integer'],
            'shipper_country_code' => ['required', 'string', 'min:2', 'max:3'],
            'shipper_phone' => ['required'],
            'shipper_sa_short_address' => ['nullable', 'sometimes', 'string', 'size:8'],
            'shipper_additional_info' => ['nullable', 'sometimes', 'array'],
            'shipper_latitude' => ['nullable'],
            'shipper_longitude' => ['nullable'],
            'shipper_post_code' => ['nullable'],
            'shipper_district' => ['nullable'],

            'consignee_name' => ['required', 'string'],
            'consignee_address_line_1' => ['required', 'string', 'min:5'],
            'consignee_line_2' => ['nullable', 'string', 'max:100'],
            'consignee_city' => ['required', 'string'],
            'consignee_city_id' => ['nullable', 'integer'],
            'consignee_country_code' => ['required', 'string', 'min:2', 'max:3'],
            'consignee_sa_short_address' => ['nullable', 'sometimes', 'string', 'size:8'],
            'consignee_phone' => ['required'],
            'consignee_company_name' => ['nullable', 'string'],
            'consignee_email' => ['nullable', 'string'],
            'consignee_latitude' => ['nullable'],
            'consignee_longitude' => ['nullable'],

            'deliver_to' => ['nullable', 'string'],

            'drop_off_branch_id' => ['nullable'],
            'delivery_branch_id' => ['nullable'],

            'description' => ['required', 'string'],
            'shipped_items' => ['nullable', 'array'],
            'items' => ['nullable', 'sometimes', 'array'],
            'store_name' => ['required', 'string'],
            'order_number' => ['required'],
            'shipping_company' => ['nullable', 'string'],
            'carrier_id' => ['nullable', 'integer'],

            'pickup' => ['nullable', 'string'],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:' . $maxPermittedWeight],
            'number_of_pieces' => array_merge(['required', 'numeric', 'integer', 'min:1'], $maxParcelsCount),
            'parcels' => ['nullable', 'sometimes'],
            'shipment_id' => ['nullable'],
            'carrier_service_id' => ['nullable', 'integer'],
            'carrier_service_slug' => ['nullable', 'string'],
            'servicable_area_id' => ['nullable'],
            'awb_reference' => ['required'],
            'shipper_email' => ['required', 'email'],
            'is_pairable' => ['required', 'boolean', 'accepted'],
            'contract_credentials' => ['nullable', 'array'],
            'cod_available' => $this->input('payment_type') == 'cod' ? ['accepted', 'boolean'] : ['nullable', 'boolean'],
            'shipment_direction' => ['required', 'in:' . $shipmentDirection]
        ];
    }

    public function messages(): array
    {
        return [
            'is_pairable.accepted' => 'المدينة المرسل منها و المدينة المرسل إليها غير متوافقتان مع شركة الشحن المختارة',
            'shipper_city.required' => 'تعذر تحديد مدينة الشحن الصحيحة بناءً على شركة الشحن المحددة.',
            'consignee_city.required' => 'تعذر تحديد مدينة المستلم الصحيحة بناءً على شركة الشحن المحددة.',
            'shipment_direction.in' => 'نوع الشحن المحدد غير مدعوم من قبل شركة الشحن المختارة. يرجى اختيار نوع شحنة مناسب .',
        ];
    }

    protected function failedValidation(ValidatorInterface $validator)
    {
        throw new ValidationException($validator, response(['success' => false, 'errors' => $validator->errors()]));
    }
}
