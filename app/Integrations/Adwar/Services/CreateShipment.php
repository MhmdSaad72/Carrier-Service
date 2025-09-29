<?php

declare(strict_types=1);

namespace App\Integrations\Adwar\Services;

use App\Contracts\CreateShipmentInterface;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;

    public function createPickupOnly(array $data, ...$params)
    {
        throw new \Exception('Method createPickupOnly not found in handler.');
    }
    public function createPickupWithShipment(array $data, ...$params)
    {
        throw new \Exception('Method createPickupWithShipment not found in handler.');
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        throw new \Exception('Method createPickupWithShipment not found in handler.');
    }
    public function createShipmentOnly(array $data, ...$params)
    {
        Log::info('ADWAR DATA: ', $data);
        $url = $this->config['create_awb_url'];
        $response = Http::acceptJson()->post($url, $data);
        return $this->getResponseArray($response);
    }
    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    /**
     * @param Response $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(Response $response): ShipmentResponseFormatter
    {
        try {
            if ($response->ok()) {
                $this->handleSkySuccessfulResponse($response);
            } else {
                $this->handleSkyErrorResponse($response);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - ADWAR RESPONSE: ', [$th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }

        return $this->formattedResponse;
    }
}
