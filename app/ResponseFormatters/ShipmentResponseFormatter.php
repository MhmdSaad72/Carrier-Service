<?php

declare(strict_types=1);

namespace App\ResponseFormatters;

use Hyperf\Contract\Arrayable;
use Hyperf\Validation\ValidationException;
use Hypervel\Support\Facades\Validator;

class ShipmentResponseFormatter implements Arrayable
{
    /**
     * @throws ValidationException
     */
    public function __construct(
        public bool $success = false,
        public bool $stored = false,
        public ?string $awb = null,
        public ?string $tracking_number = null,
        public ?string $label = null,
        public ?string $pickup_id = null,
        public array $errors = [],
        public ?string $message = null,
        public array $operation_metadata = [],
    ) {
        $this->validateData();
    }

    public static function failure(array $errors = [], ?string $message = null): self
    {
        return new self(
            errors: !empty($errors) ? $errors : (!empty($message) ? [$message] : []),
            message: $message
        );
    }

    public static function success(
        string $awbNo,
        ?string $label,
        ?string $pickup_id = null,
        bool $stored = true,
        array $operation_metadata = [],
    ): self {
        return new self(
            success: true,
            stored: $stored,
            awb: $awbNo,
            tracking_number: $awbNo,
            label: $label,
            pickup_id: $pickup_id,
            operation_metadata: $operation_metadata
        );
    }

    public function toArray(): array
    {
        $label = $this->label ?  route('labels.awb', ['filename' => $this->label]) : null;
        return [
            'success' => $this->success,
            'stored' => $this->stored,
            'awb' => $this->awb,
            'tracking_number' => $this->tracking_number,
            'label' => $label,
            'pickup_id' => $this->pickup_id,
            'shipment_data' => $this->getShipmentData(),
            'message' => $this->message,
            'errors' => $this->errors,
            'operation_metadata' => $this->operation_metadata,
        ];
    }


    /**
     * @throws ValidationException
     */
    private function validateData(): void
    {
        Validator::make($this->toArray(), $this->rules())->validate();
    }

    /**
     * @return array
     */
    private function rules(): array
    {
        $arr = [
            'success' => 'boolean|required',
            'stored' => 'boolean|required',
            'awb' => 'nullable|required_if:success,true',
            'tracking_number' => 'nullable|required_if:success,true',
            'label' => 'nullable|required_if:success,true',
            'pickup_id' => 'nullable',
            'message' => 'nullable|required_if:success,false',
            'errors' => 'nullable',
            'operation_metadata' => 'nullable|array',
        ];
        if (!$this->success) {
            $arr['errors'] = 'required|array|min:1';
        }
        return $arr;
    }

    protected function getShipmentData(): array
    {
        return [
            'carrier_id' => request()->input('carrier_id'),
            'carrier' => request()->input('carrier'),
            'carrier_service_id' => request()->input('carrier_service_id'),
            'delivery_branch_id' => request()->input('delivery_branch_id'),
            'shipper_city' => request()->input('shipper_city'),
            'shipper_city_id' => request()->input('shipper_city_id'),
            'consignee_city' => request()->input('consignee_city'),
            'consignee_city_id' => request()->input('consignee_city_id'),
        ];
    }
}
