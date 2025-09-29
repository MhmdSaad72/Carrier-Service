<?php

declare(strict_types=1);

use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Route;
use Hypervel\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/labels/awb/{filename}', ['as' => 'labels.awb',  function ($filename) {
    try {
        $path =   Storage::disk('shipping_labels')->path($filename);
        if (file_exists($path)) {
            return response()->file($path, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="awb_' . basename($path) . '"'
            ]);
        }
    } catch (\Throwable $th) {
        Log::error("Error - GET PDF LABEL FOR TRACKING NUMBER: {$filename}", [$th]);
    }
    abort(404);
}]);
