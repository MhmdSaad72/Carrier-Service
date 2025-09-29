<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use App\Models\City;
use Hyperf\Contract\Arrayable;

class ServiceDropOffBranch implements Arrayable
{
    use MakeObjectTrait;

    public City $city;
    public ?City $parent_city;
    public string $city_name_en;
    public string $city_name_ar;
    public ?Location $location;

    public function __construct(
        public string $label,
        public string $address,
        public ?string $sa_short_address = null,
        null|string|int|City $city,
        null|string|int|City $parent_city,
        array|null|Location $location = null
    ) {
        $this->resolveLocation($location);
        $this->city = City::resolveInstance($city);
        $this->parent_city = City::resolveInstance($parent_city) ?? $this->city?->parent_city;
        if (empty($this->city) && !empty($this->location)) {
            $this->city = City::resolveInstance($this->location->city_id);
            $this->parent_city = $this->city?->parent_city;
        }
    }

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
            'label' => $this->label,
            'city_id' =>  $this->city?->id,
            'city' =>  $this->city,
            'parent_city' => $this->parent_city,
            'parent_city_id' => $this->parent_city?->id,
            'address' => $this->address,
            'location' => $this->location?->toArray(),
            'sa_short_address' => $this->sa_short_address,
        ];
    }

    public function resolveLocation(Location|array|\stdClass|null $location): void
    {
        $this->location = Location::make($location);
    }
}
