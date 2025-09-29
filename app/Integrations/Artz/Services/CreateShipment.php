<?php

declare(strict_types=1);

namespace App\Integrations\Artz\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\CarrierRequestTrait;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;
    use CarrierRequestTrait;

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params)
    {
        $url = $this->buildUrl($this->config['create-shipment']);
        $response = $this->sendPostRequest($url, $data);
        return $this->getResponseArray($response);
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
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
            $responseData = $response->json();
            Log::info('Artz Response Data: ', $responseData);
            if (!$response->ok()) {
                $message = data_get($responseData, 'title', '');
                $errors = data_get($responseData, 'errors', []);
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $id = data_get($responseData, 'id');
                $tracking_number = data_get($responseData, 'barcode');
                $label = $this->getPdfLabel($id, $tracking_number);
                $this->formattedResponse = ShipmentResponseFormatter::success($tracking_number, $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - ARTZ CREATE SHIPMENT RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params): array
    {
        throw new \Exception('Method createPickupOnly not found in handler.');
    }

    public function createPickupWithShipment(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, ...$params);
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }


    /**
     * @return ?string
     */
    protected function getPdfLabel(mixed $id, mixed $name): ?string
    {
        if (is_null($id)) return null;
        $url = $this->buildUrl("/guests/{$this->config["company-id"]}/packages/pdf");
        $response = $this->sendPostRequest($url, ['ids' => [$id]]);

        if (!$response->ok()) return null;
        $awbFile = $response->json('url');
        return PdfSourceType::fromDownload()->getContent($awbFile)->getLabel((string)$name);
    }

    /**
     * Send a POST request to the given URL with the specified data.
     *
     * @param string $url
     * @param array $data
     * @return Response
     */
    protected function sendPostRequest(string $url, array $data): Response
    {
        return Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($url, $data);
    }
}
