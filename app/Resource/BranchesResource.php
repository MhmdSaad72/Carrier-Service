<?php

declare(strict_types=1);

namespace App\Resource;

use Hyperf\Resource\Json\JsonResource;

class BranchesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'carrier_id' => $this->carrier_id,
            'carrier_service_id' => $this->carrier_service_id,
            'city_id' => $this->city_id,
            'country_id' => $this->country_id,
            'src_identifier' => $this->src_identifier,
            'label_ar' => $this->label_ar,
            'label_en' => $this->label_en,
            'address' => $this->address,
            'sa_short_address' => $this->sa_short_address,
            'location' => $this->location,
            'api_data' => $this->api_data,
            'is_shipper'  => (bool)$this->resource->is_shipper
        ];
    }
}
