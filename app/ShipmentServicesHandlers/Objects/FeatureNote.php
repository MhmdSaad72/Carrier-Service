<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class FeatureNote implements Arrayable
{
    protected const ICON_BASE_URL = "images/icons/icon_";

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

    # International 
    public static function createInternationalDeliveryNote(): self
    {
        $description = new DualLangObj(
            'التوصيل من 5 يوم إلى 7 أيام',
            'Delivery time will be from 5 to 7 days'
        );

        return new self($description, self::buildIcon('fa-solid fa-plane', '2'));
    }

    # Standard Delivery 
    public static function createStandardDeliveryNote(): self
    {
        $description = new DualLangObj(
            'التوصيل من يومين إلى 5 أيام',
            'Delivery time will be from 2 to 5 days'
        );

        return new self($description, self::buildIcon('fa-solid fa-truck', '3'));
    }

    # Same Day Delivery
    public static function createSameDayDeliveryNote(): self
    {
        $description = new DualLangObj(
            'التوصيل خلال 24 ساعة',
            'Delivery time will be within 24 hours'
        );

        return new self($description, self::buildIcon('fa-solid fa-stopwatch', '4'));
    }

    # Odd Delivery
    public static function createOddDeliveryNote(): self
    {
        $description = new DualLangObj(
            'التوصيل من ساعة إلى 4 ساعات',
            'Delivery time will be from 1 to 4 hours'
        );

        return new self($description, self::buildIcon('fa-solid fa-truck-fast', '5'));
    }

    # Default ( in case time is not specified ) 
    public static function createDefaultDeliveryNote(): self
    {
        $description = new DualLangObj(
            'التوصيل من يومين إلى 5 أيام',
            'Delivery time will be from 2 to 5 days'
        );

        return new self($description, self::buildIcon('fa-solid fa-truck', '3'));
    }

    # Dry Shipping Note 
    public static function createDryShippingNote(): self
    {
        $description = new DualLangObj(
            'تدعم الشحن الجاف',
            'Supports dry shipping'
        );

        return new self($description, self::buildIcon('fa-solid fa-box-open', '6'));
    }

    # Cold Shipping Note
    public static function createColdShippingNote(): self
    {
        $description = new DualLangObj(
            'تدعم الشحن المبرد',
            'Supports cold shipping'
        );

        return new self($description, self::buildIcon('fa-regular fa-snowflake', '7'));
    }

    # standard shipping boxes
    public static function createStandardWeightNote(): self
    {
        $description = new DualLangObj(
            'شحن المنتجات ذات الوزن الاعتيادي أو الأحجام القابلة للتغليف في بوكسات الشحن المعيارية',
            'Shipping products of normal weight or packable sizes in standard shipping boxes'
        );

        return new self($description, self::buildIcon('fas fa-weight', '8'));
    }

    # heavy shipping boxes
    public static function createHeavyWeightNote(): self
    {
        $description = new DualLangObj(
            'شحن المنتجات ذات الوزن الثقيل أو الأحجام غير القابلة للتعبئة في صناديق الشحن القياسية',
            'Shipping products of heavy weight or unpackable sizes in standard shipping boxes'
        );

        return new self($description, self::buildIcon('fas fa-weight', '8'));
    }

    # Build Icon Dyn
    protected static function buildIcon(string $webIconClass, string $iconId): array
    {
        return [
            'web' => $webIconClass,
            'mobile' => url(self::ICON_BASE_URL . $iconId . ".svg"),
        ];
    }
}
