<?php

declare(strict_types=1);

namespace App\Integrations\SPL\Services;

use App\Contracts\TrackShipmentInterface;
use App\Models\CarrierService;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Traits\CarrierAuthentication;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment implements TrackShipmentInterface
{

    use CarrierCreateShipmentTrait;
    use CarrierAuthentication;

    private array $config;
    private string $token;
    protected ?CarrierService $carrier_service;
    protected TrackingResponseFormatter|array $formattedResponse;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
        $this->config = $this->carrier_service->service_config;
        $this->token = Cache::remember(
            "{$this->carrier_service->slug}_Bearer_Token",
            now()->addHours(12),
            fn() => $this->getAccessToken('access_token', true)
        );
    }


    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        try {
            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['tracking_url']}";

            $response = Http::withToken($this->token)->post($url, ['ItemBarCode' => $awbNo]);
            Log::info('SPL TRACKING RESPONSE: ', [$response->json()]);

            if (!$response->ok() || $response->json('IsSuccess') === false) {
                throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');
            }

            $shipments = $response->object();
            $tracking_info = $shipments->ItemsWithStatus;
            $trackingRecords = $this->formatCarrierRecsToUnifiedKeys($tracking_info, $awbNo);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awbNo, $trackingRecords);
        } catch (\Throwable $th) {
            Log::error('SPL TRACKING EXCEPTION: ', (array) $th);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        return array_map(fn($value) => [
            'awb' => $awb,
            'time' => $value->CreationDate,
            'code' => $value->EventId,
            'status' => $value->EventId,
            'description' => "{$value->EventNameEN} / {$value->EventCategoryName_En}",
            'ar_description' => "{$value->EventNameAR} / {$value->EventCategoryName_Ar}",
            'location' => $value->OriginOfficeNameAR,
            'comment' => " {$value->EventCategoryName_Ar}",

        ], $rawArr);
    }

    /**
     * @param CarrierService|int|string $carrier_service
     * @return void
     */
    public function setService(int|string|CarrierService $carrier_service): void
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
    }

    /**
     * @return ResponseFormatter|UnifiedResponseFormatter|array
     */
    public function getResponseFormatter(): TrackingResponseFormatter|array
    {
        return $this->formattedResponse;
    }
}
