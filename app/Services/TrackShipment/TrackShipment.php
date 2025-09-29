<?php

declare(strict_types=1);

namespace App\Services\TrackShipment;

use App\Contracts\TrackShipmentInterface;
use App\Integrations\CSrvClientFactory;
use App\Models\CarrierService;
use Hypervel\Support\Facades\Log;

class TrackShipment
{
    protected TrackShipmentInterface $carrierHandler;
    private array $client = [];
    private array $response = [];

    public function __construct(array $trackingRequests = [])
    {
        try {
            $this->setClientHandler($trackingRequests);
            if (empty($this->client)) {
                throw new \Exception('Shipping Carrier Client Is Not Defined');
            }
        } catch (\Throwable $th) {
            Log::critical('Track Shipment Error With Undefined Client: ' . $th->getMessage(), ['exception' => $th]);
            throw $th;
        }
    }

    public static function trackShipment(array $trackingRequests, ...$params): self
    {
        $instance = new self($trackingRequests);
        $tracking_numbers = array_unique($instance->client['tracking_numbers']);
        $client = $instance->client['client'];

        foreach ($tracking_numbers as  $tNo) {
            $client?->trackShipment("{$tNo}", ...$params);
            $instance->response[$tNo] = $client?->getResponseFormatter();
        }
        return $instance;
    }

    protected function getService(string|int|null $carrier_service = null): ?CarrierService
    {
        if ($carrier_service) return CarrierService::resolveInstance($carrier_service);
        return null;
    }

    protected function setClientHandler(array $trackingRequests = [])
    {
        $service = $this->getService($trackingRequests['carrier_service_id']);
        if (!$service) return;


        $client = CSrvClientFactory::detectClientByService($service, 'track');
        $tracking_numbers = $client ? data_get($trackingRequests, $client->tracking_key ?? 'tracking_numbers') : null;

        if ($tracking_numbers) {
            $this->client =  ['tracking_numbers' => $tracking_numbers, 'client' => $client];
        }
    }

    public function getResponse(): ?array
    {
        return array_map(fn($value) => $value?->toArray(), $this->response);
    }
}
