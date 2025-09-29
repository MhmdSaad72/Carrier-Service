<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CarrierCityPairRequest;
use App\Http\Requests\CarrierServiceQueryRequest;
use App\Http\Requests\CreateShipmentRequest;
use App\Http\Requests\FindOptimalCarrierServicesRequest;
use App\Http\Requests\TrackShipmentRequest;
use App\Services\CarrierServiceQueryEngine;
use App\Services\CityResolver;
use App\Services\CreateShipment\CreateShipment;
use App\Services\TrackShipment\TrackShipment;
use App\Traits\HttpResponse;
use Hypervel\Http\Request;
use Hypervel\Support\Facades\Log;

class CarrierServiceController extends AbstractController
{
    use HttpResponse;

    public function handleCreationReq(CreateShipmentRequest $request)
    {
        try {
            $requestData = $request->validated();
            $createHandler = CreateShipment::handleCreationReq($requestData);
            $response = $createHandler->getResponse(asObject: false);
            return $this->sendJsonSuccess($response);
        } catch (\Throwable $th) {
            Log::error('Carrier Handle Creation Request Exception: ', [$th]);
            return $this->sendJsonError($th->getMessage());
        }
    }

    public function handleTrackingReq(TrackShipmentRequest $request)
    {
        try {
            $trackHandler = TrackShipment::trackShipment($request->validated());
            $response = $trackHandler->getResponse();
            return $this->sendJsonSuccess(['response' => $response]);
        } catch (\Throwable $th) {
            Log::error('Carrier Handle Tracking Request Exception: ', [$th]);
            return $this->sendJsonError($th->getMessage());
        }
    }

    public function fetchCarrierServices(CarrierServiceQueryRequest $request)
    {
        try {
            $services = CarrierServiceQueryEngine::filterServices($request->validated());
            return $this->sendJsonSuccess($services);
        } catch (\Throwable $th) {
            return $this->sendJsonError(message: $th->getMessage(), options: ['services' => []]);
        }
    }

    public function findCarrierServicesByCities(FindOptimalCarrierServicesRequest $request)
    {
        try {
            $services = CarrierServiceQueryEngine::matchCarrierServicesByCities($request);
            return $this->sendJsonSuccess($services);
        } catch (\Throwable $th) {
            return $this->sendJsonError(message: $th->getMessage(), options: ['services' => []]);
        }
    }

    public function checkPairableCities(CarrierCityPairRequest $request)
    {
        try {
            $fromCity = CityResolver::detectCitiesFromString(city_names: $request->input('from_city'), keys: ['id'])?->id;
            $toCity = CityResolver::detectCitiesFromString(city_names: $request->input('to_city'), keys: ['id'])?->id;
            $serviceId = $request->getAttribute('carrier_service_id');
            $serviceSlug = $request->getAttribute('carrier_service_slug');
            $isPairable = CityResolver::isPairableCitiesForCarrier($fromCity, $toCity, $serviceSlug);
            Log::info('Check Pairable Cities Result: ', ['from_city' => $fromCity, 'to_city' => $toCity, 'service_slug' => $serviceSlug, 'service_id' => $serviceId, 'is_pairable' => $isPairable]);
            return $this->sendJsonSuccess(['pairable' => $isPairable, 'service_slug' => $serviceSlug, 'service_id' => $serviceId]);
        } catch (\Throwable $th) {
            return $this->sendJsonError(message: $th->getMessage(), options: ['pairable' => false]);
        }
    }
}
