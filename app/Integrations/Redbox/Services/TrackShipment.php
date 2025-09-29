<?php

declare(strict_types=1);

namespace App\Integrations\Redbox\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $url = $this->trackShipmentUrl($awbNo);
            $response = Http::acceptJson()->withHeaders($this->headers)->get($url);
            Log::info('REDBOX TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $tracking_events = $response->json('activities', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_events, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - REDBOX TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['timestamp'],
                'code' => $value['status'],
                'status' => $value['status'],
                'description' => $value['description'],
                'ar_description' => $value['description'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
