<?php

/**
 * Example 1: Basic PDF Generation
 *
 * Creates a simple PDF with text, formatting, and a table.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;

// Create a new PDF document
$pdf = PDFDocument::create()
    ->setDocumentInfo(
        title: 'LaravelPDF - Exemplo Básico',
        author: 'Lucas Moreli',
        subject: 'Demonstração de funcionalidades',
        keywords: 'pdf, laravel, php',
    )
    ->showHeader(false)
    ->showFooter(false)
    ->setMargins(15, 15, 15)
    ->setAutoPageBreak(true, 15);

// Add first page
$pdf->addPage()
    ->setFont('helvetica', 'B', 24)
    ->setTextColorHex('#2563EB')
    ->cell(0, 15, 'LaravelPDF', 0, 1, 'C')
    ->setFont('helvetica', '', 12)
    ->setTextColor(100, 100, 100)
    ->cell(0, 8, 'Modern PDF Generation for PHP 8.3+', 0, 1, 'C')
    ->lineBreak(10);

// Add some body text
$pdf->setFont('dejavusans', '', 10)
    ->setTextColor(0, 0, 0)
    ->multiCell(0, 0,
        'Este é um exemplo básico de geração de PDF usando o LaravelPDF. '
        . 'A biblioteca oferece uma API fluente e moderna, construída sobre o TCPDF, '
        . 'com suporte a PHP 8.3+ e funcionalidades avançadas como múltiplas assinaturas digitais.',
        align: 'J',
    )
    ->lineBreak(10);

// Add a table
$pdf->setFont('helvetica', 'B', 14)
    ->cell(0, 10, 'Funcionalidades', 0, 1, 'L')
    ->lineBreak(2);

$pdf->table(
    headers: ['#', 'Funcionalidade', 'Status'],
    rows: [
        ['1', 'Geração de PDF', '✓ Completo'],
        ['2', 'HTML para PDF', '✓ Completo'],
        ['3', 'Imagens e SVG', '✓ Completo'],
        ['4', 'QR Code / Barcodes', '✓ Completo'],
        ['5', 'Assinatura Digital (única)', '✓ Completo'],
        ['6', 'Múltiplas Assinaturas', '✓ Completo'],
        ['7', 'Integração Laravel', '✓ Completo'],
        ['8', 'Certificados PFX/PEM', '✓ Completo'],
    ],
    widths: [15, 100, 65],
);

// QR Code
$pdf->lineBreak(15)
    ->setFont('helvetica', 'B', 14)
    ->cell(0, 10, 'QR Code Example', 0, 1, 'L')
    ->qrCode('https://github.com/lmoreli/laravel-pdf', size: 40);

// Save the PDF
$outputPath = __DIR__ . '/output/example_basic.pdf';
$pdf->save($outputPath);

echo "PDF gerado com sucesso: {$outputPath}\n";
