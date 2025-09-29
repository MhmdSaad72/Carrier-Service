<?php

declare(strict_types=1);

namespace App\Services\CreateShipment;

use App\Contracts\CreateShipmentInterface;
use App\Contracts\CSrvClientInterface;
use App\Integrations\CSrvClientFactory;
use App\ResponseFormatters\ShipmentResponseFormatter;
use Hypervel\Support\Facades\Log;

class CreateShipment
{
    protected CreateShipmentInterface $carrierHandler;
    private ?CSrvClientInterface $client;
    private ShipmentResponseFormatter|array $response;

    public function __construct(protected array $rawData)
    {
        try {
            $this->client = CSrvClientFactory::detectClient($this->rawData);

            if (empty($this->client)) {
                throw new \Exception('Shipping Carrier Client Is Not Defined');
            }
            $this->client->setCreationData($this->rawData);
        } catch (\Throwable $th) {
            Log::critical('Create Shipment Error With Undefined Client: ' . $th->getMessage(), ['exception' => $th, 'data' => $rawData]);
            throw $th;
        }
    }

    public static function handleCreationReq(array $rawData, ...$params): self
    {
        try {
            $instance = new self($rawData);
            $instance->client = $instance->client->handleCreationReq($params);
            $instance->response = $instance->client->getResponseFormatter();
            return $instance;
        } catch (\Throwable $th) {
            Log::critical("AWB Creation Failed With Exception In HandleCreationReq: " . $th->getMessage(), ['exception' => $th, 'data' => $rawData]);
            throw $th;
        }
    }

    public static function createPickupWithShipment(array $rawData, ...$params): self
    {
        try {
            $instance = new self($rawData);
            $instance->client = $instance->client->createPickupWithShipment($params);
            $instance->response = $instance->client->getResponseFormatter();
            return $instance;
        } catch (\Throwable $th) {
            Log::critical("AWB Creation Failed With Exception In HandleCreationReq: " . $th->getMessage(), ['exception' => $th, 'data' => $rawData]);
            throw $th;
        }
    }


    public static function createPickup(array $rawData, ...$params): self
    {
        try {
            $instance = new self($rawData);
            $instance->client = $instance->client->createPickupOnly($params);
            $instance->response = $instance->client->getResponseFormatter();
            return $instance;
        } catch (\Throwable $th) {
            Log::critical("AWB Creation Failed With Exception In HandleCreationReq: " . $th->getMessage(), ['exception' => $th, 'data' => $rawData]);
            throw $th;
        }
    }

    public static function createShipment(array $rawData, ...$params): self
    {
        try {
            $instance = new self($rawData);
            $instance->client = $instance->client->createShipment($params);
            $instance->response = $instance->client->getResponseFormatter();
            return $instance;
        } catch (\Throwable $th) {
            Log::critical("AWB Creation Failed With Exception In HandleCreationReq: " . $th->getMessage(), ['exception' => $th, 'data' => $rawData]);
            throw $th;
        }
    }

    public function getResponse($asObject = true): ShipmentResponseFormatter|array|null
    {
        return ($asObject) ? $this->response : $this->response?->toArray();
    }
}
