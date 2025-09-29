<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Requests;

use App\Models\Carrier;
use App\Models\CarrierService;
use App\Traits\CarrierAuthentication;

class RequestManager
{
    use CarrierAuthentication;

    protected ?array $config;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->carrier_service = $this->carrier_service ?? $this->resolveCarrierService($this->rawData);
        $this->config = $this->carrier_service?->service_config;
        if (data_get($this->rawData, 'shipment_direction') == 'return' && $this->carrier_service->slug == 'smsa_dom_dry_stddlv_stdwt') {
            $this->config['create_awb_url'] = str_replace(['b2c'], 'c2b', $this->config['create_awb_url']);
            $this->config['query_awb'] = str_replace(['b2c'], 'c2b', $this->config['query_awb']);
        }
    }

    protected function resolveCarrierService(array $rawData): ?CarrierService
    {
        $srv = CarrierService::resolveInstance($this->rawData['carrier_service_id'] ?? $this->rawData['carrier_service_slug']);
        if (!empty($srv)) return $this->carrier_service = $srv;
        $carrier = Carrier::resolveInstance($this->rawData['carrier_id'] ?? $this->rawData['shipping_company']);
        if (!empty($carrier)) {
            return (!empty($this->rawData['shipping_types']))
                ? ($carrier->findServiceByTypes($this->rawData['shipping_types']) ?? $carrier->getDefaultService())
                : $carrier->getDefaultService();
        }
        throw new \Exception('Invalid or empty carrier or service');
    }


    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * @return void
     */
    protected function setConfig()
    {
        if ($this->carrier_service?->slug == 'smsa_dom_dry_stddlv_stdwt') {
            $customContractsConfig = data_get($this->rawData, 'contract_credentials', []);
            $this->config = array_replace($this->config, $customContractsConfig ?? []);
        }
    }
}
