<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Traits;

use App\ResponseFormatters\ShipmentResponseFormatter;
use Hypervel\Support\Facades\Log;

trait AramexSoapTrait
{
    public function createPickupWithShipmentSoap(array $data, ...$params): ShipmentResponseFormatter
    {
        try {
            $pickup = $this->createPickupOnly($data);
            $errsArr = [];
            if (isset($pickup['pickup']) && $pickup['pickup']->HasErrors) {
                $errsArr = array_map(function ($err) {
                    return is_string($err) ? $err : "{$err->Code}: {$err->Message}";
                }, (array) $pickup['pickup']->Notifications->Notification);
            } else {
                $errsArr = $pickup['errors'] ?? [];
            }

            if (isset($pickup['pickup']?->ProcessedPickup?->ProcessedShipments?->ProcessedShipment)) {
                $awbNo = $pickup['pickup']?->ProcessedPickup?->ProcessedShipments?->ProcessedShipment?->ID;
                $labelUrl = $pickup['pickup']?->ProcessedPickup?->ProcessedShipments?->ProcessedShipment?->ShipmentLabel?->LabelURL;
                $pickup_id = $pickup['pickup']?->ProcessedPickup?->ID ?? null;
                $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $labelUrl, $pickup_id, false);
                return $this->formattedResponse;
            }

            $res = $this->createShipmentOnly($data);
            if ($res instanceof \Throwable) throw $res;
            $awbNo = $res?->Shipments?->ProcessedShipment?->ID;
            $labelUrl = $res->Shipments->ProcessedShipment->ShipmentLabel->LabelURL;
            $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $labelUrl, null, false);
            return $this->formattedResponse;
        } catch (\Throwable $e) {
            Log::info("ARAMEX ERR: ", (array)$e);
            $msg = $e->getMessage();
            $errsArr = ((stripos(strtolower($msg), ' !!! ')) !== false) ? explode(' !!! ', $msg) : [$msg];
            $this->formattedResponse = ShipmentResponseFormatter::failure($errsArr, $msg);
            return $this->formattedResponse;
        }
    }

    public function  createPickupOnlySoap($data, ...$params): object
    {
        /* Try Two Times to handle day offs and working hours exceptions */
        try {
            $pickupArr = $data['pickup'];
            $pickup = $this->cSoapClient->CreatePickup($pickupArr);

            if (!$pickup->HasErrors) return $this->sendSuccess(['pickup' => $pickup]);
            $err = $pickup->Notifications->Notification;
            Log::info('First Pickup Notifications: ', (array) $pickup->Notifications);

            $errsArr = (is_array($err)) ? collect($err) : [$err->Code];
            $errCodesArr = (is_array($err)) ? $errsArr->pluck('Code')->toArray() : [$err->Code];

            $pickupAvailable = $this->handlePickupError($pickupArr, $errCodesArr);
            if ($pickupAvailable) {
                $pickup = $this->cSoapClient->CreatePickup($pickupArr);
            } else {
                return (object) ['pickup' => $pickup, 'success' => false,  'errors' => $errsArr];
            }

            if ($pickup->HasErrors == false) {
                Log::info('Pickup Created 2nd: ', json_decode(json_encode($pickup), true));
                return (object)['pickup' => $pickup, 'success' => true];
            }
            Log::info('Second Pickup Notifications: ', (array)$pickup->Notifications);

            $err = $pickup->Notifications->Notification;
            $errsArr = (is_array($err)) ? collect($err) : [$err->Code];
            $errCodesArr = (is_array($err)) ? $errsArr->pluck('Code')->toArray() : [$err->Code];
            $pickupAvailable = $this->handlePickupError($pickupArr, $errCodesArr);
            if ($pickupAvailable) {
                $pickup = $this->cSoapClient->CreatePickup($pickupArr);
            }

            if ($pickup->HasErrors == false) {
                Log::info('Pickup Created 3rd: ', json_decode(json_encode($pickup), true));
                return (object) ['pickup' => $pickup, 'success' => true];
            }

            Log::info('Third Pickup Notifications: ', (array)$pickup->Notifications);
            $err = $pickup->Notifications->Notification;
            $errsArr = (is_array($err)) ? collect($err) : [$err->Code];
            return (object) $this->sendSuccess(['success' => false, 'pickup' => $pickup,  'errors' => $errsArr]);
        } catch (\Throwable $th) {
            Log::error("ERROR - CREATE API PICKUP ONLY: ", (array)$th);
            return (object) $this->sendError($th->getMessage());
        }
    }

    public function createShipmentOnlySoap(array $data, ...$params)
    {
        try {
            $shipment = $data['shipment'];
            $shipment['Shipments']['Shipment']['PickupLocation'] = 'Reception desk';
            $res = $this->cSoapClient->CreateShipments($shipment);
            Log::info('SHIPMENT RESULT RES DATA', json_decode(json_encode($res), true));

            if (!isset($res->Shipments->ProcessedShipment)) {
                Log::error('PROCESSED SHIPMENT RESULT UNDEFINED RES DATA', json_decode(json_encode($res), true));
            }
            if ($res->HasErrors) {
                $msgs = [];
                foreach ($res->Shipments->ProcessedShipment->Notifications->Notification as $error_n) {
                    $msgs[] = is_string($error_n) ? $error_n : "{$error_n->Code}: {$error_n->Message}";
                }
                Log::info("ARAMEX WSDL CREATION ERROR:", (array)$res);
                throw new \Exception(join(' !!! ', $msgs));
            }
            return $res;
        } catch (\Throwable $th) {
            Log::error("ERROR - CREATE SOAP SHIPMENT ONLY: ", (array)$th);
            return $this->sendError($th->getMessage());
        }
    }

    protected function getRateSoap(array $data, ...$params): float
    {
        return 0.00;
    }
}
