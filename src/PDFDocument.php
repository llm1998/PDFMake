<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF;

use LMoreli\LaravelPDF\Enums\OutputDestination;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;
use LMoreli\LaravelPDF\Enums\Unit;
use LMoreli\LaravelPDF\Exceptions\PDFException;
use LMoreli\LaravelPDF\Signature\MultiSignatureManager;
use LMoreli\LaravelPDF\Support\ExtendedTCPDF;
use LMoreli\LaravelPDF\Traits\ManagesBarcodes;
use LMoreli\LaravelPDF\Traits\ManagesContent;
use LMoreli\LaravelPDF\Traits\ManagesFonts;
use LMoreli\LaravelPDF\Traits\ManagesHeaders;
use LMoreli\LaravelPDF\Traits\ManagesHTML;
use LMoreli\LaravelPDF\Traits\ManagesImages;
use LMoreli\LaravelPDF\Traits\ManagesMetadata;
use LMoreli\LaravelPDF\Traits\ManagesPages;
use LMoreli\LaravelPDF\Traits\ManagesSignatures;
use LMoreli\LaravelPDF\Traits\ManagesTables;

/**
 * Modern PDF document class for Laravel.
 *
 * Wraps TCPDF with a fluent PHP 8.3+ API and adds support
 * for multiple digital signatures via incremental PDF updates.
 *
 * @example Basic usage:
 * ```php
 * $pdf = PDFDocument::create()
 *     ->setTitle('My Document')
 *     ->addPage()
 *     ->setFont('helvetica', 'B', 16)
 *     ->cell(0, 10, 'Hello World!', 0, 1, 'C')
 *     ->save('/path/to/output.pdf');
 * ```
 *
 * @example With dual digital signatures:
 * ```php
 * $pdf = PDFDocument::create()
 *     ->addPage()
 *     ->writeHTML('<h1>Signed Document</h1>')
 *     ->addDualSignatures(
 *         firstCertificate: Certificate::fromPFX('/path/cert1.pfx', 'pass1'),
 *         secondCertificate: Certificate::fromPFX('/path/cert2.pfx', 'pass2'),
 *         firstInfo: ['Name' => 'Signer 1', 'Reason' => 'Certification'],
 *         secondInfo: ['Name' => 'Signer 2', 'Reason' => 'Approval'],
 *     )
 *     ->save('/path/to/signed.pdf');
 * ```
 */
class PDFDocument
{
    use ManagesPages;
    use ManagesContent;
    use ManagesHTML;
    use ManagesImages;
    use ManagesFonts;
    use ManagesBarcodes;
    use ManagesHeaders;
    use ManagesSignatures;
    use ManagesTables;
    use ManagesMetadata;

    /** @var ExtendedTCPDF The underlying TCPDF instance */
    protected ExtendedTCPDF $tcpdf;

    /**
     * Create a new PDFDocument.
     *
     * @param PageOrientation       $orientation Page orientation
     * @param Unit                  $unit        Unit of measurement
     * @param PageFormat|string|array $format     Page format
     * @param bool                  $unicode     Enable Unicode support
     * @param string                $encoding    Character encoding
     */
    public function __construct(
        PageOrientation $orientation = PageOrientation::Portrait,
        Unit $unit = Unit::Millimeter,
        PageFormat|string|array $format = PageFormat::A4,
        bool $unicode = true,
        string $encoding = 'UTF-8',
    ) {
        $formatValue = $format instanceof PageFormat ? $format->value : $format;

        $this->tcpdf = new ExtendedTCPDF(
            $orientation->value,
            $unit->value,
            $formatValue,
            $unicode,
            $encoding,
        );

        $this->initSignatureManager();
        $this->applyDefaults();
    }

    /**
     * Static factory method for fluent API.
     */
    public static function create(
        PageOrientation $orientation = PageOrientation::Portrait,
        Unit $unit = Unit::Millimeter,
        PageFormat|string|array $format = PageFormat::A4,
        bool $unicode = true,
        string $encoding = 'UTF-8',
    ): static {
        return new static($orientation, $unit, $format, $unicode, $encoding);
    }

    /**
     * Create a PDF from HTML content (convenience method).
     */
    public static function fromHTML(
        string $html,
        PageFormat $format = PageFormat::A4,
        PageOrientation $orientation = PageOrientation::Portrait,
    ): static {
        $pdf = static::create($orientation, format: $format);
        $pdf->addPage();
        $pdf->writeHTML($html);
        return $pdf;
    }

    /**
     * Create a PDF from a Laravel Blade view.
     */
    public static function fromView(
        string $view,
        array $data = [],
        PageFormat $format = PageFormat::A4,
        PageOrientation $orientation = PageOrientation::Portrait,
    ): static {
        if (!function_exists('view')) {
            throw new PDFException('Laravel view() helper not available. Are you running in a Laravel context?');
        }

        $html = view($view, $data)->render();
        return static::fromHTML($html, $format, $orientation);
    }

    /**
     * Apply default settings.
     */
    protected function applyDefaults(): void
    {
        $this->tcpdf->setCreator('LaravelPDF by LMoreli');
        $this->tcpdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        $this->tcpdf->SetFont('dejavusans', '', 10);
    }

    /**
     * Get the underlying TCPDF instance for advanced operations.
     */
    public function getTCPDF(): ExtendedTCPDF
    {
        return $this->tcpdf;
    }

    /**
     * Generate and output the PDF.
     *
     * @param string            $filename    Output filename
     * @param OutputDestination $destination Output destination
     * @return string Returns the PDF content when destination is String
     */
    public function output(
        string $filename = 'document.pdf',
        OutputDestination $destination = OutputDestination::Inline,
    ): string {
        // Generate unsigned PDF first
        $pdfContent = $this->tcpdf->Output($filename, 'S');

        // Apply digital signatures if any
        if ($this->hasSignatures()) {
            $pdfContent = $this->signatureManager->applyAll($pdfContent);
        }

        return match ($destination) {
            OutputDestination::String => $pdfContent,
            OutputDestination::Base64 => base64_encode($pdfContent),
            OutputDestination::File => $this->writeToFile($filename, $pdfContent),
            OutputDestination::Inline => $this->sendToInline($filename, $pdfContent),
            OutputDestination::Download => $this->sendToDownload($filename, $pdfContent),
            OutputDestination::FileAndInline => $this->writeToFile($filename, $pdfContent) ?: $this->sendToInline($filename, $pdfContent),
            OutputDestination::FileAndDownload => $this->writeToFile($filename, $pdfContent) ?: $this->sendToDownload($filename, $pdfContent),
        };
    }

    /**
     * Save the PDF to a file.
     *
     * @return static
     */
    public function save(string $filePath): static
    {
        $this->output($filePath, OutputDestination::File);
        return $this;
    }

    /**
     * Get the PDF content as a string.
     */
    public function toString(): string
    {
        return $this->output('', OutputDestination::String);
    }

    /**
     * Get the PDF content as base64.
     */
    public function toBase64(): string
    {
        return $this->output('', OutputDestination::Base64);
    }

    /**
     * Stream the PDF inline to the browser.
     */
    public function stream(string $filename = 'document.pdf'): string
    {
        return $this->output($filename, OutputDestination::Inline);
    }

    /**
     * Force download of the PDF.
     */
    public function download(string $filename = 'document.pdf'): string
    {
        return $this->output($filename, OutputDestination::Download);
    }

    /**
     * Create a Laravel HTTP response with the PDF.
     */
    public function response(
        string $filename = 'document.pdf',
        bool $inline = true,
        int $status = 200,
        array $headers = [],
    ): mixed {
        if (!class_exists(\Illuminate\Http\Response::class)) {
            throw new PDFException('Laravel Response class not available.');
        }

        $pdfContent = $this->toString();

        $disposition = $inline ? 'inline' : 'attachment';
        $defaultHeaders = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Content-Length' => strlen($pdfContent),
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ];

        return new \Illuminate\Http\Response(
            $pdfContent,
            $status,
            array_merge($defaultHeaders, $headers),
        );
    }

    /**
     * Write PDF content to file.
     */
    private function writeToFile(string $filename, string $content): string
    {
        $dir = dirname($filename);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $result = file_put_contents($filename, $content);

        if ($result === false) {
            throw new PDFException("Failed to write PDF to file: {$filename}");
        }

        return $content;
    }

    /**
     * Send PDF inline to browser.
     */
    private function sendToInline(string $filename, string $content): string
    {
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
            header('Pragma: public');
            header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
            header('Content-Disposition: inline; filename="' . basename($filename) . '"');
            header('Content-Length: ' . strlen($content));
            echo $content;
        }

        return $content;
    }

    /**
     * Send PDF as download to browser.
     */
    private function sendToDownload(string $filename, string $content): string
    {
        if (!headers_sent()) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Content-Length: ' . strlen($content));
            echo $content;
        }

        return $content;
    }

    /**
     * Clone the document (creates a deep copy).
     */
    public function __clone()
    {
        $this->tcpdf = clone $this->tcpdf;
        $this->signatureManager = clone $this->signatureManager;
    }
}
