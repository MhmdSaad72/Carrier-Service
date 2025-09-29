<?php

declare(strict_types=1);

namespace App\Integrations\Flow_Express\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Carbon\Carbon;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {

            $tracking_url = str_replace('{tracking_number}', $awbNo, $this->config['tracking_url']);
            $url = $this->buildUrl($tracking_url);

            $response = Http::withHeaders($this->headers)
                ->get($url);

            Log::info('FLOW EXPRESS TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $tracking_events = $response->json('events', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_events, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('FLOW EXPRESS TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => Carbon::createFromTimestampMs($value['event_time'])->format('Y-m-d H:i:s'),
                'code' => firstKeyValue($value, ['type', 'customer_update']),
                'status' => firstKeyValue($value, ['type', 'customer_update']),
                'description' => firstKeyValue($value, ['type', 'customer_update']),
                'ar_description' => firstKeyValue($value, ['type', 'customer_update']),
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
