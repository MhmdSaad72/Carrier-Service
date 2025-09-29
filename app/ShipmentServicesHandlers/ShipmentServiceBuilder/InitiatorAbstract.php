<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ShipmentServiceBuilder;

use App\Models\Carrier;
use App\Models\CarrierService;
use App\ShipmentServicesHandlers\Enums\OptionalRequiredPreventedEnum;
use App\ShipmentServicesHandlers\Objects\AvailabilityOptions;
use App\ShipmentServicesHandlers\Objects\DualLangObj;
use App\ShipmentServicesHandlers\Objects\FeatureNote;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesData;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use Hypervel\Support\Facades\Log;

abstract class InitiatorAbstract
{
    protected Carrier $carrier;
    protected array $attributes;
    protected const INITIATOR_PATH = 'app/Initiators/';

    public function __construct(Carrier $carrier, $attributes = [])
    {
        $this->attributes = $attributes;
        $this->carrier = $carrier;
    }

    abstract function getSlug(): string;
    abstract function getServiceCategories(): array;
    abstract function getHandlerClass(): string;
    abstract function getIsDefault(): bool;
    abstract function getPickupFromCustomers(): ServicePickupOpts;
    abstract function getOdaConfig(): ServiceODAOpts;

    public static function getSeederPath(string $path): string
    {
        return "database/seeders/{$path}";
    }

    public function buildNewService(): array
    {
        $arr['carrier_id'] = $this->attributes['carrier_id'] ?? $this->getCarrierId();
        $arr['slug'] = $this->attributes['slug'] ?? $this->getSlug();
        $arr['name'] = $this->attributes['name'] ?? $this->getName();
        $arr['label_en'] = $this->attributes['label_en'] ?? $this->getLabelEn();
        $arr['label_ar'] = $this->attributes['label_ar'] ?? $this->getLabelAr();
        $arr['description'] = $this->attributes['description'] ?? $this->getDescription();
        $arr['logo'] = $this->attributes['logo'] ?? $this->getLogo();
        $arr['service_categories'] = $this->attributes['service_categories'] ?? $this->getServiceCategories();
        $arr['service_config'] = $this->attributes['service_config'] ?? $this->getServiceConfig();
        $arr['handler_class'] = $this->attributes['handler_class'] ?? $this->getHandlerClass();
        $arr['is_default'] = $this->attributes['is_default'] ?? $this->getIsDefault();
        $arr['is_international'] = $this->attributes['is_international'] ?? $this->getIsInternational();
        $arr['is_active'] = $this->attributes['is_active'] ?? $this->getIsActive();
        $arr['base_cc_price'] = $this->attributes['base_cc_price'] ?? $this->getBaseCcPrice();
        $arr['base_cod_price'] = $this->attributes['base_cod_price'] ?? $this->getBaseCodPrice();
        $arr['cod_available'] = $this->attributes['cod_available'] ?? $this->getCodAvailable();
        $arr['sys_config_id']  = $this->attributes['sys_config_id'] ?? $this->getSysConfigId();
        $arr['service_notes']  = $this->attributes['service_notes'] ?? $this->getServiceNotes();
        $arr['coverage_type']  = $this->attributes['coverage_type'] ?? $this->getCoverageType();
        $arr['is_return_available'] = $this->attributes['is_return_available'] ?? $this->getIsReturnAvailable();
        $arr['is_return_service'] = $this->attributes['is_return_service'] ?? $this->getIsReturnService();
        $arr['return_service_id'] = $this->attributes['return_service_id'] ?? $this->getReturnServiceId();
        $arr['pickup_from_customers'] = $this->attributes['pickup_from_customers'] ?? $this->getPickupFromCustomers();
        $arr['drop_off_branches'] = $this->attributes['drop_off_branches'] ?? $this->getDropOffBranches();
        $arr['av_delivery_loc'] = $this->attributes['av_delivery_loc'] ?? $this->getAvDeliveryLocations();
        $arr['branches_opts'] = $this->attributes['branches_opts'] ?? $this->getBranchesOpts();
        $arr['weight'] = $this->attributes['weight'] ?? $this->getWeight();
        $arr['requirements'] = $this->attributes['requirements'] ?? $this->getRequirements();
        $arr['servicable_areas_ids'] = $this->attributes['servicable_areas_ids'] ?? $this->getServiceableAreasIds();
        $arr['initiator_class'] = $this->getInitiatorClass();
        $arr['is_showable'] = $this->attributes['is_showable'] ?? $this->getIsShowable();
        $arr['is_shipping_service'] = $this->attributes['is_shipping_service'] ?? $this->getIsShippingService();
        $arr['oda_config'] = $this->attributes['oda_config'] ?? $this->getOdaConfig();
        $arr['status_mapping_object'] = $this->attributes['status_mapping_object'] ?? $this->getStatusMappingObject();
        $arr['availablity_options'] = $this->attributes['availablity_options'] ?? $this->getAvailablityOptions();
        //Log::info($arr['slug'] . ": ", [$arr['requirements']]);
        $builder = new ShipServiceBuilder($arr);
        return $builder->insertIntoDB();
    }


    public function getInitiatorClass(): string
    {
        return (new \ReflectionClass($this))->getName();
    }

    public function getCarrierId(): int
    {
        return $this->carrier->id;
    }

    public function getName(): string
    {
        return $this->carrier->carrier;
    }


    public function getLabelEn(): string
    {
        return $this->carrier->user_label_en;
    }

    public function getLabelAr(): string
    {
        return $this->carrier->user_label_ar;
    }

    public function getDescription(): array|DualLangObj|null
    {
        if (empty($this->carrier->user_description_en) && empty($this->carrier->user_description_ar)) {
            return null;
        }
        return new DualLangObj($this->carrier->user_description_ar, $this->carrier->user_description_en);
    }

    public function getLogo(): string|null
    {
        return $this->carrier->logo_img;
    }


    public function getIsInternational(): bool
    {
        return false;
    }

    public function getIsActive(): bool
    {
        return true;
    }

    public function getIsShowable(): bool
    {
        return true;
    }

    public function getBaseCcPrice(): float|null
    {
        return $this->carrier->cc_price;
    }

    public function getBaseCodPrice(): float|null
    {
        return $this->carrier->cod_price;
    }

    public function getCodAvailable(): bool
    {
        return true;
    }

    public function getSysConfigId(): int|null
    {
        return null;
    }


    public function getCoverageType(): string
    {
        return 'cities_based';
        //serviceable_areas_based
    }

    public function getServiceNotes(): ?ServiceNotes
    {
        return null;
    }


    public function getIsReturnAvailable(): bool
    {
        return true;
    }

    /**
     * @return bool
     */
    public function getIsShippingService(): bool
    {
        return true;
    }

    public function getIsReturnService(): bool
    {
        return false;
    }

    public function getReturnServiceId(): int|null
    {
        // To Be Implemented & consider Updating
        return ($this->getIsReturnService()) ? CarrierService::where('slug', $this->attributes['slug'] ?? $this->getSlug())->first()?->id : null;
    }

    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs();
    }

    public function getRequirements(): ServiceRequirementsSpecs
    {
        return new ServiceRequirementsSpecs(OptionalRequiredPreventedEnum::OPTIONAL);
    }

    public function getServiceableAreasIds(): array|null
    {
        return null;
    }

    public function getStatusMappingObject(): array|null
    {
        return null;
    }

    public function getServiceConfig(): array|null
    {
        return null;
    }


    public function getBranchesOpts(): ?ServiceBranchesOpts
    {
        return null;
    }

    public function getDropOffBranches(): ?ServiceBranchesData
    {
        return null;
    }

    public function getAvDeliveryLocations(): array
    {
        // IN ShipServiceBuilder::AV_DELIVERY_LOC
        return ['home'];
    }

    public function getAvailablityOptions(): AvailabilityOptions
    {
        return new AvailabilityOptions();
    }


    public function getFeaturesNotess(int $deliveryTypeId, ?int $deliveryTimeId, ?int $temperatureCategoryId, ?int $stdWeightId): array
    {
        $featureNotes = [];


        $this->addDeliveryFeatureNotes($deliveryTypeId, $deliveryTimeId, $featureNotes);

        if ($temperatureCategoryId !== null) {
            $this->addTemperatureFeatureNotes($temperatureCategoryId, $featureNotes);
        }

        if ($stdWeightId !== null) {
            $this->stdWeightIdNotes($stdWeightId, $featureNotes);
        }

        return $featureNotes;
    }


    /*
        1 --> Domestic
        2 --> International 
        3 --> Standard Delivery 
        4 --> Same Day 
        5 --> Odd Delivery 
        6 --> Dry 
        7 --> Cold 
    */
    protected function addDeliveryFeatureNotes(int $deliveryTypeId, ?int $deliveryTimeId, array &$featureNotes): void
    {
        if ($deliveryTypeId === 2) {
            $featureNotes[] = FeatureNote::createInternationalDeliveryNote();
        } elseif ($deliveryTypeId === 1 && $deliveryTimeId !== null) {
            switch ($deliveryTimeId) {
                case 3:
                    $featureNotes[] = FeatureNote::createStandardDeliveryNote();
                    break;
                case 4:
                    $featureNotes[] = FeatureNote::createSameDayDeliveryNote();
                    break;
                case 5:
                    $featureNotes[] = FeatureNote::createOddDeliveryNote();
                    break;
                default:
                    $featureNotes[] = FeatureNote::createDefaultDeliveryNote();
                    break;
            }
        }
    }


    protected function addTemperatureFeatureNotes(int $temperatureCategoryId, array &$featureNotes): void
    {
        switch ($temperatureCategoryId) {
            case 6:
                $featureNotes[] = FeatureNote::createDryShippingNote();
                break;
            case 7:
                $featureNotes[] = FeatureNote::createColdShippingNote();
                break;
        }
    }

    protected function stdWeightIdNotes(int $stdWeightId, array &$featureNotes): void
    {
        switch ($stdWeightId) {
            case 8:
                $featureNotes[] = FeatureNote::createStandardWeightNote();
                break;
            case 9:
                $featureNotes[] = FeatureNote::createHeavyWeightNote();
                break;
        }
    }
}
