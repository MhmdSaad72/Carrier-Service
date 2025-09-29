<?php

declare(strict_types=1);

namespace App\Integrations;

use App\Contracts\CreateShipmentInterface;
use App\Contracts\CSrvClientInterface;
use App\Contracts\RequestInterface;
use App\Contracts\TrackShipmentInterface;
use App\Enums\PdfSourceType;
use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\HttpResponse;
use Hypervel\Support\Collection;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

abstract class ServiceClientAbstract implements CSrvClientInterface
{
    use HttpResponse;
    use CarrierCreateShipmentTrait;
    protected string $create_handler_class = '';
    protected string $track_handler_class = '';
    protected string $request_formatter_class = '';
    public string $tracking_key = 'tracking_numbers';

    protected CreateShipmentInterface|TrackShipmentInterface $handler;

    protected ?RequestInterface $data;
    protected bool $isPayloadSet = false;
    protected bool $isTrackSet = false;
    protected ?CarrierService $carrier_service;

    public function __construct(protected string $initiateFor = 'create', CarrierService|int|string|null $carrier_service = null)
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
        $this->handler = ($this->initiateFor == 'create')
            ? new ($this->create_handler_class)($this->carrier_service)
            : new ($this->track_handler_class)($this->carrier_service);
    }

    public function setService(CarrierService|int|string $carrier_service): void
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
        $this->handler->setService($this->carrier_service);
    }
    public function setCreationData(array $data): void
    {
        $this->data = new ($this->request_formatter_class)($data, $this->carrier_service);
        Log::info("Request Data: ", $this?->data->getRawData());
        $this->isPayloadSet = true;
    }

    public function handleCreationReq(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception('No Payload Data Has Been Set.');
        }
        # Auto Detect
        $availableLocations = $this->carrier_service?->av_delivery_loc ?? [];
        $isHomeDelivery = in_array('home', $availableLocations);
        $isBranchDelivery = in_array('branch', $availableLocations);
        $isReturn = data_get($this?->data->getRawData(), 'shipment_direction', 'shipment') == 'return';

        return match (true) {
            !$isReturn && $isHomeDelivery => $this->createPickupWithShipment(...$params),
            !$isReturn && $isBranchDelivery => $this->createShipment(...$params),
            $isReturn && $isHomeDelivery => $this->createReturnPickupWithShipment(...$params),
            $isReturn && $isBranchDelivery => $this->createReturnShipment(...$params),
            default => throw new \Exception('Unable to resolve shipment creation strategy.'),
        };
    }

    public function getResponseFormatter(): ShipmentResponseFormatter|TrackingResponseFormatter|array
    {
        if (!$this->isPayloadSet && !$this->isTrackSet) {
            throw new \Exception("You must call withPayload() or trackShipment() before calling getResponseFormatter().");
        }
        return $this->handler->getResponseFormatter();
    }

    /**
     * @param ...$params
     * @return array|object|null
     */
    public function createShipment(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception("No Payload Data Has Been Set.");
        }
        if (!method_exists($this->handler, 'createShipmentOnly')) {
            throw new \Exception('Method createShipmentOnly not found in handler.');
        }
        $this->handler->createShipmentOnly($this->data?->getRequestArray(), ...$params);
        return $this;
    }
    /**
     * @param ...$params
     * @return array|object|null
     */
    public function createReturnShipment(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception("No Payload Data Has Been Set.");
        }
        if (!method_exists($this->handler, 'createReturnShipment')) {
            throw new \Exception('Method createReturnShipment not found in handler.');
        }
        $this->handler->createReturnShipmentOnly($this->data?->getReturnRequestArray(), ...$params);
        return $this;
    }
    /**
     * @param ...$params
     * @return self
     */
    public function createPickupWithShipment(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception("No Payload Data Has Been Set.");
        }
        if (!method_exists($this->handler, 'createPickupWithShipment')) {
            throw new \Exception('Method createPickupWithShipment not found in handler.');
        }
        $this->handler->createPickupWithShipment($this->data?->getRequestArray(), ...$params);
        return $this;
    }
    /**
     * @param ...$params
     * @return self
     */
    public function createReturnPickupWithShipment(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception("No Payload Data Has Been Set.");
        }
        if (!method_exists($this->handler, 'createPickupWithReturnShipment')) {
            throw new \Exception('Method createPickupWithReturnShipment not found in handler.');
        }
        $this->handler->createReturnPickupWithShipment($this->data?->getReturnRequestArray(), ...$params);
        return $this;
    }

    /**
     * @param ...$params
     * @return self
     */
    public function createPickupOnly(...$params): CSrvClientInterface
    {
        if (!$this->isPayloadSet) {
            throw new \Exception("No Payload Data Has Been Set.");
        }
        if (!method_exists($this->handler, 'createPickupOnly')) {
            throw new \Exception('Method createPickupOnly not found in handler.');
        }
        $this->handler->createPickupOnly($this->data?->getRequestArray(), ...$params);
        return $this;
    }

    /**
     * @param mixed $awb
     * @param $user
     * @return self
     */
    public function trackShipment(string $awb, ...$params): CSrvClientInterface
    {
        $this->handler->trackShipment($awb, ...$params);
        $this->isTrackSet = true;
        return $this;
    }

    /**
     * @param mixed $awb
     * @return string
     */
    public function getPDFLabel(): ?string
    {
        if (!$this->handler->getResponseFormatter() instanceof ShipmentResponseFormatter) return null;
        $formattedResponse = $this->handler->getResponseFormatter();
        $responseData = $formattedResponse->toArray();
        $awbFile = Http::accept('application/pdf')->get($responseData['label']);
        return  PdfSourceType::fromResponse()->getContent($awbFile)->getLabel($responseData['awb']);
    }

    /**
     * @param $data
     * @param $user
     * @param ...$params
     * @return float
     */
    public function getRate(mixed $data, ...$params): float
    {
        if (method_exists($this->handler, 'getRate')) {
            return $this->handler->getRate($data, ...$params);
        }
        return 00.00;
    }

    /**
     * @param $data
     * @param $user
     * @param ...$params
     * @return float
     */
    public function getPickupRate($data, ...$params): float
    {
        if (method_exists($this->handler, 'getPickupRate')) {
            return $this->handler->getPickupRate($data, ...$params);
        }
        return 00.00;
    }

    /**
     * @param $city
     * @param $country
     * @return float
     */
    public function getBranches(array $params = []): array|Collection|null
    {
        if (method_exists($this->handler, 'getBranches')) {
            return $this->handler->getBranches($city = null, $country = null);
        }
        return $this->carrier_service->serviceBranches($params);
    }

    public function getServiceLogo(): ?string
    {
        return $this->carrier_service->logo;
    }

    public function getHandler(): CreateShipmentInterface|TrackShipmentInterface
    {
        return $this->handler;
    }

    public function getTrackingKey(): string
    {
        return $this->tracking_key;
    }
}
