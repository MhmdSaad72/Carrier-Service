<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\QryCitiesValidationRequest;
use App\Services\CityQueryEngine;
use App\Traits\HttpResponse;

class CityController extends AbstractController
{
    use HttpResponse;

    public function queryCitiesList(QryCitiesValidationRequest $request)
    {
        try {
            $result = CityQueryEngine::queryCitiesList($request);
            return $this->sendJsonSuccess($result);
        } catch (\Throwable $th) {
            return $this->sendJsonError(message: $th->getMessage(), options: ['cities' => []]);
        }
    }
}
