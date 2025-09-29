<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Traits;

use App\Enums\PdfSourceType;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\Services\HttpClient;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;

trait ApiTrait
{
    private function handleSingleWaybill(array $awb, string $fileName): string
    {
        $pdfBase64 = $awb['awbFile'];
        $url = PdfSourceType::fromBase64()->getContent($pdfBase64)->getLabel($fileName);
        if ($url) return $url;
        throw new \Exception("Failed to upload single PDF file.");
    }

    private function combinePdfFiles(array $fileArray, string $fileName)
    {
        $datadir = Storage::disk('shipping_labels')->path('/');
        $outputName = "{$datadir}{$fileName}_combined.pdf";
        $cmd = "gs -q -dNOPAUSE -dBATCH -sDEVICE=pdfwrite -sOutputFile=$outputName " . implode(' ', $fileArray);

        if (shell_exec($cmd) !== false) {
            Log::info("COMBINE FILES COMMAND: $cmd");
            return $outputName;
        }

        throw new \Exception("Failed to combine PDF files.");
    }

    // private function uploadCombinedPdf(string $fileName, array $waybills): string
    // {
    //     if (Storage::disk('shipping_labels')->exists("{$fileName}_combined.pdf")) {
    //         // $f = new File(Storage::disk('shipping_labels')->path("{$fileName}_combined.pdf"));
    //         $filePath = Storage::disk('shipping_labels')->path("{$fileName}_combined.pdf");
    //         $fileContent = file_get_contents($filePath);
    //         $saveS3 = Storage::disk('shipping_labels_s3')->putFileAs('/', $fileContent, "{$fileName}.pdf");
    //         $url = "{$fileName}.pdf";

    //         collect($waybills)->each(function ($parcel, $key) {
    //             $fname = firstKeyValue($parcel, ['awb', 'sawb']) . ($key === 0 ? '' : "_{$key}");
    //             Storage::disk('shipping_labels')->delete("{$fname}.pdf");
    //         });

    //         if ($saveS3) {
    //             Storage::disk('shipping_labels')->delete("{$fileName}_combined.pdf");
    //         } else {
    //             Storage::disk('shipping_labels')->move("{$fileName}_combined.pdf", "{$fileName}.pdf");
    //         }

    //         return $url;
    //     }

    //     throw new \Exception("Combined PDF file does not exist.");
    // }

    private function handleFallbackResponse(HttpClient $response): array
    {
        $array = $response->getJson();
        $result = data_get($array, 'data', $array);
        $awb_url = firstKeyValue($result, ['label', 'data.label']);
        $trackingNumber = firstKeyValue($result, ['tracking_number', 'awb']);
        return [$trackingNumber, $awb_url];
    }

    private function processResponseErrors(HttpClient $response): void
    {
        $responseArray = $response->getJson();
        $errors = $responseArray['errors'] ?? ($responseArray ?: []);

        $reErrs = collect($errors)
            ->map(function ($error, $key) {
                if (is_array($error)) {
                    return collect($error)->map(function ($subError) use ($key) {
                        return "{$key} : {$subError}";
                    });
                }
                return "{$key} : {$error}";
            })
            ->flatten()
            ->all();
        $message = $responseArray['title'] ?? '';
        $this->formattedResponse = ShipmentResponseFormatter::failure($reErrs, $message);
    }
}
