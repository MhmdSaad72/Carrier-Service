<?php


declare(strict_types=1);

namespace App\Integrations\Naqel\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;

class ShipmentManager extends BaseShipmentService
{
    protected \SoapClient $client;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->initiateSoapClient();
    }

    protected function initiateSoapClient(): void
    {
        $contextOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        $sslContext = stream_context_create($contextOptions);
        $this->client = new \SoapClient($this->config['WSDL_URL'], [
            'trace' => true,
            'exceptions' => true,
            'cache_wsdl' => WSDL_CACHE_BOTH,
            'stream_context' => $sslContext
        ]);
    }
}
