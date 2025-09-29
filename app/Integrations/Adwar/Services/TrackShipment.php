<?php

declare(strict_types=1);

namespace App\Integrations\Adwar\Services;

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
            $url =  $this->config['tracking_url'];
            $tracking_url = str_replace("{tracking_number}", $awbNo, $url);

            $response = Http::acceptJson()->get($tracking_url);
            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            /*Success Http*/
            $responseArray = $response->json();
            Log::info('ADWAR TRACKING RESPONSE: ', $responseArray);
            $dataArr = Arr::get($responseArray, 'data', $responseArray);

            $statuses = Arr::get($dataArr, 'statuses', []);
            if (empty($statuses)) throw new \Exception('لم يتم العثور على سجلات التتبع!');

            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($statuses, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('ERROR - ADWAR TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }

        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($statuses, $awb): array
    {
        return collect($statuses)->map(function ($value) use ($awb) {
            return [
                'awb' => $awb,
                'time' => $value['time'],
                'code' => Arr::get($value, 'code'),
                'status' => Arr::get($value, 'code'),
                'description' => Arr::get($value, 'code'),
                'ar_description' => Arr::get($value, 'code'),
                'location' => '',
                'comment' => '',
            ];
        })->toArray();
    }
}
