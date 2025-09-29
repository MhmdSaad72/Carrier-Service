<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress;

use App\Contracts\RequestInterface;
use App\Integrations\JTExpress\Requests\ApiRequest;
use App\Models\CarrierService;

class JTExpressServiceRequestFormatter implements RequestInterface
{
    protected RequestInterface $handler;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->setHandler();
    }

    public function getRequestArray(): array
    {
        return $this->handler->getRequestArray();
    }

    public function getReturnRequestArray(): array
    {
        return $this->handler->getReturnRequestArray();
    }

    protected function setHandler(): void
    {
        $this->handler =  new ApiRequest($this->rawData, $this->carrier_service);
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }
}
