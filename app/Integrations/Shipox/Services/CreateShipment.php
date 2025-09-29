<?php

declare(strict_types=1);

namespace App\Integrations\Shipox\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params): ShipmentResponseFormatter
    {
        $url = "{$this->config['base_url']}{$this->config['v2']}{$this->config['create_awb_url']}";
        $response = Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($url, $data);

        Log::info('SHIPOX CREATE SHIPMENT RESPONSE: ', ['response' => $response->json()]);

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
            if (!$response->created()) {
                $errors = firstKeyValue($response->json(), ['data', 'response'], []);
                $message =  Arr::get($response->json(), 'message', 'Error!');
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $data = $response->json('data');
                $label = $this->getPdfLabel($data);
                $this->formattedResponse = ShipmentResponseFormatter::success($data['order_number'], $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - SHIPOX RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params)
    {
        throw new \Exception('Method createPickupOnly not found in handler.');
    }
    public function createPickupWithShipment(array $data, ...$params)
    {
        if ($this->carrier_service->pickup_from_customers->available) {
            return $this->createShipmentOnly($data, ...$params);
        }
        return $this->createShipmentOnly($data, ...$params);
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }

    /**
     * @return ?string
     */
    protected function getPdfLabel(array $data): ?string
    {
        $awb_label = str_replace("{ids}", "ids={$data['id']}", $this->config['awb_label']);
        $url = "{$this->config['base_url']}{$this->config['v']}{$awb_label}";

        $awbFile = Http::withHeaders($this->headers)->get($url);
        return PdfSourceType::fromDownload()->getContent($awbFile->json('data.value'))->getLabel($data['order_number']);
    }
}
