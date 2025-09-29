<?php

declare(strict_types=1);

namespace App\Integrations\Artz\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $url = $this->buildUrl("/guests/{$this->config["company-id"]}/packages/tracking?barcode={$awbNo}");
            $response = Http::acceptJson()->get($url);
            Log::info('ARTZ TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $tracking_events = $response->json('deliveryRoute', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_events, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - ARTZ TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['deliveryDate'],
                'code' => $value['typeKey'],
                'status' => $value['typeKey'],
                'description' => $value['name'],
                'ar_description' => $value['arabicName'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
