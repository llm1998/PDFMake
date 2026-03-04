<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Unit;

use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;
use LMoreli\LaravelPDF\Enums\OutputDestination;
use PHPUnit\Framework\TestCase;

class PDFDocumentTest extends TestCase
{
    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/laravelpdf_tests';
        if (!is_dir($this->outputDir)) {
            mkdir($this->outputDir, 0755, true);
        }
    }

    public function test_create_basic_pdf(): void
    {
        $pdf = PDFDocument::create();
        $this->assertInstanceOf(PDFDocument::class, $pdf);
    }

    public function test_create_with_format(): void
    {
        $pdf = PDFDocument::create(
            orientation: PageOrientation::Landscape,
            format: PageFormat::Letter,
        );
        $this->assertInstanceOf(PDFDocument::class, $pdf);
    }

    public function test_fluent_api_returns_self(): void
    {
        $pdf = PDFDocument::create();

        $result = $pdf->setTitle('Test')
            ->setAuthor('Test Author')
            ->showHeader(false)
            ->showFooter(false);

        $this->assertSame($pdf, $result);
    }

    public function test_add_page_and_content(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->setFont('helvetica', 'B', 16)
            ->cell(0, 10, 'Test Content', 0, 1, 'C');

        $content = $pdf->toString();

        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_from_html(): void
    {
        $pdf = PDFDocument::fromHTML('<h1>Hello World</h1><p>Test paragraph</p>');

        $content = $pdf->toString();

        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_save_to_file(): void
    {
        $path = $this->outputDir . '/test_save.pdf';

        PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->cell(0, 10, 'Save Test')
            ->save($path);

        $this->assertFileExists($path);
        $this->assertStringStartsWith('%PDF', file_get_contents($path));
    }

    public function test_to_base64(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->cell(0, 10, 'Base64 Test');

        $base64 = $pdf->toBase64();

        $this->assertNotEmpty($base64);
        $decoded = base64_decode($base64, true);
        $this->assertNotFalse($decoded);
        $this->assertStringStartsWith('%PDF', $decoded);
    }

    public function test_multi_page(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false);

        for ($i = 1; $i <= 5; $i++) {
            $pdf->addPage()
                ->setFont('helvetica', 'B', 16)
                ->cell(0, 10, "Page {$i}", 0, 1, 'C');
        }

        $this->assertSame(5, $pdf->getNumPages());
    }

    public function test_html_content(): void
    {
        $html = '<h1>Title</h1>
            <p>Paragraph with <strong>bold</strong> and <em>italic</em> text.</p>
            <ul><li>Item 1</li><li>Item 2</li></ul>
            <table border="1"><tr><th>A</th><th>B</th></tr><tr><td>1</td><td>2</td></tr></table>';

        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->writeHTML($html);

        $content = $pdf->toString();
        $this->assertNotEmpty($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_table_generation(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->table(
                headers: ['Name', 'Value'],
                rows: [
                    ['Alpha', '100'],
                    ['Beta', '200'],
                    ['Gamma', '300'],
                ],
            );

        $content = $pdf->toString();
        $this->assertNotEmpty($content);
    }

    public function test_font_settings(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->setFont('courier', 'BI', 14)
            ->setTextColor(255, 0, 0)
            ->cell(0, 10, 'Red Courier Bold Italic');

        $content = $pdf->toString();
        $this->assertNotEmpty($content);
    }

    public function test_hex_colors(): void
    {
        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->setTextColorHex('#FF0000')
            ->setFillColorHex('#00FF00')
            ->setDrawColorHex('#0000FF')
            ->cell(0, 10, 'Colored Cell', 1, 1, 'C', true);

        $content = $pdf->toString();
        $this->assertNotEmpty($content);
    }

    public function test_document_info(): void
    {
        $pdf = PDFDocument::create()
            ->setDocumentInfo(
                title: 'Test Title',
                author: 'Test Author',
                subject: 'Test Subject',
                keywords: 'test, pdf, keywords',
                creator: 'Test Creator',
            )
            ->addPage()
            ->cell(0, 10, 'Info Test');

        $content = $pdf->toString();
        $this->assertStringContainsString('Test Title', $content);
        $this->assertStringContainsString('Test Author', $content);
    }

    public function test_no_signatures_by_default(): void
    {
        $pdf = PDFDocument::create();
        $this->assertFalse($pdf->hasSignatures());
        $this->assertSame(0, $pdf->signatureCount());
    }

    public function test_get_tcpdf_instance(): void
    {
        $pdf = PDFDocument::create();
        $tcpdf = $pdf->getTCPDF();

        $this->assertInstanceOf(\LMoreli\LaravelPDF\Support\ExtendedTCPDF::class, $tcpdf);
    }

    public function test_clone(): void
    {
        $original = PDFDocument::create()
            ->setTitle('Original');

        $clone = clone $original;
        $clone->setTitle('Clone');

        // They should be independent
        $this->assertNotSame($original->getTCPDF(), $clone->getTCPDF());
    }

    protected function tearDown(): void
    {
        // Clean up test files
        $files = glob($this->outputDir . '/*.pdf');
        if ($files) {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
        @rmdir($this->outputDir);
    }
}
