<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class QuotationPdfController extends Controller
{
    public function preview(Quotation $quotation, PdfService $pdfService): Response
    {
        Gate::authorize('view', $quotation);

        return $pdfService->stream($quotation);
    }

    public function download(Quotation $quotation, PdfService $pdfService): Response
    {
        Gate::authorize('view', $quotation);

        return $pdfService->download($quotation);
    }
}
