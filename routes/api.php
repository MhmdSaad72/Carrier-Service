<?php

declare(strict_types=1);

use App\Http\Controllers\CarrierServiceController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\GeoLocationsController;
use App\Http\Middleware\ServiceDetectorMiddleware;
use App\Http\Middleware\ValidateApiToken;
use Hypervel\Support\Facades\Route;



Route::group('/', function () {

  Route::group('/', function () {
    Route::post('/create-shipment', [CarrierServiceController::class, 'handleCreationReq']);
    Route::post('/track-shipment', [CarrierServiceController::class, 'handleTrackingReq']);
  }, ['middleware' => [ServiceDetectorMiddleware::class]]);

  Route::group('carrier-services', function () {
    Route::post('/', [CarrierServiceController::class, 'fetchCarrierServices']);
    Route::post('/by-cities', [CarrierServiceController::class, 'findCarrierServicesByCities']);
    Route::post('/check-pairable-cities', [CarrierServiceController::class, 'checkPairableCities'], ['middleware' => [ServiceDetectorMiddleware::class]]);
  });

  Route::group('cities', function () {
    Route::post('/query', [CityController::class, 'queryCitiesList']);
    // Route::post('/get-pairable-cities', [CityController::class, 'queryPairableCities']);
  });

  Route::post('/resolve-short-address', [GeoLocationsController::class, 'resolveShortAddress']);
  Route::post('/resolve-url-address', [GeoLocationsController::class, 'resolveUrlAddress']);
  Route::post('/map/get-data', [GeoLocationsController::class, 'getLocationDetails']);
  Route::post('/query-services-for-cities', [GeoLocationsController::class, 'queryServicesForCities']);
}, ['middleware' => [ValidateApiToken::class]]);
