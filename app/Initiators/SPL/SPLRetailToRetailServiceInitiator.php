<?php

declare(strict_types=1);

namespace App\Initiators\SPL;

use App\Models\Carrier;
use App\ShipmentServicesHandlers\Enums\OptionalRequiredPreventedEnum;
use App\ShipmentServicesHandlers\Objects\AvailabilityOptions;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class SPLRetailToRetailServiceInitiator extends SPLServiceInitiator implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'spl';
    public const SERVICE_SLUG = 'spl_dom_dry_stddlv_stdwt_retail_to_retail';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::updateOrCreate(['carrier' => 'spl'], [
            'carrier' => 'spl',
            'logo' => 'spl.png',
            'user_label_en' => 'SPL',
            'user_label_ar' => 'سبل',
        ]);
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [['seeder_path' => self::getSeederPath('spl/SPLBranchesSeeder.php'), 'queue' => true]];
    }


    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'SPL Std Retail To Retail';
    }

    public function getLabelAr(): string
    {
        return 'سبل شحن عادي - من الفرع للفرع';
    }

    public function getLabelEn(): string
    {
        return 'SPL Standard - Retail To Retail';
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public function getIsActive(): bool
    {
        return true;
    }


    public function getIsReturnService(): bool
    {
        return true;
    }

    public function getRequirements(): ServiceRequirementsSpecs
    {
        return new ServiceRequirementsSpecs(OptionalRequiredPreventedEnum::OPTIONAL, multi_consignees_supported: false);
    }

    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(15, max_permitted_weight: 90, max_parcels_count: 3, max_parcel_weight: 30);
    }


    public function getServiceConfig(): ?array
    {
        $serviceConfig = self::serviceConfig();
        $serviceConfig['receiver_address_type_id'] = ['3', '4'];
        return $serviceConfig;
    }


    public function getBranchesOpts(): ?ServiceBranchesOpts
    {
        return new ServiceBranchesOpts(
            true,
            true,
            true,
            required_for_consignee: true,
            format: 'relation_by_carrier',
            stored_in_drop_off_branches: false,
            branches_values_callback: null
        );
    }



    public function getAvDeliveryLocations(): array
    {
        // IN ShipServiceBuilder::AV_DELIVERY_LOC
        return ['branch'];
    }

    public function getAvailablityOptions(): AvailabilityOptions
    {
        return new AvailabilityOptions(stores_integrations_available: false);
    }
}
