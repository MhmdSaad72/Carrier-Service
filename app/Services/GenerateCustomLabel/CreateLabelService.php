<?php

declare(strict_types=1);

namespace App\Services\GenerateCustomLabel;

use Hypervel\Support\Facades\Log;
use Mpdf\Mpdf;

class CreateLabelService
{
    public static function generateLabel(array $labelData, int $pagesCount, string $view, string $filePath): string|bool
    {
        try {
            // Initialize mPDF with configuration
            $mpdf = new \Mpdf\Mpdf([
                'format' => [105, 150], // 105x150mm (A6 landscape)
                'default_font_size' => 14,
                'default_font' => 'sans-serif',
                'display_mode' => 'fullpage',
                'margin_left' => 2,
                'margin_right' => 2,
                'margin_top' => 2,
                'margin_bottom' => 2,
            ]);

            // Configure mPDF settings
            $mpdf->autoScriptToLang = true;
            $mpdf->autoLangToFont = true;
            $mpdf->showImageErrors = true;
            $mpdf->autoPageBreak = false;

            // Generate pages
            for ($currentPage = 1; $currentPage <= $pagesCount; $currentPage++) {
                $mpdf->AddPage();

                $labelData['currentPage'] = $currentPage;
                $labelData['pagesCount'] = $pagesCount;

                // Render view
                $html = view($view, $labelData)->render();

                $mpdf->WriteHTML($html);
            }
            // Save PDF
            $mpdf->Output($filePath, 'F');
            return $filePath;
        } catch (\Exception $e) {
            Log::error('PDF generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $labelData
            ]);
            return false;
        }
    }
}
