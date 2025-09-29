<?php

declare(strict_types=1);

namespace App\ResponseFormatters;

use App\Models\CarrierService;
use Carbon\Carbon;
use Hyperf\Contract\Arrayable;
use Hyperf\Validation\ValidationException;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Validator;

class TrackingResponseFormatter implements Arrayable
{
    /**
     * @throws ValidationException
     */
    public function __construct(
        protected null|int|string|CarrierService $carrier_service = null,
        public bool $success = false,
        protected bool $status = false,
        protected ?string $tracking_number = null,
        protected ?string $awb = null,
        protected array  $tracking_records = [],
        protected ?string $message = null,
        protected array $errors = [],
        protected null|string $shipping_carrier = null,
        protected array $operation_metadata = []
    ) {
        $this->validateResponseData();
        $this->tracking_records = collect($this->tracking_records)->sortByDesc('time')->values()->all();
        $this->carrier_service = $this->carrier_service instanceof  CarrierService
            ? $this->carrier_service
            : CarrierService::resolveInstance($carrier_service);
    }

    public static function failure(
        null|int|string|CarrierService $carrier_service,
        string $message,
        array $errors = [],
        array $operation_metadata = [],
    ): self {
        return new self(
            carrier_service: $carrier_service,
            message: $message,
            errors: !empty($errors) ? $errors : [$message],
            operation_metadata: $operation_metadata
        );
    }

    public static function success(
        null|int|string|CarrierService $carrier_service,
        string $awbNo,
        array $trackingRecords = [],
        array $operation_metadata = []
    ): self {
        return new self(
            success: true,
            status: true,
            carrier_service: $carrier_service,
            tracking_number: $awbNo,
            tracking_records: $trackingRecords,
            operation_metadata: $operation_metadata
        );
    }

    public function toArray(): array
    {
        $lastCode = data_get($this->tracking_records, '0.code', NULL);
        $parcelStatus = $this->determineParcelStatus($lastCode);
        return [
            'success' => $this->success,
            'status' => $this->status,
            'shipping_carrier' => $this->carrier_service?->carrier?->carrier,
            'shipping_service' => $this->carrier_service?->label_en ?? $this->carrier_service?->label_ar,
            'logo' => $this->carrier_service?->logo,
            'awb' => $this->tracking_number,
            'tracking_number' => $this->tracking_number,
            'tracking_records' => $this->tracking_records ?? [],
            'description' => Arr::get($this->tracking_records, '0.description', 'NO STATUS'),
            'ar_description' => Arr::get($this->tracking_records, '0.ar_description', 'لا يوجد حالة تتبع'),
            'last_status' => Arr::get($this->tracking_records, '0.status', NULL),
            'last_code' => $lastCode,
            'current_location' => Arr::get($this->tracking_records, '0.location', NULL),
            'last_updated' => Arr::get($this->tracking_records, '0.time', Carbon::now()->format('Y-m-d H:i:s')),
            'is_delivered' => Arr::get($parcelStatus, 'is_delivered', false),
            'bolesa_status' => Arr::get($parcelStatus, 'bolesa_status', null),
            'bolesa_status_code' => Arr::get($parcelStatus, 'bolesa_status_code', null),
            'operation_metadata' => $this->operation_metadata,
            'message' => $this->message,
            'errors' => $this->errors ?? [],
        ];
    }


    /**
     * @throws ValidationException
     */
    private function validateResponseData(): void
    {
        Validator::make($this->toArray(), $this->rules())->validate();
    }

    /**
     * @return array
     */
    private function rules(): array
    {
        return [
            'success' => 'boolean|required',
            'status' => 'boolean|required',
            'shipping_service' => 'required',
            'tracking_number' => 'nullable|required_if:success,true',
            'message' => 'nullable|required_if:success,false',
            'errors' => !$this->success ? 'required|array|min:1' : 'nullable|array'
        ];
    }
    /**
     * @param $status
     * @param $isDelivered
     * @param $inReturn
     * @param $isReturned
     * @return string
     */
    public function mapStatusToStandard($status, $isDelivered, $inReturn, $isReturned): string
    {
        if ($isDelivered) return 'DELIVERED';
        if ($isReturned) return 'RETURNED';
        if ($inReturn) return 'DELIVERY FAILURE';
        return  $this->carrier_service?->mapStatus($status);
    }

    protected function determineParcelStatus($status): array
    {
        if (empty($this->tracking_records)) {
            $isDelivered = false;
            $bolesa_status = 'NO STATUS';
        } else {
            [$inReturn, $isReturned, $isDelivered] =  $this->analyzeTrackingHistory();
            $bolesa_status = $this->mapStatusToStandard($status, $isDelivered, $inReturn, $isReturned);
        }
        return [
            "is_delivered" => $isDelivered,
            "bolesa_status" => __("tracking_status.bolesa_mapping_status.{$bolesa_status}"),
            "bolesa_status_code" => $bolesa_status
        ];
    }

    protected function analyzeTrackingHistory(): array
    {
        $inReturn = $isReturned = $isDelivered = false;
        foreach ($this->tracking_records as  $record) {
            $status =   $this->carrier_service?->mapStatus($record['status']);
            if ($status == 'DELIVERED') $isDelivered = true;
            if ($status == 'RETURNED') $isReturned = true;
            if ($status == 'DELIVERY FAILURE') $inReturn = true;
        }
        return [$inReturn, $isReturned, $isDelivered];
    }
}
