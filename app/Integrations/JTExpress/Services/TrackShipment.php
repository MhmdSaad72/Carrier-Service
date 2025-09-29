<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $params = [
                'bizContent' => json_encode([
                    "billCodes"      => $awbNo
                ])
            ];
            $response = $this->executePostRequest($this->getTrackingUrl(), $params);
            $result = json_decode($response, true);

            Log::info('JTEXPRESS TRACKING SHIPMENT RESPONSE: ', [$result]);

            if (isset($result['code']) && $result['code'] != 1) {
                throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');
            }

            $tracking_info = Arr::get($result, 'data.0.details', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_info, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - JTEXPRESS TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($tracking_info, $awb): array
    {
        return collect($tracking_info)->map(function ($record) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $record['scanTime'],
                'code' => $record['scanType'],
                'status' => $record['scanType'],
                'description' => $record['desc'],
                'ar_description' => '',
                'location' => $record['scanNetworkCity'],
                'comment' => '',
            ];
        })->toArray();
    }
}
