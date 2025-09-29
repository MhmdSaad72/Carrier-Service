<?php

declare(strict_types=1);

namespace App\Integrations\Barq\Services;

use App\Contracts\CreateShipmentInterface;
use App\Models\ServicableArea;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Services\GenerateCustomLabel\CreateLabelService;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\CarrierRequestTrait;
use App\Traits\OperationMetaDataTrait;
use Hyperf\HttpMessage\Upload\UploadedFile;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;
// use Symfony\Component\HttpFoundation\File\File;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use CarrierCreateShipmentTrait;
    use CarrierRequestTrait;
    use OperationMetaDataTrait;

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return array
     */
    public function createShipmentOnly(array $data, ...$params)
    {
        throw new \Exception('Method createShipmentOnly not found in handler.');
    }

    public function createReturnShipmentOnly(array $data, ...$params)
    {
        throw new \Exception('Method createShipmentOnly not found in handler.');
    }

    /**
     * @param Response $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(Response $response, array $creation_data, array $barq_hub_data = []): ShipmentResponseFormatter
    {

        try {
            if (!$response->created()) {
                $message =  $response->json('message', null);
                $errors =  $response->json();
                $this->formattedResponse =  ShipmentResponseFormatter::failure($errors, $message);
            } else {
                $data = $response->json();
                $label = $this->getPdfLabel($data, $creation_data);
                $metaData = $this->getMetaDataInstructions($barq_hub_data, 'update', 'Address', 'additional_info');
                $this->formattedResponse = ShipmentResponseFormatter::success($data['tracking_no'], $label, "{$data['id']}", true, $metaData);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - BARQ CREATE SHIPMENT RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    public function createPickupOnly(array $data, ...$params): array
    {
        try {
            foreach ($data['additional_data'] as $k => $v) $$k = $v;
            $cityId = $this->getSourceCity(ServicableArea::find($servicable_area_id)?->fall_back_city_id)
                ?? ($this->getSourceCity($shipper_city_id) ?? null);

            if (empty($cityId)) throw new \Exception('Cannot Identify Barq City ID for this shipper address city # ' . $shipper_city_id);

            $payload = [
                "code" => "HUB_{$order_number}",
                "city_id" => $cityId,
                "manager" => $shipper_name,
                "mobile" => $shipper_phone,
                "phone" => $shipper_phone,
                "latitude" => $shipper_latitude,
                "longitude" => $shipper_longitude,
                "is_active" => true,
                "openingtime" => "09:00:00",
                "closingtime" => "23:59:00",
                "startday" => 0,
                "endday" => 6
            ];

            Log::info('BARQ - ALL CREATION DATA: ', $data);

            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['create_hub']}";
            $response = Http::acceptJson()
                ->withHeaders($this->headers)
                ->put($url, $payload);

            Log::info('BARQ - CREATE HUB RESPONSE: ', [$response->json()]);
            if (!$response->created()) throw new \Exception("Can't create Hub: {$response->json('message', null)}");
            return $response->json();
        } catch (\Throwable $th) {
            Log::error('BARQ - UPDATE OR CREATE HUB: ', ['EXC' => $th]);
            throw $th;
        }
    }
    public function createPickupWithShipment(array $data, ...$params)
    {
        $hubDetails = $this->findHubDetails($data);
        $id = data_get($hubDetails, 'id');
        if (empty($hubDetails['hub_id'])) {
            $pickup = $this->createPickupOnly($data, ...$params);
            $hubDetails = $barq_hub_data['barq_hub_data'] = [
                'hub_id' => $pickup['id'],
                'hub_code' => $pickup['code'],
                'latitude' => $pickup['latitude'],
                'longitude' => $pickup['longitude'],
            ];
            $barq_hub_data['id'] = $id;
        }

        $finalData = array_merge($data, $hubDetails);

        $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['create_awb_url']}";
        $response = Http::acceptJson()
            ->withHeaders($this->headers)
            ->post($url, $finalData);

        return $this->getResponseArray($response, $data, $barq_hub_data);
    }

    public function createReturnPickupWithShipment(array $data, ...$params)
    {
        return $this->createPickupWithShipment($data, ...$params);
    }

    /**
     * @return ?string
     */
    protected function getPdfLabel(array $data, array $creation_data): ?string
    {

        $airwaybill_url = str_replace('{order_id}', "{$data['id']}", $this->config['airwaybill_url']);
        $url = "{$this->config['base_url']}{$this->config['v']}{$airwaybill_url}";
        Http::withHeaders($this->headers)->get($url);

        # Generate Bolesa Customized Label
        $ref = $data['tracking_no'];
        $path = Storage::disk('shipping_labels')->path("{$ref}.pdf");
        $all_data = ['raw' => $creation_data, 'res' => $data];
        Log::info('BARQ ALL LABEL DATA: ', $all_data);
        $label = CreateLabelService::generateLabel($all_data, 1, 'barq.label', $path);
        $fileContent = file_get_contents($label);

        $exists = Storage::disk('shipping_labels_s3')->putFileAs('/', $fileContent, "{$ref}.pdf");
        if ($exists) Storage::disk('shipping_labels')->delete("{$ref}.pdf");
        // Storage::disk('shipping_labels')->put("/{$ref}.pdf", $fileContent);
        return "{$ref}.pdf";
    }

    protected function findHubDetails($data): ?array
    {
        $additionalInfo = Arr::get($data, 'shipper_additional_info', []);
        if (empty($additionalInfo)) return null;
        return [
            'id' => Arr::get($additionalInfo, 'id'),
            'hub_id' => Arr::get($additionalInfo, 'barq_hub_data.hub_id'),
            'hub_code' => Arr::get($additionalInfo, 'barq_hub_data.hub_code')
        ];
    }
}
