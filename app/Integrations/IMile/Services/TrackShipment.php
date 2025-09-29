<?php

declare(strict_types=1);

namespace App\Integrations\IMile\Services;

use App\Contracts\TrackShipmentInterface;
use App\Integrations\IMile\Traits\AuthenticatesWithImile;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Services\HttpClient;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    use AuthenticatesWithImile;
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $body = [
                'customerId' => data_get($this->config, 'credentials.customerId'),
                'sign' => data_get($this->config, 'credentials.sign'),
                'accessToken' => $this->fetchAccessToken(),
                'signMethod' => data_get($this->config, 'credentials.signMethod'),
                'format' => data_get($this->config, 'credentials.format'),
                'version' => data_get($this->config, 'credentials.version'),
                'timestamp' => now()->timestamp,
                'timeZone' => data_get($this->config, 'credentials.timeZone'),
                "param" => [
                    "orderType" => "1",
                    "orderNo" => $awbNo,
                    "language" => "2"
                ]
            ];
            $url = $this->buildUrl($this->config['tracking_url']);
            $response = HttpClient::new()->post($url, $body);
            $result = $response->getJson();
            Log::info('IMILE TRACKING RESPONSE: ', [$result]);

            if ($response->failed()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $tracking_events = data_get($result, 'data.locus', []);
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_events, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('IMILE TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return collect($rawArr)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['latestStatusTime'],
                'code' => $value['latestStatus'],
                'status' => $value['latestStatus'],
                'description' => $value['locusDetailed'],
                'ar_description' => $value['locusDetailed'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
