<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Services\PdfService;
use Illuminate\Http\Response;

class QuotationPdfController extends Controller
{
    public function preview(Quotation $quotation, PdfService $pdfService): Response
    {
        return $pdfService->stream($quotation);
    }

    public function download(Quotation $quotation, PdfService $pdfService): Response
    {
        return $pdfService->download($quotation);
    }
}
