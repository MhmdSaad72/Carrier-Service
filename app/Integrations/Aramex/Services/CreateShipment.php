<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Services;

use App\Contracts\CreateShipmentInterface;
use App\Integrations\Aramex\Traits\AramexApiTrait;
use App\Integrations\Aramex\Traits\AramexClientTrait;
use App\Integrations\Aramex\Traits\AramexSoapTrait;
use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\HttpResponse;


class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    use AramexClientTrait;
    use AramexApiTrait;
    use AramexSoapTrait;
    use CarrierCreateShipmentTrait;
    use HttpResponse;
    private mixed $cSoapClient;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->cSoapClient = $this->driver !== 'API' ? initSoapClient($this->config['CREATE_WSDL_CLIENT']) : null;
    }


    public function createPickupWithShipment(array $data, ...$params): ShipmentResponseFormatter
    {
        return $this->driver == 'API' ? $this->createPickupWithShipmentAPI($data, ...$params) : $this->createPickupWithShipmentSoap($data, ...$params);
    }

    public function createReturnPickupWithShipment(array $data, ...$params): ShipmentResponseFormatter
    {
        return $this->createPickupWithShipment($data, $params);
    }

    public function createShipmentOnly(array $data, ...$params)
    {
        return $this->driver == 'API' ? $this->createShipmentOnlyAPI($data, ...$params) : $this->createShipmentOnlySoap($data, ...$params);
    }

    public function createReturnShipmentOnly(array $data, ...$params)
    {
        return $this->createShipmentOnly($data, $params);
    }

    public function createPickupOnly(array $data, ...$params): object
    {
        return $this->driver == 'API' ? $this->createPickupOnlyAPI($data, ...$params) : $this->createPickupOnlySoap($data, ...$params);
    }

    public function getRate(mixed $data, ...$params): float
    {
        return $this->driver == 'API' ? $this->getRateAPI($data, ...$params) : $this->getRateSoap($data, ...$params);
    }
}
