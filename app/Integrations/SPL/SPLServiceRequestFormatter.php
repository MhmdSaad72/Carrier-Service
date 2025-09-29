<?php

declare(strict_types=1);

namespace App\Integrations\SPL;

use App\Contracts\RequestInterface;
use App\Integrations\SPL\Requests\ApiRequest;
use App\Models\CarrierService;

class SPLServiceRequestFormatter implements RequestInterface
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

    protected function setHandler(): void
    {
        $this->handler =  new ApiRequest($this->rawData, $this->carrier_service);
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }
}
