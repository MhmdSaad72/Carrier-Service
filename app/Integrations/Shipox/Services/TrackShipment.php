<?php

declare(strict_types=1);

namespace App\Integrations\Shipox\Services;

use App\Contracts\TrackShipmentInterface;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {

        try {

            $tracking_url = str_replace('{order_number}', $awbNo, $this->config['tracking_url']);
            $url = "{$this->config['base_url']}{$this->config['v']}{$tracking_url}";

            $response = Http::withHeaders($this->headers)->get($url);
            Log::info('SHIPOX TRACKING SHIPMENT RESPONSE: ', [$response->json()]);

            if (!$response->ok()) {
                $order_number = $this->getOrderNumber($awbNo);
                Log::info('SHIPOX ORDER DETAILS: ', ['order_id' => $awbNo, 'order_number' => $order_number]);
                if (is_null($order_number)) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');
                $tracking_url = str_replace('{order_number}', $order_number, $this->config['tracking_url']);

                $url = "{$this->config['base_url']}{$this->config['v']}{$tracking_url}";
                $response = Http::withHeaders($this->headers)->get($url);
                if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');
            }

            $tracking_info = $response->json('data.list');
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_info, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - SHIPOX TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($tracking_info, $awb): array
    {
        return collect($tracking_info)->map(function ($record) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $record['date'],
                'code' => $record['status'],
                'status' => $record['status'],
                'description' => $record['status_desc'],
                'ar_description' => $record['status_desc'],
                'location' => '',
                'comment' => '',
            ];
        })->toArray();;
    }

    protected function getOrderNumber(string $order_id): ?string
    {
        $order_url = str_replace('{id}', $order_id, $this->config['order_details']);
        $url = "{$this->config['base_url']}{$this->config['v']}{$order_url}";
        $response = Http::withHeaders($this->headers)->get($url);
        return $response->json("data.order_number");
    }
}
