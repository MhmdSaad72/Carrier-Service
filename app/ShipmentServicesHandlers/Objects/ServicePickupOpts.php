<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class ServicePickupOpts implements Arrayable
{
    use MakeObjectTrait;


    public function __construct(
        public bool $available = false,
        public float $fees = 0,
        public int $min_shipments_count = 1,
        public bool $pickup_creation_available = false,
        public ?string $handler_class = null,
        public bool $branch_dropoff_available = true
    ) {
        if (isset($this->handler_class) && !class_exists($this->handler_class)) throw new \Exception('Handler class not found');
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'available' => $this->available,
            'fees' => $this->fees,
            'min_shipments_count' => $this->min_shipments_count,
            'pickup_creation_available' => $this->pickup_creation_available,
            'branch_dropoff_available' => $this->branch_dropoff_available,
            'handler_class' => $this->handler_class
        ];
    }

    public function __invoke(): array
    {
        return $this->toArray();
    }
}
