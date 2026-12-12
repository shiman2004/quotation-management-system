<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Generates corporate PDF quotations from saved Quotation records only.
 */
class PdfService
{
    public function render(Quotation $quotation): DomPdfDocument
    {
        $quotation->loadMissing(['items', 'creator']);
        $company = CompanySetting::current();

        return Pdf::loadView('pdf.quotation', [
            'quotation' => $quotation,
            'company' => $company,
            'logoDataUri' => $this->resolveLogoDataUri($company),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans');
    }

    public function stream(Quotation $quotation): Response
    {
        return $this->render($quotation)->stream($this->filename($quotation));
    }

    public function download(Quotation $quotation): Response
    {
        return $this->render($quotation)->download($this->filename($quotation));
    }

    public function filename(Quotation $quotation): string
    {
        $safe = preg_replace('/[^A-Za-z0-9\-_]/', '-', $quotation->quotation_number);

        return ($safe !== null && $safe !== '' ? $safe : 'quotation-'.$quotation->id).'.pdf';
    }

    /**
     * Embed the locally stored company logo as a base64 data URI so DomPDF
     * renders identically on Windows and Linux/cPanel without remote fetches.
     */
    private function resolveLogoDataUri(CompanySetting $company): ?string
    {
        if (blank($company->logo_path)) {
            return null;
        }

        $disk = Storage::disk('uploads');

        if (! $disk->exists($company->logo_path)) {
            return null;
        }

        $contents = $disk->get($company->logo_path);

        if ($contents === null || $contents === '') {
            return null;
        }

        $extension = strtolower(pathinfo($company->logo_path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
