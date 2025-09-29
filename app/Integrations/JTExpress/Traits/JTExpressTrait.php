<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress\Traits;

use Carbon\Carbon;
use Illuminate\Support\Arr;

trait JTExpressTrait
{
    protected function getCustomerCode(): ?string
    {
        return Arr::get($this->config, 'customerCode');
    }

    protected function getPrivateKey(): ?string
    {
        return Arr::get($this->config, 'privateKey');
    }

    protected function getApiAccount(): ?string
    {
        return Arr::get($this->config, 'apiAccount');
    }

    protected function getPassword(): ?string
    {
        return Arr::get($this->config, 'password');
    }

    protected function getBaseUrl(): ?string
    {
        return Arr::get($this->config, 'base_url');
    }

    protected function getCreateAwbUrl(): ?string
    {
        $createAwbUrl = Arr::get($this->config, 'create_awb_url');
        return "{$this->getBaseUrl()}{$createAwbUrl}";
    }

    protected function getLabelUrl(): ?string
    {
        $labelUrl = Arr::get($this->config, 'label_url');
        return "{$this->getBaseUrl()}{$labelUrl}";
    }

    protected function getTrackingUrl(): ?string
    {
        $labelUrl = Arr::get($this->config, 'tracking_url');
        return "{$this->getBaseUrl()}{$labelUrl}";
    }

    protected function getContentDigestCode()
    {
        $suffix = 'jadada236t2';
        $cipherText = strtoupper(md5($this->getPassword() . $suffix));
        $combinedString = $this->getCustomerCode() . $cipherText . $this->getPrivateKey();
        return base64_encode(pack('H*', strtoupper(md5($combinedString))));
    }

    protected function getHeaderDigestCode($params)
    {
        return base64_encode(pack('H*', strtoupper(md5($params . $this->getPrivateKey()))));
    }

    protected function executePostRequest(string $url, array $params)
    {
        $options = array(
            'http' => array(
                'method' => 'POST',
                'header' =>
                array(
                    'Content-type: application/x-www-form-urlencoded',
                    'apiAccount:' . $this->getApiAccount(),
                    'digest:' . $this->getHeaderDigestCode($params['bizContent']),
                    'timestamp: ' . Carbon::now()->timestamp
                ),
                'content' => http_build_query($params),
                'timeout' => $this->timeout ?? 900
            )
        );
        $context = stream_context_create($options);
        return file_get_contents($url, false, $context);
    }
}
