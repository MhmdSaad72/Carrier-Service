<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Traits;

use Carbon\Carbon;
use Hypervel\Support\Facades\Log;

trait AramexClientTrait
{
    protected function handlePickupError(&$pickupArr, $errCodes, array $timesArr = [], int $trial = 2): bool
    {
        Log::info('HANDLE PICKUP ERROR: ', $errCodes);
        if (count($errCodes) == 0) {
            Log::error('Unlisted Pickup Error Line 621');
            return false;
        }
        if (empty($timesArr)) $timesArr = $this->getTimesArrOpts();
        $trialKey = match (true) {
            $trial == 2 => 'nd',
            $trial == 3 => 'rd',
            default => 'st'
        };

        foreach ($errCodes as $err) {
            if ($err == 'ERR83') return false;
            $pickupArr['Pickup']['PickupDate'] = $timesArr[$trialKey];
            return true;
        }
        return false;
    }

    public function getAramexClientInfo(array $clientInfo = []): array
    {
        $source = fn(array $data, string $key, mixed $default = null) => data_get($data, $key, $default);
        $def_config = $this->carrier_service->service_config;

        return empty($clientInfo)
            ? [
                'AccountCountryCode' => $def_config['ACCOUNT_COUNTRY_CODE'],
                'AccountEntity'      => $def_config['ACCOUNT_ENTITY'],
                'AccountNumber'      => $def_config['ACCOUNT_NUMBER'],
                'AccountPin'         => $def_config['ACCOUNT_PIN'],
                'UserName'           => $def_config['USERNAME'],
                'Password'           => $def_config['PASSWORD'],
                'Version'            => 'v1.0',
                'Source'             => $def_config['ACCOUNT_SOURCE'],
            ]
            : [
                'AccountCountryCode' => $source($clientInfo, 'country_code'),
                'AccountEntity'      => $source($clientInfo, 'account_entity'),
                'AccountNumber'      => $source($clientInfo, 'account_number'),
                'AccountPin'         => $source($clientInfo, 'account_pin'),
                'UserName'           => $source($clientInfo, 'username'),
                'Password'           => $source($clientInfo, 'password'),
                'Version'            => $source($clientInfo, 'version'),
                'Source'             => $source($clientInfo, 'source', 24),
            ];
    }

    protected function getTimesArrOpts(): array
    {
        $finalClosing = (Carbon::createFromTimeString('13:59', 'GMT'))->addDays(3)->unix() * 1000;
        $arr = ['closing' => $finalClosing];
        $start = Carbon::createFromTimeString('08:00', 'GMT');
        $end = Carbon::createFromTimeString('13:59', 'GMT');
        $readyTime = now('GMT')->addHour();

        if ($readyTime->between($start, $end)) {
            $arr['st'] = now('GMT')->addHour()->unix() * 1000;
            $arr['nd'] = now('GMT')->addDay()->setHour(8)->unix() * 1000;
            $arr['rd'] = now('GMT')->addDays(2)->setHour(8)->unix() * 1000;
        } else {
            $arr['st'] = today('GMT')->addDay()->setHour(8)->unix() * 1000;
            $arr['nd'] = today('GMT')->addDays(2)->setHour(8)->unix() * 1000;
            $arr['rd'] = today('GMT')->addDays(3)->setHour(8)->unix() * 1000;
        }
        return array_map(fn($v) => sprintf("/Date(%s+0300)/", $v), $arr);
    }

    protected function getItemsTotalPrice(): float
    {
        if (isset($this->rawData['price']) && $this->rawData['price'] != 0) {
            return  floatval($this->rawData['price']);
        }

        if (isset($this->rawData['shipped_items'])) {
            $items = collect($this->rawData['shipped_items'])->transform(function ($i) {
                $i['total'] = intval($i['quantity'] ?? 1) * floatval($i['price'] ?? 0);
                return $i;
            });
            return $items->sum('total');
        }
        return 0;
    }

    protected function getDimensionsData(): array
    {
        $parcels = $this->rawData['parcels'] ?? [['length' => 10, 'width' => 10, 'height' => 10, 'unit' => 'CM']];
        $number_of_pieces = $this->rawData['number_of_pieces'] ?? 1;
        $parcels = collect($parcels)->map(fn($p) => [
            'length' => floatval($p['length']),
            'width' => floatval($p['width']),
            'height' => floatval($p['height']),
        ]);
        if (count($parcels) == $number_of_pieces) {
            $length = $parcels->sum('length');
            $width = $parcels->sum('width');
            $height = $parcels->sum('height');
        } else {
            $length = $parcels->sum('length') * $number_of_pieces;
            $width = $parcels->sum('width') * $number_of_pieces;
            $height = $parcels->sum('height') * $number_of_pieces;
        }
        return [
            'Length' => $length,
            'Width' => $width,
            'Height' => $height,
            'Unit' => $parcels['unit'] ?? 'CM',
        ];
    }
    protected function formatShippedItems(): array
    {
        return [];
        if (!isset($this->rawData['shipped_items'])) return [];

        $items = collect($this->rawData['shipped_items'])->transform(function ($i) {
            $i['total'] = intval($i['quantity'] ?? 1) * floatval($i['price'] ?? 0);
            return $i;
        });
        dd($items->sum('total'));
        $total = $items->sum('total');
        return $total;
    }
}
