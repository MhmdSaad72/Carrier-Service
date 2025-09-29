<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class CategoryPresetObject implements Arrayable
{
    protected const ICON_BASE_URL = "icon_";

    public function __construct(protected DualLangObj $desc, protected array $icon)
    {
        $this->validate();
    }

    public function toArray(): array
    {
        return [
            'desc' => $this->desc->toArray(),
            'icon' => $this->icon
        ];
    }

    private function validate()
    {
        if (!is_array($this->icon) || !isset($this->icon['web'], $this->icon['mobile'])) {
            throw new \Exception('Icon must be an array and set web & mobile icons');
        }
    }

    # heavy shipping boxes category preset
    public static function createCategoryPresetHeavyWeight(): self
    {
        $description = new DualLangObj(
            'شحن ثقيل',
            'Heavy shipping'
        );

        return new self($description, self::buildIcon('fas fa-weight', '8'));
    }

    # International category preset
    public static function createCategoryPresetInternationalDelivery(): self
    {
        $description = new DualLangObj(
            'شحن دولى',
            'International shipping'
        );

        return new self($description, self::buildIcon('fa-solid fa-plane', '2'));
    }

    # Cold Shipping category preset
    public static function createCategoryPresetColdShipping(): self
    {
        $description = new DualLangObj(
            'شحن مبرد',
            'Cold shipping'
        );

        return new self($description, self::buildIcon('fa-regular fa-snowflake', '7'));
    }

    # Odd Delivery category preset
    public static function createCategoryPresetOddDelivery(): self
    {
        $description = new DualLangObj(
            'بوليصة البرق',
            'Odd delivery'
        );

        return new self($description, self::buildIcon('fa-solid fa-truck-fast', '5'));
    }

    # Build Icon Dyn category preset
    protected static function buildIcon(string $webIconClass, string $iconId): array
    {
        return [
            'web' => $webIconClass,
            'mobile' => (self::ICON_BASE_URL . $iconId),
        ];
    }
}
