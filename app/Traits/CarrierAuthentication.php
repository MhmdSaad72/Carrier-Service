<?php

declare(strict_types=1);

namespace App\Traits;

use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

trait CarrierAuthentication
{
    public function getAccessToken(string $token_key, $asForm = false): ?string
    {
        try {
            $tokenRequest = function () use ($token_key, $asForm) {
                $version = data_get($this->config, 'v', '');
                $url = "{$this->config['base_url']}{$version}{$this->config['login_url']}";
                if ($asForm) {
                    $response = Http::asForm()->post($url, $this->config['credentials']);
                } else {
                    $response = Http::acceptJson()->post($url, $this->config['credentials']);
                }
                if (!$response->ok()) return null;
                return $response->json($token_key);
            };
            return $tokenRequest();
        } catch (\Throwable $th) {
            Log::error('Error- GET ACCESS TOKEN: ', [$th]);
            return null;
        }
    }
}
