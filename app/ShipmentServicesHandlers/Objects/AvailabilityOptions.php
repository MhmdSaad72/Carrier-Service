<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class AvailabilityOptions implements Arrayable
{
    use MakeObjectTrait;
    public function __construct(public bool $ui_available = true, public bool $stores_integrations_available = true) {}


    public function __invoke(): array
    {
        return $this->toArray();
    }
    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'ui_available' => $this->ui_available,
            'stores_integrations_available' => $this->stores_integrations_available
        ];
    }
}
