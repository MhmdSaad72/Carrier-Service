<?php

declare(strict_types=1);

namespace App\Contracts;

interface RequestInterface
{
    public function getRequestArray(): array;
    public function getReturnRequestArray(): array;
    public function getRawData(): array;
}
