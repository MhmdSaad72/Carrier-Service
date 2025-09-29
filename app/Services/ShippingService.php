<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Carrier;
use App\Models\CarrierService;
use Hypervel\Support\Arr;
use Hypervel\Support\Str;
use Hypervel\Support\Facades\DB;
use Psr\Http\Message\ServerRequestInterface;

class ShippingService
{

    public const COLD_SHIPPING = ['cold', 'مبرد', 'meat', 'لحوم', 'بارد'];
    public const DRY_SHIPPING = ['dry', 'جاف', 'عادي', 'اعتيادي', 'عادى', 'اعتيادى', 'regular', 'normal'];
    public const HEAVY_SHIPPING = ['heavy', 'ثقيل', 'heavyweight', 'ثقيلة'];
    public const ODD_SHIPPING = ['on demand', 'odd', 'عند الطلب', 'فوري', 'فورى'];
    public const SAMEDAY_SHIPPING = ['same day', 'sameday', '24', '12', 'نفس اليوم', 'غداً'];


    public static function resolve(ServerRequestInterface $request): ServerRequestInterface
    {
        $payload = $request->getParsedBody();
        $serviceKey = firstKeyValue($payload, ['carrier_service_slug', 'carrier_service_id', 'carrier_service']);
        $carrierKey = firstKeyValue($payload, ['shipping_company', 'shipping_courier', 'shipping_carrier', 'carrier', 'carrier_id']);
        $typeData = firstKeyValue($payload, ['shipping_types', 'shipping_type']);
        $isReturn = data_get($payload, 'shipment_direction') == 'return';

        $resolvedService = $serviceKey
            ? CarrierService::resolveInstance($serviceKey)
            : self::resolveFromCarrierOrType($carrierKey, $typeData, $isReturn);

        if ($resolvedService) {
            return $request->withAttribute('carrier_id', $resolvedService?->carrier_id)
                ->withAttribute('carrier', $resolvedService->carrier?->carrier)
                ->withAttribute('carrier_service_id', $resolvedService?->id)
                ->withAttribute('carrier_service', $resolvedService)
                ->withAttribute('carrier_service_slug', $resolvedService?->slug);
        }

        return $request;
    }

    private static function resolveFromCarrierOrType(Carrier|string|int|null $carrierKey, mixed $typeData, bool $isReturn): ?object
    {
        if ($carrierKey) {
            $carrier = Carrier::resolveInstance($carrierKey, true);
            return $carrier?->getDefaultService() ?? self::guessServiceSlug($carrier?->carrier);
        }

        $typeMap = self::resolveShippingTypes($typeData);
        return CarrierService::findServiceByTypes($typeMap, $isReturn);
    }

    private static function guessServiceSlug(string|null $carrierSlug): object|null
    {
        if (empty($carrierSlug)) return null;

        $parts  = explode('_', $carrierSlug);
        $query  = DB::table('carrier_services');
        $result = [];

        foreach ($parts as $part) {
            $record = $query->where('slug', 'like', "%{$part}%")->pluck('slug', 'id')->toArray();
            $result = $result ? array_intersect_assoc($result, $record) : $record;
        }

        return (object) [
            'id' => Arr::first(array_keys($result)),
            'slug' => Arr::first(array_values($result))
        ];
    }

    public static function resolveShippingTypes(array|string|null $shipping_types): array
    {
        if (empty($shipping_types)) return [];
        $types = ['in_out' => 'domestic', 'time' => 'std_dlv', 'weight' => 'std_weight', 'temp' => 'dry'];
        $sTypes = is_array($shipping_types) ? join(',', $shipping_types) : $shipping_types;
        if (Str::contains($sTypes, self::COLD_SHIPPING, true)) $types['temp'] = 'cold';
        if (Str::contains($sTypes, self::DRY_SHIPPING, true)) $types['temp'] = 'dry';
        if (Str::contains($sTypes, self::HEAVY_SHIPPING, true)) $types['weight'] = 'heavy';
        if (Str::contains($sTypes, self::ODD_SHIPPING, true)) $types['time'] = 'odd';
        if (Str::contains($sTypes, ['international'], true)) $types['in_out'] = 'international';
        if (Str::contains($sTypes, self::SAMEDAY_SHIPPING, true)) $types['time'] = 'same_day';

        return $types;
    }
}
