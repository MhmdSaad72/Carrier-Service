<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use App\ShipmentServicesHandlers\Enums\OptionalRequiredPreventedEnum;
use Hyperf\Contract\Arrayable;

class ServiceRequirementsSpecs implements Arrayable
{
    use MakeObjectTrait;

    public function __construct(
        public mixed $shipper_location_required = OptionalRequiredPreventedEnum::OPTIONAL,
        public mixed $consignee_location_required_via_wapp = OptionalRequiredPreventedEnum::PREVENTED,
        public mixed $show_dimensions_fields = OptionalRequiredPreventedEnum::OPTIONAL,
        public bool $require_insurance_credit = false,
        public bool $multi_consignees_supported = true,
        public bool $consignee_address_required = true,
        public bool $has_dynamic_pricing = false, // Wll not be shown for plan pricing
        public float $max_allowed_cod_amount = 15000
    ) {
        $this->setShipperLocVal();
        $this->setConsigneeLocViaWapp();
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
            'shipper_location_required' => $this->shipper_location_required,
            'consignee_location_required_via_wapp' => $this->consignee_location_required_via_wapp,
            'multi_consignees_supported' => $this->multi_consignees_supported,
            'show_dimensions_fields' => $this->show_dimensions_fields,
            'require_insurance_credit' => $this->require_insurance_credit,
            'consignee_address_required' => $this->consignee_address_required,
            'has_dynamic_pricing' => $this->has_dynamic_pricing,
            'max_allowed_cod_amount' => $this->max_allowed_cod_amount
        ];
    }

    public function setShipperLocVal(): void
    {
        $shipper_location_required = $this->shipper_location_required;

        if (is_numeric($shipper_location_required)) {
            $shipper_location_required = boolval((int)$shipper_location_required);
        }
        if (is_bool($shipper_location_required)) {
            $this->shipper_location_required = $shipper_location_required
                ? OptionalRequiredPreventedEnum::REQUIRED->value
                : OptionalRequiredPreventedEnum::OPTIONAL->value;
            return;
        }

        if (in_array($shipper_location_required, OptionalRequiredPreventedEnum::getValues())) {
            $this->shipper_location_required = $shipper_location_required;
            return;
        }

        if ($shipper_location_required instanceof OptionalRequiredPreventedEnum) {
            $this->shipper_location_required = $shipper_location_required->value;
        }
    }

    private function setConsigneeLocViaWapp()
    {
        $consignee_location_required_via_wapp = $this->consignee_location_required_via_wapp;
        if (is_numeric($consignee_location_required_via_wapp)) {
            $consignee_location_required_via_wapp = boolval((int)$consignee_location_required_via_wapp);
        }
        if (is_bool($consignee_location_required_via_wapp)) {
            $this->consignee_location_required_via_wapp = $consignee_location_required_via_wapp
                ? OptionalRequiredPreventedEnum::OPTIONAL->value
                : OptionalRequiredPreventedEnum::PREVENTED->value;
            return;
        }

        if (in_array($consignee_location_required_via_wapp, OptionalRequiredPreventedEnum::getValues())) {
            $this->consignee_location_required_via_wapp = $consignee_location_required_via_wapp;
            return;
        }

        if ($consignee_location_required_via_wapp instanceof OptionalRequiredPreventedEnum) {
            $this->consignee_location_required_via_wapp = $consignee_location_required_via_wapp->value;
        }
    }
}
