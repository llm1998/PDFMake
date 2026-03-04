<?php

/**
 * Example 4: Laravel Controller Usage
 *
 * Demonstrates how to use LaravelPDF in a Laravel controller
 * with Facade, Blade views, and digital signatures.
 *
 * NOTE: This is a reference file — run it within a Laravel application.
 */

// ============================================================
// app/Http/Controllers/ContractController.php
// ============================================================

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LMoreli\LaravelPDF\Facades\PDF;
use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Support\Certificate;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Enums\CertificatePermission;

class ContractController extends Controller
{
    /**
     * Example 1: Simple PDF from Blade view.
     */
    public function generateReport(Request $request): Response
    {
        $data = [
            'title' => 'Monthly Sales Report',
            'date' => now()->format('d/m/Y'),
            'items' => [
                ['product' => 'Widget A', 'quantity' => 150, 'total' => 4500.00],
                ['product' => 'Widget B', 'quantity' => 89, 'total' => 2670.00],
                ['product' => 'Widget C', 'quantity' => 234, 'total' => 7020.00],
            ],
        ];

        // Using Facade with Blade view
        $pdf = PDF::fromView('pdfs.report', $data)
            ->setTitle('Sales Report - ' . now()->format('F Y'));

        return $pdf->response('sales-report.pdf');
    }

    /**
     * Example 2: Download signed contract.
     */
    public function downloadContract(Request $request, string $contractId): Response
    {
        $contract = Contract::findOrFail($contractId);

        // Load certificates from config profiles
        $certManager = app('laravelpdf.certificates');
        $companyCert = $certManager->get('company');
        $directorCert = $certManager->get('director');

        $pdf = PDFDocument::create()
            ->setTitle("Contrato #{$contract->number}")
            ->addPage()
            ->writeView('pdfs.contract', ['contract' => $contract])
            ->addDualSignatures(
                firstCertificate: $companyCert,
                secondCertificate: $directorCert,
                firstAppearance: SignatureAppearance::at(
                    x: 15, y: 250, width: 80, height: 20,
                    page: -1, name: 'Assinatura Empresa',
                ),
                secondAppearance: SignatureAppearance::at(
                    x: 105, y: 250, width: 80, height: 20,
                    page: -1, name: 'Assinatura Diretor',
                ),
                firstInfo: [
                    'Name' => $contract->company->name,
                    'Reason' => 'Certificação do contrato',
                    'Location' => $contract->company->city,
                ],
                secondInfo: [
                    'Name' => $contract->director->name,
                    'Reason' => 'Aprovação como diretor',
                    'Location' => $contract->director->city,
                ],
            );

        return $pdf->response("contrato-{$contract->number}.pdf", inline: false);
    }

    /**
     * Example 3: Store PDF on disk.
     */
    public function archiveInvoice(Request $request, string $invoiceId): Response
    {
        $invoice = Invoice::findOrFail($invoiceId);

        $pdf = PDFDocument::fromView('pdfs.invoice', ['invoice' => $invoice])
            ->setTitle("Invoice #{$invoice->number}");

        // Save to storage
        $path = storage_path("app/invoices/{$invoice->number}.pdf");
        $pdf->save($path);

        // Also get as base64 for API response
        $base64 = $pdf->toBase64();

        return response()->json([
            'message' => 'Invoice archived successfully',
            'path' => $path,
            'pdf_base64' => $base64,
        ]);
    }

    /**
     * Example 4: Dynamic PDF with programmatic content.
     */
    public function generateBadge(Request $request): Response
    {
        $user = $request->user();

        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->setMargins(10, 10, 10)
            ->addPage()
            ->setFillColorHex('#1a56db')
            ->rect(10, 10, 190, 80, 'F')
            ->setTextColor(255, 255, 255)
            ->setFont('helvetica', 'B', 24)
            ->text(20, 25, 'CRACHÁ DE IDENTIFICAÇÃO')
            ->setFont('helvetica', '', 16)
            ->text(20, 45, $user->name)
            ->setFont('helvetica', 'I', 12)
            ->text(20, 60, $user->department ?? 'N/A')
            ->text(20, 72, 'ID: ' . $user->id)
            ->setTextColor(0, 0, 0)
            ->qrCode(
                data: route('verify.badge', $user->id),
                x: 150,
                y: 20,
                size: 50,
            );

        return $pdf->response('badge.pdf');
    }
}
