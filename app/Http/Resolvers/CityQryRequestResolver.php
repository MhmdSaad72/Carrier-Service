<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Http\Requests\QryCitiesValidationRequest;
use App\Models\CarrierService;
use App\Models\Country;
use stdClass;

class CityQryRequestResolver
{
    public function __construct(public QryCitiesValidationRequest|stdClass $request) {}

    public function resolve(): array
    {
        $mergeArr = [];
        $mergeArr['exclude_country_id'] = null;

        $this->getServicesIds($mergeArr);
        $this->getCountryId($mergeArr);
        $mergeArr['group_by_country'] = $this->request->input('group_by_country') ?? ($mergeArr['has_international_service'] && empty($mergeArr['country_id']));
        return ($this->request instanceof QryCitiesValidationRequest) ? $mergeArr : $mergeArr + (array)$this->request;
    }

    protected function getCountryId(array &$mergeArr)
    {
        $countryId = $this->request->input('country_id');
        $countryCode = $this->request->input('country_code');
        if ($countryId || $countryCode) {
            $c = Country::resolveInstance($countryId ?? $countryCode);
            $mergeArr['country_id'] = $c?->id;
            $mergeArr['country_code'] = $c?->iso_2;
            return;
        }
        $localCountry = localCountry();
        $forType = data_get($mergeArr, 'for_type');
        if (!isset($mergeArr['country_id']) && $forType !== 'consignee' && !$mergeArr['has_international_service']) {
            $mergeArr['country_id'] = $localCountry->id;
            $mergeArr['country_code'] = $localCountry->iso_2;
        }
        if ($forType == 'consignee' && $mergeArr['has_international_service']) {
            $mergeArr['exclude_country_id'] = $localCountry->id;
        }
    }

    protected function getServicesIds(array &$mergeArr): void
    {
        $servicesIds = $this->request->input('services_ids', []);
        $cServicesIds = $this->request->input('carrier_service_id', []);
        if (!empty($servicesIds)) {
            $services = CarrierService::query()->whereIn('id', $servicesIds)->shipping()->active()->showable()
                ->select(['id', 'service_ids_for_cities_rel'])
                ->get()->each(fn($s) => $s->setAppends([]))->toArray();

            $services_ids = [];
            foreach ($services as $s) {
                $services_ids = array_values(array_unique(array_merge($services_ids, $s['service_ids_for_cities_rel'] ?? [], [$s['id']])));
            }
        }
        if (!empty($cServicesIds)) {
            $serviceObj = CarrierService::query()->find($cServicesIds, ['id', 'service_ids_for_cities_rel', 'carrier_id']);
            $services_ids = !empty($serviceObj->service_ids_for_cities_rel) ? $serviceObj->service_ids_for_cities_rel : [$serviceObj->id];
        }

        $shipping_type = strtolower($this->request->input('shipping_type', 'dry'));
        if (!isset($services_ids) &&  in_array($shipping_type, ['odd', 'cold', 'dry'])) {
            $services = CarrierService::query()->$shipping_type()->shipping()->active()->showable()
                ->select(['id', 'service_ids_for_cities_rel'])
                ->get()->each(fn($s) => $s->setAppends([]))->toArray();

            $services_ids = [];
            foreach ($services as $s) {
                $services_ids = array_values(array_unique(array_merge($services_ids, $s['service_ids_for_cities_rel'] ?? [], [$s['id']])));
            }
        }
        // if (!isset($services_ids)) {
        //     $services_ids = ShipmentSettingsHelper::resolveAppliedServicesIds($this->request?->category_division_ordering ?? null);
        // }

        $services_ids = count($services_ids) > 0 ? $services_ids : null;
        $mergeArr['services_ids'] = $services_ids;
        $mergeArr['has_international_service'] = !empty($services_ids) && CarrierService::query()->whereIn('id', $services_ids)->where('is_international', true)->count() > 0;
    }

    // protected function getCitiesToSearch(array &$mergeArr)
    // {
    //     $cities = [];
    //     if (empty($this->request?->cities) || (!empty($this->request?->cities) && is_array($this->request?->cities))) {
    //         $cities = $this->request?->cities ?? $cities;
    //     } else {
    //         throw new HttpResponseException($this->request?->sendJsonError('cities must be an array', 422));
    //     }

    //     if (isset($this->request?->search)) {
    //         $cities[] = $this->request?->search ?? null;
    //     }
    //     if (!empty($this->request?->city) && (is_numeric($this->request?->city) || is_string($this->request?->city))) {
    //         $cities[] = $this->request?->city ?? null;
    //     }

    //     $mergeArr['cities'] = null;
    //     if (!empty($cities)) {
    //         $mergeArr['cities'] = array_values(array_filter(array_map(fn($city) => City::resolveInstance($city)?->id, $cities)));
    //     }
    // }

    // protected function setAdditionalInfo(array &$mergeArr)
    // {
    //     $meta = $this->request->additional_info ?? null;
    //     $metaKey = !empty($meta['key']) ? str_replace('.', '->', $meta['key']) : null;
    //     $metaValue = $meta['value'] ?? null;
    //     //dd($this->request->additional_info, $meta, $metaKey, $metaValue);
    //     if (!empty($metaKey) && !empty($metaValue)) {
    //         $mergeArr['meta'] = $meta;
    //         $mergeArr['meta_key'] = $metaKey;
    //         $mergeArr['meta_value'] = $metaValue;
    //     }
    // }
}
