<?php

declare(strict_types=1);

namespace App\Traits;

trait OperationMetaDataTrait
{
    public function getMetaDataInstructions(array $data, ?string $action = null, ?string $model = null, ?string $column = null): array
    {
        return [
            'id' => $data['id'],
            'action' => $action,
            'model' => $model,
            'data' => $data,
            'column' => $column,
        ];
    }
}
