<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\Support\Facades\Log;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     */
    public function createShipmentOnly(array $data, ...$params)
    {
        $response = $this->executePostRequest($this->getCreateAwbUrl(), $data);
        $result = json_decode($response, true);

        Log::info('JTEXPRESS CREATE SHIPMENT RESPONSE: ', [$result]);

        return $this->getResponseArray($result);
    }

    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    /**
     * @param array $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray($response): ShipmentResponseFormatter
    {
        try {
            if (isset($response['code']) == 1 && $response['msg'] == 'success') {
                $billCode = $response['data']['billCode'];
                $label = $this->getPdfLabel($billCode);
                $this->formattedResponse = ShipmentResponseFormatter::success($billCode, $label);
            } else {
                $message = $response['msg'] ?? "API Error";
                $this->formattedResponse =  ShipmentResponseFormatter::failure([$message], $message);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - JTEXPRESS CREATE SHIPMENT RESPONSE: ', ['exception' => $th]);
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

        throw new \Exception('Method createPickupWithShipment not found in handler.');
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createReturnShipmentOnly($data, ...$params);
    }

    /**
     * @return ?string
     */
    public function getPdfLabel(string $billCode): ?string
    {
        $params = [
            'bizContent' => json_encode([
                "customerCode"  => $this->getCustomerCode(),
                "digest"        =>  $this->getContentDigestCode(),
                "billCode"      => $billCode
            ])
        ];
        sleep(3);
        $response =  $this->executePostRequest($this->getLabelUrl(), $params);
        return PdfSourceType::fromBase64()->getContent(base64_encode($response))->getLabel($billCode);
    }
}
