<?php

namespace App\Http\Controllers;

use App\Models\DailyClosing;
use Symfony\Component\HttpFoundation\Response;

class DailyClosingDownloadController extends Controller
{
    public function __invoke(DailyClosing $dailyClosing): Response
    {
        $pdfBytes = $dailyClosing->decodedPdf();

        abort_if($pdfBytes === '', 404, 'Arquivo PDF não encontrado.');

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$dailyClosing->pdf_filename.'"',
            'Content-Length' => (string) strlen($pdfBytes),
            'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
        ]);
    }
}
