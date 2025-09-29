<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;
use Hypervel\Support\Facades\Validator;

class ServiceBranchesData implements Arrayable
{
    use MakeObjectTrait;

    public function __construct(public string $format,  public string|array $data)
    {
        $this->validate();
    }

    public function __invoke(): array
    {
        return $this->toArray();
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'format' => $this->format,
            'data' =>  $this->data
        ];
    }

    private function validate()
    {
        $validator = Validator::make($this->toArray(), [
            'format' => ['required', 'in:url,array'],
            'data' => fn() => $this->format === 'url' ? ['required', 'url'] : ['required', 'array', 'min:1'],
        ]);

        if ($validator->fails()) {
            throw new \Exception($validator->errors());
        }
    }
}
