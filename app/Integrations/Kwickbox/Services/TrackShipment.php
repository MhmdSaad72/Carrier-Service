<?php

declare(strict_types=1);

namespace App\Integrations\Kwickbox\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            /*API Tracking*/
            $headers = [$this->config['api_key_name'] => $this->config['api_key_val']];
            $url = $this->config['tracking_url'];
            $response = Http::acceptJson()->withHeaders($headers)->post($url, ['Number' => "{$awbNo}"]);
            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($response->json(), $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - KWICKBOX TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        $entries = Arr::get($rawArr, 'trackingEntries', []);
        return collect($entries)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['date'],
                'code' => $value['status'],
                'status' => $value['status'],
                'description' => $value['status'],
                'ar_description' => $value['status'],
                'location' => '',
                'comment' => $value['comments'],
            ];
        })->toArray();
    }
}
