<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;
use Hyperf\Paginator\LengthAwarePaginator;

class BranchesResObject implements Arrayable
{
    public function __construct(public string $format = 'url', public mixed $branches = null) {}

    public function __invoke()
    {
        return $this->toArray();
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        $paginated = $this->branches instanceof LengthAwarePaginator;

        if ($paginated) {
            $pagination_data = ['pagination' => [
                'from' => $this->branches->firstItem(),
                'to' => $this->branches->lastItem(),
                'total' => $this->branches->total(),
                'last_page' => $this->branches->lastPage(),
                'per_page' => $this->branches->perPage(),
            ]];
        }

        return [
            'format' => $this->format,
            'branches' => method_exists($this->branches, 'items') ? $this->branches->items() : ($this->branches['data'] ?? $this->branches ?? []),
        ] + ($pagination_data ?? []);
    }
}
