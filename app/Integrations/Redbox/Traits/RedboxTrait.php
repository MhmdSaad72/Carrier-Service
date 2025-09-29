<?php

declare(strict_types=1);

namespace App\Integrations\Redbox\Traits;

trait RedboxTrait
{
    protected function baseUrl(): string
    {
        return $this->config['base_url'];
    }

    protected function createShipmentUrl(): string
    {
        return $this->baseUrl() . $this->config['create_awb_url'];
    }

    protected function returnShipmentUrl(): string
    {
        return $this->baseUrl() . $this->config['return_url'];
    }

    protected function trackShipmentUrl($trackingNo): string
    {
        $tracking_url = str_replace('{tracking_number}', $trackingNo, $this->config['tracking_url']);
        return $this->baseUrl() . $tracking_url;
    }

    protected function getCitiesUrl($countryCode): string
    {
        $cities_url = str_replace('{country_code}', strtoupper($countryCode), $this->config['cities_url']);
        return $this->baseUrl() . $cities_url;
    }

    protected function createWebhookUrl(): string
    {
        return $this->baseUrl() . $this->config['create_webhook_url'];
    }

    protected function pointsByCityUrl($cityCode): string
    {
        $points_url = str_replace('{city_code}', strtoupper($cityCode), $this->config['points_by_city_url']);
        return $this->baseUrl() . $points_url;
    }

    protected function getAuthorization(): array
    {
        return ['Authorization' => "Bearer {$this->config['api_token']}"];
    }
}
