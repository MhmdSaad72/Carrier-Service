<?php

declare(strict_types=1);

namespace App\Integrations\SPL\Traits;

use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Str;
use Throwable;

trait SplTrait
{

    protected function handleError(Response|Throwable $response): array
    {
        $initErrors = [
            'success' => false,
            'stored' => false,
        ];

        if ($response instanceof  Response) {
            $errors = [
                'clientError' =>  $response->clientError(),
                'serverError' =>  $response->serverError(),
                'status' =>  $response->status(),
                'message' =>  $response->json('message') ?? $response->json('Message'),
                'errors' =>  $response->json('errors') ?? [$response->json('response')],
            ];
        } else {
            $errors = [
                'clientError' =>  false,
                'serverError' =>  false,
                'status' =>  $response->getCode(),
                'message' => $response->getMessage(),
                'errors' => [],
            ];
        }
        return array_merge($initErrors, $errors);
    }


    public function mapStatusToBolesa(string $status): string
    {
        return match (true) {

            /*READY FOR SHIPMENT*/
            Str::contains($status, ['329', '7', '202', '333', '6', '66', '53', 'READY FOR SHIPMENT']) => 'READY FOR SHIPMENT',

            /*PICKED UP*/
            Str::contains($status, ['380', '34', 'PICKED UP'], true) => 'PICKED UP',

            /*OUT FOR DELIVERY*/
            Str::contains($status, ['335', '388', '300', '52', '2', 'EDG', '142', '92', 'OUT FOR DELIVERY'], true) => 'OUT FOR DELIVERY',

            /*RETURN PROCESS STARTED*/
            Str::contains($status, ['RETURN PROCESS STARTED'], true) => 'RETURN PROCESS STARTED',

            /*DELIVERED*/
            Str::contains($status, ['I', '18', '47', 'DELIVERED'], true) => 'DELIVERED',

            /*DELIVERY FAILURE*/
            Str::contains($status, ['32', 'DELIVERY FAILURE'], true) => 'DELIVERY FAILURE',

            /*CANCELLED*/
            Str::contains($status, ['221', 'CANCELED'], true) => 'CANCELED',

            /*TRIAL FAILURE*/
            Str::contains($status, ['379', 'TRIAL FAILURE'], true) => 'TRIAL FAILURE',

            /*RETURNED*/
            Str::contains($status, ['316', '317', '20', '246', 'RET', 'RETURNED']) => 'RETURNED',

            default => 'NO STATUS'
        };
    }

    public function getCitiesByRegion(string $lang, string|int|null $RegionId = null): array
    {
        try {
            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['cities_by_region']}";
            $response = Http::acceptJson()
                ->withoutVerifying()
                ->withToken($this->access_token)
                ->post($url, [
                    "language" => $lang,
                    "RegionId" => $RegionId
                ]);
            return $response->json('Cities');
        } catch (\Throwable $th) {
            return ['success' => false, 'errors' => ['message' => [$th->getMessage()]]];
        }
    }
}
