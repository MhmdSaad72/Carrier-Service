<?php

declare(strict_types=1);

namespace App\Integrations\SPL\Services;

use App\Contracts\CreateShipmentInterface;
use App\Integrations\SPL\Traits\SplTrait;
use App\Models\CarrierService;
use App\Models\City;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Services\GenerateCustomLabel\CreateLabelService;
use App\Traits\CarrierAuthentication;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Collection;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;

class CreateShipment implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;
    use CarrierAuthentication;
    use SplTrait;

    protected array $config;
    private string $token;
    protected ?CarrierService $carrier_service;
    protected ShipmentResponseFormatter|array $formattedResponse;


    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
        $this->config = $this->carrier_service->service_config ?? config('shipping-carriers-configs.spl', []);
        $this->token = Cache::remember(
            "{$this->carrier_service->slug}_Bearer_Token",
            now()->addHours(12),
            fn() => $this->getAccessToken('access_token', true)
        );
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params): ShipmentResponseFormatter|array
    {
        $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['create_awb_url']}";
        $response = Http::acceptJson()->withToken($this->token)->post($url, $data['creation_data']);
        Log::error('SUCCESS - SPL RESPONSE: ', [$response->json()]);

        return $this->getResponseArray($response, $data);
    }

    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    /**
     * @param Response $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(Response $response, $all_data): ShipmentResponseFormatter
    {
        try {
            $res = $response->object();

            if ($response->ok() && $res->Status == 1 || $res->Status == 11) {
                $item = $res->Items[0];
                $rawData = $all_data['rawData'];
                Log::info("ALL DATA SPL:", $all_data);
                $ref = $item?->Barcode;
                $path = Storage::disk('shipping_labels')->path("{$ref}.pdf");
                $label = CreateLabelService::generateLabel($all_data + ['item' => $item], $rawData['number_of_pieces'], 'spl.label', $path);
                $fileContent = file_get_contents($label);

                $exists = Storage::disk('shipping_labels_s3')->putFileAs('/', $fileContent, "{$ref}.pdf");
                if ($exists) Storage::disk('shipping_labels')->delete("{$ref}.pdf");
                $this->formattedResponse = ShipmentResponseFormatter::success($item?->Barcode, "{$ref}.pdf");
            } else {
                Log::error('ERROR - SPL RESPONSE: ', $response->json());
                $message =  $response->object()?->Message;
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors ?? [$message], $message);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - SPL RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function getBranches($city = null, $country = null): array|Collection|null
    {
        $city = City::resolveInstance($city);
        $rel = $this->carrier_service->getCityRelData($city);
        if (!empty($rel)) {
            $branches = $this->getCitiesByRegion($rel->remarks['source_city_id'], 'AR');
            if (!empty($branches)) {
                return $branches;
            }
        }
        return [];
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
     * @param array $data
     * @param ...$params
     * @return mixed
     */
    public function createPickupOnly(array $data, ...$params)
    {
        // TODO: Implement createPickupOnly() method.
    }

    /**
     * @param array $data
     * @param ...$params
     * @return mixed
     */
    public function createPickupWithShipment(array $data, ...$params)
    {
        // TODO: Implement createPickupWithShipment() method.
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }

    /**
     * @return ShipmentResponseFormatter|array
     */
    public function getResponseFormatter(): ShipmentResponseFormatter|array
    {
        return $this->formattedResponse;
    }

    public function getRate(mixed $data, ...$params): float
    {
        return 0.0;
    }

    public function getPickupRate(mixed $data, ...$params): float
    {
        return 0.0;
    }
}
