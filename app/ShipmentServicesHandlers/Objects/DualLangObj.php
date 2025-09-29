<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class DualLangObj implements Arrayable
{
    use MakeObjectTrait;

    public ?string $ar;
    public ?string $en;

    public function __construct(?string $ar = null, ?string $en = null)
    {
        $ar = trim($ar);
        $en = trim($en ?? $ar);
        $this->ar = empty($ar) ? null : $ar;
        $this->en = empty($en) ? null : $en;
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return ['ar' => $this->ar, 'en' => $this->en];
    }
}
