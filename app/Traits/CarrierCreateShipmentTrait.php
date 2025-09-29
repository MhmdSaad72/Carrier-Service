<?php

declare(strict_types=1);

namespace App\Traits;

use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;


trait CarrierCreateShipmentTrait
{
    protected function handleSkySuccessfulResponse(Response $response): void
    {
        $obj = $response->object();
        if ($obj->code == 200) {
            $awb_url = $obj->label;
            $awbNo = $obj->tracking_number;

            $res = Http::accept('application/pdf')->get($awb_url);
            $label = PdfSourceType::fromResponse()->getContent($res)->getLabel($awbNo);

            $this->formattedResponse = ShipmentResponseFormatter::success($awbNo, $label);
        } else {
            $this->formattedResponse =  ShipmentResponseFormatter::failure([$obj->error], $obj->error);
        }
    }

    protected function handleSkyErrorResponse(Response $response): void
    {
        $responseArray = (array) $response->object();
        $errors = collect($responseArray['errors'] ?? [])
            ->flatMap(function ($error, $key) {
                return is_array($error)
                    ? collect($error)->map(fn($subError) => "{$key} : {$subError}")
                    : ["{$key} : {$error}"];
            })
            ->all();

        $errMessage = firstKeyValue($responseArray, ['title', 'badInputFormatException'], 'Error!');

        $message = is_array($errMessage)
            ? collect($errMessage)->map(fn($err, $index) => "{$index}-{$err}")->implode(',')
            : $errMessage;
        $errors = empty($errors) ? [$message] : $errors;
        $this->formattedResponse = ShipmentResponseFormatter::failure($errors, $message);
    }
}
