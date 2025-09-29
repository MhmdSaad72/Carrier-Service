<?php

declare(strict_types=1);

namespace App\Integrations\Naqel\Services;

use App\Contracts\TrackShipmentInterface;
use App\Integrations\Naqel\Traits\NaqelTrait;
use App\Models\CarrierService;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Traits\CarrierRequestTrait;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    use NaqelTrait, CarrierRequestTrait;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
    }

    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $requestBody = [
                'ClientInfo' => $this->initClientInfo($params, 'track'),
                'WaybillNo' => $awbNo,
            ];

            $response = $this->client->TraceByWaybillNo($requestBody);
            $trackingResponse = data_get($response?->TraceByWaybillNoResult, 'Tracking', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($trackingResponse, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - NAQEL TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        $records = (array)$rawArr;
        $records = Arr::isList($records) ? $records : [$records];
        return collect($records)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => data_get($value, 'Date'),
                'code' => data_get($value, 'ActivityCode'),
                'status' => data_get($value, 'ActivityCode'),
                'description' => data_get($value, 'Activity'),
                'ar_description' => data_get($value, 'ArabicActivity'),
                'location' => '',
                'comment' => '',
            ];
        })->sortByDesc('time')->toArray();
    }
}
