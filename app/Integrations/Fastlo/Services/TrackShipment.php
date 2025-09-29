<?php

declare(strict_types=1);

namespace App\Integrations\Fastlo\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $body = ['request' => ['tracknumber' => $awbNo]];
            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['tracking_url']}";
            $response = Http::acceptJson()
                ->withHeaders($this->headers)
                ->post($url, $body);

            Log::info('FASTLO TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $tracking_events = $response->json('output.tracking_events', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_events, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('FASTLO TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['event_time'],
                'code' => $value['event_status'],
                'status' => $value['event_status'],
                'description' => $value['event_status'],
                'ar_description' => $value['event_status_ar'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
