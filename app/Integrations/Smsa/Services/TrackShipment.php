<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Services;

use App\Contracts\TrackShipmentInterface;
use App\Integrations\Smsa\Traits\WsdlTrait;
use App\Models\CarrierService;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Services\HttpClient;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    use WsdlTrait;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
    }

    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        $result = isset($this->config['WSDL_TRACK_ENABLED'])
            ? $this->getTrackingResultsUsingWsdl($awbNo)
            : $this->getTrackingResultsUsingAPI($awbNo);

        if (isset($this->config['WSDL_TRACK_ENABLED']) && !$this->formattedResponse->success) {
            $result = $this->getTrackingResultsUsingAPI($awbNo);
        }
        return $result;
    }

    /**
     * @param array $awbs
     * @return array
     */
    protected function getTrackingResultsUsingAPI(string $awb): TrackingResponseFormatter
    {
        try {
            $this->headers = [$this->config['api_key_name'] => $this->config['api_key_val']];
            $tracking_url = str_replace("{tracking_number}", $awb, $this->config['tracking_url']);
            $url = "{$this->config['base_url']}{$tracking_url}";

            $response = HttpClient::new()->withHeaders($this->headers)->asJson()->get($url);

            if (!$response->ok()) throw new \Exception('رقم التتبع غير صحيح .. برجاء التأكد من رقم الشحنة');

            $result = $response->getJson();
            $formattedRecord = $this->formatCarrierRecsToUnifiedKeys($result, $awb);
            $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awb, $formattedRecord);
        } catch (\Throwable $th) {
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $th->getMessage());
        }
        return $this->formattedResponse;
    }


    /**
     * Issue a POST request to the given URL.
     *
     * @param string $awb
     * @return array
     */
    protected function getTrackingResultsUsingWsdl(string $awb): TrackingResponseFormatter
    {
        try {
            $soapClient = initSoapClient($this->config['WSDL_CLIENT']);
            $data = [
                'awbNo' => $awb,
                'passkey' => $this->config['WSDL_PASSKEY']
            ];

            $response = $this->carrier_service?->slug == 'smsa_dom_cold_stddlv_stdwt'
                ? $soapClient->getTrack($data)
                : $soapClient->getTracking($data);

            Log::info('SMSA SOAP RES: ', [$response]);

            if (!isset($response->getTrackingResult)) {
                throw new \Exception("Error: AWB No. {$awb} does not exist");
            }

            $trackResult = $response->getTrackingResult;
            $detailedResponse = json_decode(json_encode(simplexml_load_string($trackResult->any)), true);

            if (isset($detailedResponse['NewDataSet'], $detailedResponse['NewDataSet']['Tracking'])) {
                $trackingDetails = $detailedResponse['NewDataSet']['Tracking'];
                $formattedRecord = $this->formatCarrierRecsToUnifiedKeys((array) $trackingDetails, $awb);
                $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awb, $formattedRecord);
            } else {
                throw new \Exception('No Tracking Records have been set');
            }
        } catch (\SoapFault $e) {
            $response = $soapClient->getStatus($data);

            if (isset($response->getStatusResult)) {
                $trackRecords = $this->simulateTrackRecordWithStatus($awb, $response->getStatusResult);
                $formattedRecord = $this->formatCarrierRecsToUnifiedKeys($trackRecords, $awb);
                $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $awb, $formattedRecord);
            } else {
                $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, "Error: AWB No. {$awb} does not exist");
            }
        } catch (\Throwable $e) {
            Log::error('SOAP REQUEST ERROR: ', ['exception' => $e]);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $e->getMessage());
        }
        return $this->formattedResponse;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        $trackingRecords = [];

        $scansKey = collect(['scans', 'Scans'])->first(fn($key) => key_exists($key, $rawArr));

        if ($scansKey) {
            $data = $this->getDataMapping($scansKey);
            $sortedScans = collect($rawArr[$data['scans']])->sortByDesc($data['scanDateTime']);
            $sortedScans->each(function ($scan, $index) use (&$trackingRecords, $data, $rawArr, $awb) {
                $isDelivered = ($index === 0 && $scan[$data['scanType']] === 'DL' && key_exists('isDelivered', $rawArr));
                $trackingRecords[] = [
                    'awb' => $awb,
                    'time' => $scan[$data['scanDateTime']],
                    'code' => $isDelivered ? 'DELIVERED' : $scan[$data['scanType']],
                    'status' => $isDelivered ? 'DELIVERED' : $scan[$data['scanType']],
                    'description' => $scan[$data['scanDescription']],
                    'ar_description' => null,
                    'location' => $scan[$data['location']],
                    'comment' => '',
                ];
            });
        } else {

            $loopArr = (key_exists('awbNo', $rawArr)) ? [$rawArr] : $rawArr;
            foreach ($loopArr as $s) {
                $trackingRecords[] = [
                    'awb' => $awb,
                    'time' => $s['Date'],
                    'code' => $s['Activity'],
                    'status' => $s['Activity'],
                    'description' => $s['Activity'],
                    'ar_description' => key_exists('Activity', $s) ? __("tracking_status.smsa.{$s['Activity']}") : null,
                    'location' => $s['Location'],
                    'comment' => '',
                ];
            }
        }

        return $trackingRecords;
    }

    protected function getDataMapping(string $scansKey): array
    {
        $scan = substr($scansKey, 0, -1);
        return [
            'scans' => $scansKey,
            'scanType' => "{$scan}Type",
            'scanDateTime' => "{$scan}DateTime",
            'scanDescription' => "{$scan}Description",
            'location' => ($scansKey === 'scans') ? 'location' : 'City'
        ];
    }
}
