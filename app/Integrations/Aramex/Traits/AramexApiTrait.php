<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Traits;

use App\Enums\PdfSourceType;
use App\Integrations\Aramex\Requests\GetRateRequest;
use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

trait AramexApiTrait
{

    public function createPickupWithShipmentAPI(array $data, ...$params): ShipmentResponseFormatter
    {
        try {
            $pickupArr = $data['pickup'];
            $arrToReturn['success'] =  false;
            $trial = 1;
            do {
                Log::info("PICKUP ARRAY ON DO {$trial}: ", $pickupArr);
                $pickup = $this->createPickupOnly($data, ['trial' => $trial]);
                if ($pickup->success === true) break;
                $trial++;
                $this->handlePickupError($pickupArr, $pickup->errCodes, $data['timesArr'], $trial);
            } while ($trial <= 3);

            Log::info("API Pickup Array: ", [$pickup]);

            $errsArr = $pickup?->errors ?? [];
            if (isset($pickup->pickup) && $pickup->pickup->HasErrors) {
                $errsArr = array_map(function ($err) {
                    return is_string($err) ? $err : "{$err->Code}: {$err->Message}";
                }, (array) $pickup->pickup->Notifications);
            }

            if (isset($pickup->pickup?->ProcessedPickup?->ProcessedShipments[0])) {
                $this->handleShipmentCreation($pickup);
                return $this->formattedResponse;
            }

            $res = $this->createShipmentOnly($data);
            if ($res instanceof \Throwable) throw $res;

            return $this->formattedResponse;
        } catch (\Throwable $e) {
            Log::error("ARAMEX ERR: ", (array)$e);
            $msg = $e->getMessage();
            $errsArr = ((stripos(strtolower($msg), ' !!! ')) !== false) ? explode(' !!! ', $msg) : [$msg];
            $this->formattedResponse = ShipmentResponseFormatter::failure($errsArr, $msg);
            return $this->formattedResponse;
        }
    }

    public function createShipmentOnlyAPI(array $data, ...$params): object
    {
        try {
            $shipment = $data['shipment'];
            $flatenedShipment = $shipment['Shipments']['Shipment'];
            $flatenedShipment['PickupLocation'] = 'Reception';
            #Flatten Shipment
            unset($shipment['Shipments']);
            $shipment['Shipments'][] = $flatenedShipment;

            $res = Http::withHeaders(['Content-Type' => 'application/json'])
                ->post($this->config['JSON_CREATE_SHIPMENT'], $shipment)->object();

            Log::info('API SHIPMENT RESULT RES DATA', [$res]);

            if (isset($res?->Shipments[0]) && !(bool)$res?->HasErrors) {
                $this->handleShipmentCreation($res);
                return $res;
            }

            if (!isset($res->Shipments)) {
                Log::error('API PROCESSED SHIPMENT RESULT UNDEFINED RES DATA', [$res]);
                throw new \Exception('API PROCESSED SHIPMENT RESULT UNDEFINED RES DATA');
            }

            $msgs = [];
            foreach ($res->Shipments[0]->Notifications as $error_n) {
                $msgs[] = is_string($error_n) ? $error_n : "{$error_n->Code}: {$error_n->Message}";
            }

            throw new \Exception(join(' !!! ', $msgs));
        } catch (\Throwable $th) {
            Log::error("ERROR - CREATE API SHIPMENT ONLY: ", (array)$th);
            $errResp = (object) $this->sendError($th->getMessage());
            $this->formattedResponse = ShipmentResponseFormatter::failure([$th->getMessage()], $th->getMessage());
            return $errResp;
        }
    }

    public function createPickupOnlyAPI(array $data, ...$params): object
    {
        try {
            $trial = $params['trial'] ?? 1;
            Log::info("Trial {$trial} Started: ");
            $pickup = Http::withHeaders(['Content-Type' => 'application/json'])
                ->post($this->config['JSON_CREATE_PICKUP'], $data['pickup'])->object();

            if (!$pickup->HasErrors) {
                $res = (object)['pickup' => $pickup, 'success' => true];
                $this->formattedResponse = json_decode(json_encode($res), true);
                return $res;
            }

            $err = $pickup->Notifications;
            Log::info("Trial {$trial} Pickup Notifications: ", (array) $pickup->Notifications);

            $errsArr = (is_array($err)) ? collect($err) : [$err->Code];
            $errCodesArr = (is_array($err)) ? $errsArr->pluck('Code')->toArray() : [$err->Code];
            $res = (object) ['pickup' => $pickup, 'success' => false, 'errCodes' => $errCodesArr, 'errors' => $errsArr];
            $this->formattedResponse = json_decode(json_encode($res), true);
            return $res;
        } catch (\Throwable $th) {
            Log::error("PICKUP Exception LINE 608:", (array)$th);
            $errResp = (object) ['success' => false,  'errCodes' => [$th->getMessage()], 'errors' => [$th->getMessage()]];
            $this->formattedResponse = json_decode(json_encode($errResp), true);
            return $errResp;
        }
    }


    private function handleShipmentCreation($res)
    {
        $response = json_decode(json_encode($res), true);
        $ps = Arr::get($response, 'Shipments.0') ?? Arr::get($response, 'pickup.ProcessedPickup.ProcessedShipments.0', []);
        $awbNo = Arr::get($ps, 'ID');
        $labelUrl =  Arr::get($ps, 'ShipmentLabel.LabelURL');
        $label = $this->getPdfLabel($awbNo, $labelUrl);
        $pickupId =  Arr::get($response, 'pickup.ProcessedPickup.ID');
        $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $label,  $pickupId);
    }

    private function getPdfLabel(string $awb, ?string $label = NULL): ?string
    {
        try {
            $awbFile = Http::accept('application/pdf')->get($label);
            return PdfSourceType::fromResponse()->getContent($awbFile)->getLabel($awb);
        } catch (\Throwable $th) {
            return NULL;
        }
    }

    protected function getRateAPI(mixed $data, ...$params): float
    {
        $url = 'https://ws.aramex.net/ShippingAPI.V2/RateCalculator/Service_1_0.svc/json/CalculateRate';
        $service =  CarrierService::resolveInstance($data['carrier_service_id']);
        $rateRequest = new GetRateRequest($data, $service);
        $rate_res = Http::acceptJson()->withHeaders(['Content-Type' => 'application/json'])
            ->post($this->config['JSON_GET_RATE'] ?? $url, $rateRequest->getRequestArray())->object();

        return ceil($rate_res->TotalAmount->Value ?? $service->base_cc_price);
    }
}
