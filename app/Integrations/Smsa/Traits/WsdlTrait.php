<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Traits;

use Hypervel\Support\Facades\Log;

trait WsdlTrait
{
    private function sendShipmentRequest(&$soapClient, array $data): string
    {
        if ($this->desiredService && strtolower($this->desiredService) === 'f15e24') {
            $response = $soapClient->addShip($data);
            Log::info('SMSA COLD SOAP RESPONSE: ', [$response]);
            return $response->addShipResult;
        }
        $response = $soapClient->addShipMPS($data);
        Log::info('SMSA SOAP RESPONSE: ', [$response]);
        return $response->addShipMPSResult;
    }

    private function extractErrorMessage(string $result)
    {
        if (strpos($result, 'Failed') !== false) {
            $errorMsg = explode("::", $result);
            $errorMsg = isset($errorMsg[1]) ? $errorMsg[1] : __('An error occured');
            throw new \Exception($errorMsg);
        }
    }
    protected function simulateTrackRecordWithStatus(string $awb, ?string $activityStatus = null): array
    {
        $simulationArr[] = [
            'awbNo' => $awb,
            'Date' => now()->format('Y-m-d H:i'),
            'Activity' => $activityStatus,
            'Details' => $activityStatus,
            'Location' => ''
        ];
        return $simulationArr;
    }
}
