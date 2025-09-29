<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\City;
use App\Services\LocationsControlServices\LocationsAndRoutingService;
use App\Traits\HttpResponse;
use Hypervel\Http\Request;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Validator;

class GeoLocationsController extends AbstractController
{
    use HttpResponse;

    public function resolveShortAddress(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), ['sa_short_address' => ['required', 'string'],]);

            if ($validator->fails()) {
                return $this->sendValidationJsonError($validator->errors()->toArray());
            }
            $details = LocationsAndRoutingService::getShortAddressDetails($request->sa_short_address);
            return  $this->sendJsonSuccess($details);
        } catch (\Throwable $th) {
            return $this->sendJsonError($th->getMessage());
        }
    }

    public function resolveUrlAddress(Request $request, LocationsAndRoutingService $location)
    {
        try {
            $validator = Validator::make($request->all(), [
                'address_url' => ['required', 'string'],
                'country' => ['nullable', 'required_if:for_type,consignee'],
            ]);

            if ($validator->fails()) {
                return $this->sendValidationJsonError($validator->errors()->toArray());
            }
            $details = $location::getUrlAddressDetails($request->input('address_url'), $request->input('country'));
            return $this->sendJsonSuccess($details);
        } catch (\Throwable $th) {
            return $this->sendJsonError($th->getMessage());
        }
    }

    public function getLocationDetails(Request $request, LocationsAndRoutingService $location)
    {
        try {
            $validator = Validator::make($request->all(), [
                'latitude' => ['required', 'numeric'],
                'longitude' => ['required', 'numeric'],
            ]);
            if ($validator->fails()) {
                return $this->sendValidationJsonError($validator->errors()->toArray());
            }
            $res = $location::getLocationDetails($request->input('latitude'), $request->input('longitude'));
            return  $this->sendJsonSuccess($res);
        } catch (\Throwable $th) {
            Log::error('GET LOCATION DETAILS EXCEPTION:', [$th]);
            return $this->sendJsonError($th->getMessage());
        }
    }

    public function queryServicesForCities(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'shipper_city_id' => ['required', 'integer'],
                'consignee_city_id' => ['nullable', 'integer'],
            ]);
            if ($validator->fails()) {
                return $this->sendValidationJsonError($validator->errors()->toArray());
            }

            $all_services = City::resolveInstance($request->input('shipper_city_id'))?->getAllSupportedService(false, false);
            $all_services = $all_services->filter(fn($service) => $service->city_rel_data->is_shipper);
            $all_services = $all_services
                ->when($request->input('consignee_city_id'), function ($services) {
                    return $services->filter(fn($service) => $service->city_rel_data->is_consignee);
                })
                ->when($request->has('ui_available'), function ($services) use ($request) {
                    return $services->filter(fn($service) => $service->availablity_options->ui_available == $request->boolean('ui_available'));
                })
                ->when($request->has('stores_integrations_available'), function ($services) use ($request) {
                    $services = $services->filter(fn($service) => $service->availablity_options->stores_integrations_available == $request->boolean('stores_integrations_available'));
                    return $services;
                })
                ->map(fn($service) => [
                    'id' => $service->id,
                    'label_en' => $service->label_en,
                    'label_ar' => $service->label_ar,
                    'logo' => $service->logo,
                    'service_ids_for_cities_rel' => $service->service_ids_for_cities_rel,
                    'weight' => $service->weight,
                ])
                // ->select('id', 'label_en', 'label_ar', 'logo', 'service_ids_for_cities_rel', 'weight')
                ->values();

            if (!$request->has('consignee_city_id') || empty($request->input('consignee_city_id'))) {
                $allRels = array_merge(...$all_services->pluck('service_ids_for_cities_rel')->toArray());
                $res['consignee_cities'] = DB::table('carrier_city')
                    ->select('city_id')
                    ->whereIn('carrier_service_id', $allRels)
                    ->where('is_consignee', 't')
                    ->distinct('city_id')
                    ->pluck('city_id')->toArray();
            }
            $res['carrier_services_list'] = $all_services->toArray();
            $res['success'] = true;
            return $this->sendJsonSuccess($res);
        } catch (\Throwable $th) {
            return $this->sendJsonError($th->getMessage());
        }
    }
}
