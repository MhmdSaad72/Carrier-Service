<?php

declare(strict_types=1);

namespace App\Integrations\Smsa;

use App\Contracts\RequestInterface;
use App\Integrations\Smsa\Requests\ApiRequest;
use App\Integrations\Smsa\Requests\PalletRequest;
use App\Integrations\Smsa\Requests\WsdlRequest;
use App\Models\CarrierService;

class SmsaServiceRequestFormatter implements RequestInterface
{
    protected ?array $config;
    protected ?string $driver;
    protected RequestInterface $handler;


    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->config = $this->carrier_service?->service_config;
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
        $this->handler = match (true) {
            ($this->carrier_service->slug == 'smsa_dom_dry_stddlv_stdwt' && $this->config['WSDL_CREATE_ENABLED']) => new WsdlRequest($this->rawData, $this->carrier_service),
            $this->carrier_service->slug == 'smsa_dom_cold_stddlv_stdwt' => new WsdlRequest($this->rawData, $this->carrier_service),
            $this->carrier_service->slug == 'smsa_dom_dry_stddlv_hvywt' => new PalletRequest($this->rawData),
            default => new ApiRequest($this->rawData),
        };
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }
}
