<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class CategoryPresetLabel implements Arrayable
{
    protected const ICON_BASE_URL = "images/icons/";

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
    public static function createCategoryPresetRegular(): self
    {
        $description = new DualLangObj(
            'شحن عادي ',
            'Regular Shipping'
        );

        return new self($description, self::buildIcon('fa-solid fa-ship', '1'));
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

    # Cold Shipping Note
    public static function createCategoryPresetColdShipping(): self
    {
        $description = new DualLangObj(
            'شحن مبرد',
            'Cold shipping'
        );

        return new self($description, self::buildIcon('fa-regular fa-snowflake', '7'));
    }

    # Odd Delivery
    public static function createCategoryPresetOddDelivery(): self
    {
        $description = new DualLangObj(
            'بوليصة البرق',
            'Odd delivery'
        );

        return new self($description, self::buildIcon('fa-solid fa-truck-fast', '5'));
    }
    # Build Icon Dyn
    protected static function buildIcon(string $webIconClass, string $iconId): array
    {
        return [
            'web' => $webIconClass,
            'mobile' => "icon_{$iconId}.svg",
        ];
    }
}
