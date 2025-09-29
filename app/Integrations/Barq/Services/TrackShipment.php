<?php

declare(strict_types=1);

namespace App\Integrations\Barq\Services;

use App\Contracts\TrackShipmentInterface;
use App\Models\CarrierService;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
    }

    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            /*Get The Latest Order Details*/
            $order_details_path = str_replace('{order_id}', $awbNo, $this->config['order_details']);
            $order_details_url = "{$this->config['base_url']}{$this->config['v']}{$order_details_path}";
            $details_req = Http::withHeaders($this->headers)->get($order_details_url);
            $details = $details_req->json();
            if (empty($details['courier'])) {
                $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($details, $awbNo);
                $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords, $details);
                #Check Current Location - Live Tracking
            } else {
                $tracking_url = str_replace('{order_id}', $awbNo, $this->config['tracking_url']);
                $url = "{$this->config['base_url']}{$this->config['v']}{$tracking_url}";

                $response = Http::withHeaders($this->headers)->get($url);
                Log::info('BARQ TRACKING SHIPMENT RESPONSE: ', $response->json());

                if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

                $tracking_info = array_merge($details, $response->json('coordinates'));
                $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_info, $awbNo, true);
                $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords, $details);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - BARQ TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage(), $details);
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($tracking_info, $awb, $live = false): array
    {
        if (!$live) {
            return [[
                'awb' => $awb,
                'time' => $tracking_info['updated_at'],
                'code' => $tracking_info['order_status'],
                'status' => $tracking_info['order_status'],
                'description' => 'No courier assigned yet',
                'ar_description' => 'لم يتم التقاط الشحنة بعد ولم يتم تحديد المندوب',
                'location' => $tracking_info['origin'],
                'comment' => '',
            ]];
        }
        $courier_name = Arr::get($tracking_info['courier'], 'name', '');
        $courier_phone = Arr::get($tracking_info['courier'], 'mobile', '');
        $courier_status = Arr::get($tracking_info['courier'], 'online', false) ? 'Online' : 'Offline';
        $courier_dsc = "{$courier_name} - {$courier_phone} - {$courier_status}";
        return [[
            'awb' => $awb,
            'time' => $tracking_info['updated_at'],
            'code' => $tracking_info['order_status'],
            'status' => $tracking_info['order_status'],
            'description' => "Courier info: {$courier_dsc}",
            'ar_description' => 'بيانات المندوب: ' . $courier_dsc,
            'location' => $tracking_info['origin'],
            'comment' => '',
        ]];
    }
}
