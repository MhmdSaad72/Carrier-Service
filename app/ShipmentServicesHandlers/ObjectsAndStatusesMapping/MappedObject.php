<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ObjectsAndStatusesMapping;

use Hyperf\Contract\Arrayable;

class MappedObject implements Arrayable
{
    public function __construct(
        public array|object $src,
        public array|object $dest
    ) {}


    public function toArray(): array
    {
        return [
            'src' => $this->src,
            'dest' => $this->dest
        ];
    }
}
