<?php

declare(strict_types=1);

namespace App\Integrations\Flow_Express\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\HttpClient\Response;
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
        $url = $this->buildUrl($this->config['create_awb_url']);

        $response = $this->sendPostRequest($url, $data);
        Log::info('SUCCESS - FLOW EXPRESS RESPONSE: ', ['response' => $response->json()]);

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
            $data = $response->json('data');

            if (empty($data[0]) || !$data[0]['success']) {
                $message = $response->json('data.0.message', '');
                $errors = $response->json();
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $tracking_number = $response->json('data.0.reference_number');
                $label = $this->getPdfLabel($tracking_number);
                $this->formattedResponse = ShipmentResponseFormatter::success($tracking_number, $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - FLOW EXPRESS RESPONSE: ', ['exception' => $th]);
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
        return $this->createShipmentOnly($data, ...$params);
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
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

    /**
     * @return ?string
     */
    protected function getPdfLabel(string $awb): ?string
    {
        $airwaybill_url = str_replace('{tracking_number}', $awb, $this->config['airwaybill_url']);
        $url = $this->buildUrl($airwaybill_url);
        $response = Http::acceptJson()
            ->withHeaders($this->headers)
            ->get($url);

        if (!$response->ok()) return null;
        return PdfSourceType::fromResponse()->getContent($response)->getLabel($awb);
    }
}
