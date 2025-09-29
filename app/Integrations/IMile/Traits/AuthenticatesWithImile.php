<?php

declare(strict_types=1);

namespace App\Integrations\IMile\Traits;

use App\Services\HttpClient;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

trait AuthenticatesWithImile
{
    public function fetchAccessToken(): ?string
    {
        try {
            $url = "{$this->config['base_url']}{$this->config['login_url']}";
            $response = HttpClient::new()->asJson()->post($url, $this->config['credentials']);
            $result = $response->getJson();
            if ($response->failed()) return null;
            return data_get($result, 'data.accessToken');
        } catch (\Throwable $th) {
            Log::error('Error- GET IMILE ACCESS TOKEN: ', [$th]);
            return null;
        }
    }
}
