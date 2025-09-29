<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class ServiceBranchesOpts implements Arrayable
{
    use MakeObjectTrait;
    protected ?string $pickup_location = null;
    protected ?string $delivery_location = null;
    public const AV_BRANCHES_FORMATS = [null, 'url', 'array', 'relation_by_carrier', 'relation_by_service'];

    public function __construct(
        public bool $load_for_shipper = true, //if service pickup === branch
        public bool $load_for_consignee = false, // if service delivery === branch
        public bool $required_for_shipper = false,
        public bool $required_for_consignee = false,
        public ?string $format = null, // In AV_BRANCHES_FORMATS Array,
        public bool $stored_in_drop_off_branches = false, // if true - value will be stored in drop_off_branches else get via callback
        public ?string $branches_values_callback = null, //null if url or array (list) may be stored directly on drop_off_branches
        public ?array $callback_parameters = null, //contains request field names to pass to callback
    ) {}

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'load_for_shipper' => $this->load_for_shipper,
            'load_for_consignee' => $this->load_for_consignee,
            'format' => $this->format,
            'required_for_shipper' => $this->required_for_shipper,
            'required_for_consignee' => $this->required_for_consignee,
            'stored_in_drop_off_branches' => $this->stored_in_drop_off_branches,
            'branches_values_callback' => $this->branches_values_callback,
            'callback_parameters' => array_merge($this->callback_parameters ?? [],  ['city', 'city_id', 'sa_short_address', 'search'])
        ];
    }

    public function __invoke(): array
    {
        return $this->toArray();
    }

    public function setPickupLocation(string $pickup_location): void
    {
        if (!in_array($pickup_location, ['home', 'branch'])) {
            throw new \Exception('Invalid pickup location');
        }
        $this->pickup_location = $pickup_location;
    }

    public function setDeliveryLocation(string $delivery_location): void
    {
        if (!in_array($delivery_location, ['home', 'branch'])) {
            throw new \Exception('Invalid delivery location');
        }
        $this->delivery_location = $delivery_location;
    }
}
