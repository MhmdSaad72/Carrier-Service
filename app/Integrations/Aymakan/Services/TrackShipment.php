<?php

declare(strict_types=1);

namespace App\Integrations\Aymakan\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $tracking_url = str_replace('{trackingIds}', $awbNo, $this->config['tracking_url']);
            $url = "{$this->config['base_url']}{$this->config['v']}{$tracking_url}";

            $response = Http::withHeaders($this->headers)->get($url);
            Log::info('AYMAKAN TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $shipments = $response->json('data.shipments');
            $tracking_info = $shipments[0]['tracking_info'];
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_info, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('AYMAKAN TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['created_at'],
                'code' => $value['status_code'],
                'status' => $value['status_code'],
                'description' => $value['description'],
                'ar_description' => $value['description_ar'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
