<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Services;

use App\Contracts\CreateShipmentInterface;
use App\Enums\PdfSourceType;
use App\Integrations\Smsa\Traits\ApiTrait;
use App\Integrations\Smsa\Traits\WsdlTrait;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Services\HttpClient;
use App\Traits\CarrierCreateShipmentTrait;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;

class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use ApiTrait;
    use CarrierCreateShipmentTrait;
    use WsdlTrait;
    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return ResponseFormatter
     */
    public function createShipmentOnly(array $data, ...$params): ShipmentResponseFormatter
    {
        if ($this->config['WSDL_CREATE_ENABLED']) {
            return $this->makeSoapReq($data);
        }
        $url = "{$this->config['base_url']}{$this->config['create_awb_url']}";
        $this->headers = [
            $this->config['api_key_name'] => $this->config['api_key_val'],
            'Content-Type' => 'application/json'
        ];
        $response = HttpClient::new()->withHeaders($this->headers)->post($url, $data);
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

    public function createPickupOnly(array $data, ...$params)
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
     * @param HttpClient $response
     * @return ShipmentResponseFormatter
     */
    public function getResponseArray(HttpClient $response): ShipmentResponseFormatter
    {
        try {
            if ($response->ok()) {
                $jsonResponse = $response->getJson();
                if (isset($jsonResponse['sawb'])) {

                    $awb = $jsonResponse['waybills'][0];
                    $fileName = firstKeyValue($awb, ['awb', 'sawb']);

                    if (count($jsonResponse['waybills']) === 1) {
                        $label = $this->handleSingleWaybill($awb, $fileName);
                    } else {
                        $fullAWB = Arr::get($jsonResponse, 'waybills.1.fullAWB', null);
                        Log::info('fullAWB exist: ', [$fullAWB]);

                        if (!$fullAWB) {
                            $fileArray = collect($jsonResponse['waybills'])
                                ->filter(function ($parcel) {
                                    return firstKeyValue($parcel, ['awb', 'sawb']) !== null;
                                })
                                ->map(function ($parcel, $key) {
                                    $pdfBase64 = $parcel['awbFile'];
                                    $fname = firstKeyValue($parcel, ['awb', 'sawb']) . ($key == 0 ? '' : "_{$key}");
                                    $fileName = PdfSourceType::fromBase64()->getContent($pdfBase64)->getLabel($fname);
                                    return Storage::disk('shipping_labels')->path($fileName);
                                })->toArray();

                            Log::info("COMBINE FILES ARR:", $fileArray);

                            $label = $this->combinePdfFiles($fileArray, $fileName);
                        } else {
                            $awbFile = HttpClient::new()->withHeaders($this->headers)->asPdf()->get($fullAWB)->getBody();
                            $label = PdfSourceType::fromBinary()->getContent($awbFile)->getLabel($fileName);
                        }
                    }
                    $awbNo = firstKeyValue($awb, ['awb', 'sawb']);
                    $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $label);
                } else {
                    [$awbNo, $awb_url] = $this->handleFallbackResponse($response);
                    $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $awb_url, null, false);
                }
            } else {
                $this->processResponseErrors($response);
            }
        } catch (\Throwable $th) {
            Log::error('ERROR - SMSA RESPONSE: ', ['exception' => $th]);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
        }
        return $this->formattedResponse;
    }

    /**
     * Issue a POST request to the given URL.
     *
     * @param  array  $data
     * @return ShipmentResponseFormatter
     */
    private function makeSoapReq(array $data): ShipmentResponseFormatter
    {
        try {
            $soapClient = initSoapClient($this->config['WSDL_CLIENT']);
            if ($this->carrier_service?->slug == 'smsa_dom_cold_stddlv_stdwt') {
                $response = $soapClient->addShip($data);
                $awbNo = $response->addShipResult;
            } else {
                $response = $soapClient->addShipMPS($data);
                $awbNo =  $response->addShipMPSResult;
            }
            Log::info('SMSA SOAP RESPONSE: ', [$response]);

            $this->extractErrorMessage($awbNo);
            $awbNo = explode(',', $awbNo)[0];

            $pdfResponse = $soapClient->getPDF(['awbNo' => $awbNo, 'passKey' => $this->config['WSDL_PASSKEY']]);
            $pdfBase64 = $pdfResponse->getPDFResult;

            $this->extractErrorMessage($pdfBase64);
            $url = PdfSourceType::fromBase64()->getContent(base64_encode($pdfBase64))->getLabel($awbNo);

            $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $url);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            Log::info('SMSA Failure Exception: ' . $e->getMessage(), (array)$e);
            $this->formattedResponse = ShipmentResponseFormatter::failure([$msg], $msg);
        }
        return $this->formattedResponse;
    }
}
