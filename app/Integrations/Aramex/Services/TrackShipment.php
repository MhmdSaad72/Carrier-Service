<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Services;

use App\Contracts\TrackShipmentInterface;
use App\Integrations\Aramex\Traits\AramexClientTrait;
use App\Models\CarrierService;
use App\ResponseFormatters\TrackingResponseFormatter;
use Carbon\Carbon;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    use AramexClientTrait;

    private mixed $tSoapClient;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->tSoapClient = $this->driver !== 'API' ? initSoapClient($this->config['TRACK_WSDL_CLIENT']) : null;
    }

    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array
    {
        return $this->driver == 'API' ? $this->trackShipmentAPI($awbNo) : $this->trackShipmentSoap($awbNo);
    }

    public function trackShipmentAPI(string $awbNo)
    {
        try {
            $params = $this->getTrackParamsArr();
            $params['Shipments'] = [$awbNo];
            $params["GetLastTrackingUpdateOnly"] = false;
            unset($params['Transaction']);
            //$res = $this->tSoapClient->TrackShipments($params);
            $res = Http::acceptJson()->post($this->config['JSON_TRACK'], $params)->object();
            Log::info('TrackShipments RESPONSE: ', [$res]);
            if ($res->HasErrors) {
                $makeException = new \Exception("Tracking Service Configuration Error");
                $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $makeException->getMessage());
                return $this->formattedResponse;
            }
            if (empty(json_decode(json_encode($res->TrackingResults), true))) {
                throw new \Exception('No tracking results found for this tracking number in Aramex.Please verify the tracking number and try again.');
            }

            foreach ($res->TrackingResults as  $resultArr) {
                if (!is_array($resultArr)) {
                    if (!isset($resultArr->Value)) continue;
                    $formattedRecord = $this->formatCarrierRecsToUnifiedKeys((array) $resultArr?->Value, $resultArr->Key);
                    $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $resultArr->Key, $formattedRecord);
                } else {
                    foreach ($resultArr as  $result) {
                        if (!isset($result->Value)) continue;
                        $formattedRecord = $this->formatCarrierRecsToUnifiedKeys((array) $result->Value, $result->Key);
                        $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $result->Key, $formattedRecord);
                    }
                }
            }
            return $this->formattedResponse;
        } catch (\Throwable $e) {
            Log::error("ERROR-ARAMEX TRACK SHIPMENT: ", [$e]);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $e->getMessage());
            return $this->formattedResponse;
        }
    }

    public function trackShipmentSoap(string $awbNo)
    {
        try {
            $params = $this->getTrackParamsArr();
            $params['Shipments'] = [$awbNo];

            $res = $this->tSoapClient->TrackShipments($params);
            Log::info('TrackShipments RESPONSE: ', [$res]);

            if ($res->HasErrors) {
                $makeException = new \Exception("Tracking Service Configuration Error");
                $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $makeException->getMessage());
                return $this->formattedResponse;
            }
            if (empty(json_decode(json_encode($res->TrackingResults), true))) {
                throw new \Exception('No tracking results found for this tracking number in Aramex.Please verify the tracking number and try again.');
            }
            foreach ($res->TrackingResults as $resultArr) {
                if (!is_array($resultArr)) {
                    if (!isset($resultArr->Value->TrackingResult))  continue;
                    $formattedRecord = $this->formatCarrierRecsToUnifiedKeys((array) $resultArr?->Value?->TrackingResult, $resultArr->Key);
                    $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $resultArr->Key, $formattedRecord);
                } else {
                    foreach ($resultArr as  $result) {
                        if (!isset($result->Value->TrackingResult)) continue;
                        $formattedRecord = $this->formatCarrierRecsToUnifiedKeys((array) $result->Value->TrackingResult, $result->Key);
                        $this->formattedResponse = TrackingResponseFormatter::success($this->carrier_service, $result->Key, $formattedRecord);
                    }
                }
            }
            return $this->formattedResponse;
        } catch (\Throwable $e) {
            Log::error("ERROR-ARAMEX TRACK SHIPMENT: ", [$e]);
            $this->formattedResponse = TrackingResponseFormatter::failure($this->carrier_service, $e->getMessage());
            return $this->formattedResponse;
        }
    }

    public function getTrackParamsArr(): array
    {
        $params = [
            'ClientInfo' => $this->getAramexClientInfo(),
            'Transaction' => ['Reference1' => '001'],
            'Shipments' =>   [],
        ];
        return $params;
    }

    protected function formatCarrierRecsToUnifiedKeys($rawArr, $awb): array
    {
        $singleStatusKeys = ['awb', 'time', 'code', 'status', 'description', 'ar_description', 'location', 'comment'];
        $formatRecord = function ($record) use ($awb, $singleStatusKeys) {
            return collect($singleStatusKeys)->mapWithKeys(function ($key) use ($record, $awb) {
                switch ($key) {
                    case 'awb':
                        return [$key => $awb];
                    case 'time':
                        return [$key => Arr::get($record, 'UpdateDateTime') ? $this->formatDateTime(Arr::get($record, 'UpdateDateTime')) : null];
                    case 'code':
                    case 'status':
                        return [$key => Arr::get($record, 'UpdateCode')];
                    case 'description':
                        return [$key => Arr::get($record, 'UpdateDescription')];
                    case 'ar_description':
                        return [$key => Arr::has($record, 'UpdateCode') ? __("tracking_status.aramex." . Arr::get($record, 'UpdateCode')) : null];
                    case 'location':
                        return [$key => Arr::get($record, 'UpdateLocation')];
                    case 'comment':
                        return [$key => Arr::get($record, 'Comments')];
                    default:
                        return [$key => null];
                }
            })->toArray();
        };

        if (Arr::has($rawArr, 'WaybillNumber')) {
            return [$formatRecord($rawArr)];
        }

        return collect($rawArr)->map(function ($record) use ($formatRecord) {
            return $formatRecord((array) $record);
        })->toArray();
    }

    /**
     * @param CarrierService|int|string $carrier_service
     * @return void
     */
    public function setService(int|string|CarrierService $carrier_service): void
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
    }

    protected function formatDateTime($date_string): string
    {
        // Extract timestamp and timezone
        if (preg_match('/\/Date\((\d+)([+\-]\d{4})\)\//', $date_string, $matches)) {
            // Get timestamp (convert milliseconds to seconds)
            $timestamp = $matches[1] / 1000;  // Convert from milliseconds to seconds
            // Get timezone offset (in +0200 format)
            $timezone_offset = $matches[2];
            // Create a Carbon instance from timestamp and timezone
            $datetime = Carbon::createFromTimestamp($timestamp, $timezone_offset);
            // Output the formatted date
            return $datetime->toDateTimeString(); // Example output: 2024-12-05 12:48:00
        }
        return $date_string;
    }
}
