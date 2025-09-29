<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Enums\PdfSourceType;
use Hypervel\HttpClient\Response;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;

class PdfContentHandler
{
    private ?string $content = null;

    public function __construct(private readonly PdfSourceType $source) {}

    public function getContent(Response|string $input): self
    {
        try {
            $this->content = match ($this->source) {
                PdfSourceType::Download => $this->downloadPdf($input),
                PdfSourceType::Response => $input->body() ?? $input->toPsrResponse()->getBody(),
                PdfSourceType::Base64 => base64_decode($input),
                PdfSourceType::Binary => $input,
                default => null
            };
        } catch (\Throwable $th) {
            Log::error('Error while processing PDF content', ['exception' => $th]);
        }
        return $this;
    }

    public function getLabel(string $name): ?string
    {
        if ($this->content === null) return null;
        Storage::disk('shipping_labels')->put("{$name}.pdf", $this->content);
        return "{$name}.pdf";
    }

    private function downloadPdf($url): ?string
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $pdfData = curl_exec($ch);
        curl_close($ch);

        return $pdfData === false ? null : $pdfData;
    }
}
