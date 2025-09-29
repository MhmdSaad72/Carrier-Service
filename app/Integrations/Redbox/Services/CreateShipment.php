<?php

declare(strict_types=1);

namespace App\Integrations\Redbox\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params)
    {
        $response = Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($this->createShipmentUrl(), $data);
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
        $response = Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($this->returnShipmentUrl(), $data);
        return $this->getResponseArray($response);
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        $this->createReturnShipmentOnly($data, ...$params);
        return $this->formattedResponse;
    }

    /**
     * @param Response $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(Response $response): ShipmentResponseFormatter
    {
        try {
            $responseData = $response->json();
            $success = data_get($responseData, 'success', false);

            if (!$response->ok() || !$success) {
                $message = data_get($responseData, 'msg', '');
                $this->formattedResponse =  ShipmentResponseFormatter::failure(message: $message);
            } else {
                $tracking_number = data_get($responseData, 'tracking_number');
                $label = PdfSourceType::fromDownload()
                    ->getContent(data_get($responseData, 'shipping_label_url'))
                    ->getLabel($tracking_number);

                $this->formattedResponse = ShipmentResponseFormatter::success(
                    awbNo: $tracking_number,
                    label: $label,
                    operation_metadata: [
                        'shipment_id' => data_get($responseData, 'shipment_id'),
                        'return_code' => data_get($responseData, 'return_code')
                    ]
                );
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - REDBOX CREATE SHIPMENT RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure(message: $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params): array
    {
        throw new \Exception('Method createPickupOnly not found in handler.');
    }

    public function createPickupWithShipment(array $data, ...$params)
    {
        $this->createShipmentOnly($data, ...$params);
        return $this->formattedResponse;
    }
}
