<?php

declare(strict_types=1);

namespace App\Integrations\Fastlo\Services;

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
        $shipment_direction = data_get($data, 'request.shipment_direction', 'shipment');
        unset($data['request']['shipment_direction']);

        if ($shipment_direction == 'return') {
            return  $this->createReturnShipment($data);
        }
        $response = $this->sendPostRequest($url, $data);

        Log::info('SUCCESS - FASTLO RESPONSE: ', ['response' => $response->json()]);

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
            if (!$response->ok()) {
                $message = $response->json('error', '');
                $errors = $response->json();
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $data = $response->json('output');
                $tracking_number = "{$data['tracknumber']}";
                $label = $this->getPdfLabel($tracking_number);
                $this->formattedResponse = ShipmentResponseFormatter::success($tracking_number, $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - FASTLO RESPONSE: ', ['exception' => $th]);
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
     * @return ?string
     */
    protected function getPdfLabel(string $awb): ?string
    {
        $url = $this->buildUrl($this->config['airwaybill_url']);

        $body = [
            'request' => [
                'tracknumbers' => [$awb],
                'pdf_format' => 'base64'
            ]
        ];
        $response = $this->sendPostRequest($url, $body);

        if (!$response->ok()) return null;
        $awbFile = $response->json('output.labels');
        return PdfSourceType::fromBase64()->getContent($awbFile)->getLabel($awb);
    }

    /**
     * @param array $data
     * @return ShipmentResponseFormatter
     */
    protected function createReturnShipment(array $data): ShipmentResponseFormatter
    {
        try {
            $url = $this->buildUrl($this->config['return_awb_url']);
            $response = $this->sendPostRequest($url, $data);

            $return_status = $response->json('output.return_status');
            if (!$response->ok() || $return_status != 1) {
                $message = !$response->ok()
                    ? $response->json('error')
                    : ($return_status == '0' ? 'Cannot be returned' : 'Already has return request in process');

                $this->formattedResponse =  ShipmentResponseFormatter::failure($response->json(), $message);
            } else {
                $tracking_number = $response->json('output.return_tracknumber');
                $label = $this->getPdfLabel($tracking_number);
                $this->formattedResponse = ShipmentResponseFormatter::success("{$tracking_number}", $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - FASTLO RETURN RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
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
     * Build the full URL for the API request.
     *
     * @param string $endpoint
     * @return string
     */
    protected function buildUrl(string $endpoint): string
    {
        return "{$this->config['base_url']}{$this->config['v']}{$endpoint}";
    }
}
