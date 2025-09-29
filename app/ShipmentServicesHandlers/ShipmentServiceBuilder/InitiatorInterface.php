<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ShipmentServiceBuilder;

use App\ShipmentServicesHandlers\Objects\DualLangObj;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;

interface InitiatorInterface
{
    public function getCarrierId(): int;

    public function getName(): string;

    public function getSlug(): string;

    public function getLabelEn(): string;

    public function getLabelAr(): string;
    public function getDescription(): array|DualLangObj|null;

    public function getLogo(): string|null;

    public function getServiceCategories(): array;

    public function getHandlerClass(): ?string;

    public function getIsDefault(): bool;

    public function getIsInternational(): bool;

    public function getIsActive(): bool;

    public function getIsShowable(): bool;

    public function getBaseCcPrice(): float|null;

    public function getBaseCodPrice(): float|null;

    public function getCodAvailable(): bool;

    public function getSysConfigId(): int|null;

    public function getServiceNotes(): ?ServiceNotes;

    public function getCoverageType(): string;

    public function getIsReturnAvailable(): bool;

    public function getIsShippingService(): bool;
    public function getIsReturnService(): bool;

    public function getReturnServiceId(): int|null;

    public function getPickupFromCustomers(): ServicePickupOpts;
    public function getODAConfig(): ServiceODAOpts;

    public function getWeight(): ServiceWeightSpecs;

    public function getRequirements(): ServiceRequirementsSpecs;

    public function getServiceableAreasIds(): array|null;

    public function getInitiatorClass(): string;
}
