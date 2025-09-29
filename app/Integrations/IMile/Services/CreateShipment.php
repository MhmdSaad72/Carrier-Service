<?php

declare(strict_types=1);

namespace App\Integrations\IMile\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Services\HttpClient;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\HttpClient\Response;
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
        $url = $this->buildUrl($this->config['create_order_v2']);
        $response = HttpClient::new()->asJson()->post($url, $data);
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
    public function getResponseArray(HttpClient $response): ShipmentResponseFormatter
    {
        try {
            $result = $response->getJson();
            Log::info('DETECT RESPONSE', $result);
            if ($response->failed()) {
                $message = data_get($result, 'message', '');
                $this->formattedResponse =  ShipmentResponseFormatter::failure($result, $message);
            } else {
                $data = data_get($result, 'data', []);
                $label = PdfSourceType::fromBase64()->getContent($data['imileAwb'])->getLabel($data['expressNo']);
                $this->formattedResponse = ShipmentResponseFormatter::success($data['expressNo'], $label);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - IMile RESPONSE: ', ['exception' => $th]);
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
}
