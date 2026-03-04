<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Load;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;
use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Support\Certificate;
use PHPUnit\Framework\TestCase;

/**
 * Load & stress tests for LaravelPDF.
 *
 * Measures throughput, memory usage, and timing for
 * PDF generation, HTML rendering, and digital signatures.
 *
 * Run with: docker exec laravelpdf-dev php -d memory_limit=512M vendor/bin/phpunit tests/Load --colors=always
 */
class LoadTest extends TestCase
{
    private string $tempDir;
    private ?Certificate $certificate1 = null;
    private ?Certificate $certificate2 = null;

    /** Threshold multiplier — tests fail if they exceed this x the baseline */
    private const SLOW_THRESHOLD = 5.0;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/laravelpdf_load';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    // ─── Helpers ──────────────────────────────────────────────

    private function getCertificate1(): Certificate
    {
        if ($this->certificate1 === null) {
            [$cert, $key] = $this->generateTestCert('Load Signer 1');
            $this->certificate1 = Certificate::fromPEM($cert, $key);
        }
        return $this->certificate1;
    }

    private function getCertificate2(): Certificate
    {
        if ($this->certificate2 === null) {
            [$cert, $key] = $this->generateTestCert('Load Signer 2');
            $this->certificate2 = Certificate::fromPEM($cert, $key);
        }
        return $this->certificate2;
    }

    private function generateTestCert(string $cn): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $csr = openssl_csr_new([
            'CN' => $cn,
            'O' => 'LaravelPDF Load Tests',
            'C' => 'BR',
        ], $key);
        $cert = openssl_csr_sign($csr, null, $key, 365);

        $certPem = '';
        openssl_x509_export($cert, $certPem);
        $keyPem = '';
        openssl_pkey_export($key, $keyPem);

        return [$certPem, $keyPem];
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < 3) {
            $size /= 1024;
            $i++;
        }
        return sprintf('%.2f %s', $size, $units[$i]);
    }

    private function report(string $label, int $iterations, float $elapsed, int $memStart, int $memEnd): void
    {
        $perOp = $elapsed / $iterations * 1000; // ms
        $opsPerSec = $iterations / $elapsed;
        $memUsed = $memEnd - $memStart;

        fwrite(STDERR, sprintf(
            "\n  📊 %-40s | %4d iter | %7.2f s | %7.2f ms/op | %7.1f ops/s | Mem: %s (Δ %s)\n",
            $label,
            $iterations,
            $elapsed,
            $perOp,
            $opsPerSec,
            $this->formatBytes($memEnd),
            $this->formatBytes(max(0, $memUsed)),
        ));
    }

    // ─── 1. Simple PDF Generation ─────────────────────────────

    public function test_load_simple_pdf_generation(): void
    {
        $iterations = 50;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->setFont('helvetica', 'B', 16)
                ->cell(0, 10, "Load Test Document #{$i}", 0, 1, 'C')
                ->setFont('helvetica', '', 12)
                ->cell(0, 8, 'This is a simple load test PDF', 0, 1);

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('Simple PDF generation', $iterations, $elapsed, $memStart, $memEnd);

        // Sanity: 50 PDFs should take less than 30 seconds
        $this->assertLessThan(30.0, $elapsed, 'Simple PDF generation is too slow');
    }

    // ─── 2. Multi-page PDF Generation ─────────────────────────

    public function test_load_multipage_pdf_generation(): void
    {
        $iterations = 20;
        $pagesPerDoc = 10;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false);

            for ($p = 1; $p <= $pagesPerDoc; $p++) {
                $pdf->addPage()
                    ->setFont('helvetica', 'B', 14)
                    ->cell(0, 10, "Document {$i} — Page {$p} of {$pagesPerDoc}", 0, 1, 'C')
                    ->setFont('helvetica', '', 10);

                // Add filler content
                for ($line = 0; $line < 20; $line++) {
                    $pdf->cell(0, 5, "Lorem ipsum dolor sit amet, consectetur adipiscing elit. Line {$line}.", 0, 1);
                }
            }

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
            $this->assertGreaterThan(5000, strlen($output), 'Multi-page PDF too small');
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report("Multi-page PDF ({$pagesPerDoc}p x {$iterations})", $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(60.0, $elapsed, 'Multi-page PDF generation is too slow');
    }

    // ─── 3. HTML to PDF ───────────────────────────────────────

    public function test_load_html_to_pdf(): void
    {
        $iterations = 30;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        $html = <<<'HTML'
        <h1 style="color:#2c3e50; text-align:center;">Relatório de Carga</h1>
        <hr>
        <table border="1" cellpadding="5" cellspacing="0" style="width:100%;">
            <thead>
                <tr style="background-color:#3498db; color:white;">
                    <th>ID</th><th>Nome</th><th>Valor</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>001</td><td>Item Alpha</td><td>R$ 1.250,00</td><td>Ativo</td></tr>
                <tr><td>002</td><td>Item Beta</td><td>R$ 3.780,50</td><td>Inativo</td></tr>
                <tr><td>003</td><td>Item Gamma</td><td>R$ 920,00</td><td>Ativo</td></tr>
                <tr><td>004</td><td>Item Delta</td><td>R$ 15.400,00</td><td>Pendente</td></tr>
                <tr><td>005</td><td>Item Epsilon</td><td>R$ 7.200,75</td><td>Ativo</td></tr>
            </tbody>
        </table>
        <br>
        <p style="text-align:justify;">
            Este é um documento gerado automaticamente para fins de teste de carga.
            O objetivo é medir a performance da conversão HTML → PDF em alta escala.
        </p>
        HTML;

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->writeHTML($html);

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('HTML to PDF', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(60.0, $elapsed, 'HTML to PDF generation is too slow');
    }

    // ─── 4. Heavy HTML (large table) ─────────────────────────

    public function test_load_heavy_html_table(): void
    {
        $iterations = 5;
        $rowCount = 200;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        // Build a big HTML table
        $rows = '';
        for ($r = 1; $r <= $rowCount; $r++) {
            $rows .= "<tr><td>{$r}</td><td>Produto {$r}</td><td>Descrição do item número {$r}</td>"
                    . "<td>R$ " . number_format($r * 99.9, 2, ',', '.') . "</td></tr>\n";
        }

        $html = <<<HTML
        <h2>Relatório com {$rowCount} linhas</h2>
        <table border="1" cellpadding="3" cellspacing="0" style="width:100%; font-size:8pt;">
            <thead>
                <tr style="background-color:#2c3e50; color:white;">
                    <th>#</th><th>Produto</th><th>Descrição</th><th>Valor</th>
                </tr>
            </thead>
            <tbody>{$rows}</tbody>
        </table>
        HTML;

        $sizes = [];

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->writeHTML($html);

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
            $sizes[] = strlen($output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $avgSize = array_sum($sizes) / count($sizes);
        $this->report("Heavy HTML table ({$rowCount} rows x {$iterations})", $iterations, $elapsed, $memStart, $memEnd);
        fwrite(STDERR, sprintf("     Avg PDF size: %s\n", $this->formatBytes((int) $avgSize)));

        $this->assertLessThan(120.0, $elapsed, 'Heavy HTML table generation is too slow');
    }

    // ─── 5. Single Digital Signature ──────────────────────────

    public function test_load_single_signature(): void
    {
        $iterations = 10;
        $cert = $this->getCertificate1();
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->setFont('helvetica', 'B', 14)
                ->cell(0, 10, "Signed Document #{$i}", 0, 1, 'C')
                ->addCertificationSignature(
                    certificate: $cert,
                    appearance: SignatureAppearance::at(15, 250, 80, 20, 1, "Sig{$i}"),
                    permission: CertificatePermission::FormFillingAndSigning,
                    info: ['Name' => 'Load Signer', 'Reason' => 'Load Test'],
                );

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
            $this->assertStringContainsString('/Type /Sig', $output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('Single digital signature', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(60.0, $elapsed, 'Single signature is too slow');
    }

    // ─── 6. Dual Digital Signatures ───────────────────────────

    public function test_load_dual_signatures(): void
    {
        $iterations = 10;
        $cert1 = $this->getCertificate1();
        $cert2 = $this->getCertificate2();
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->setFont('helvetica', 'B', 14)
                ->cell(0, 10, "Dual Signed #{$i}", 0, 1, 'C')
                ->addCertificationSignature(
                    certificate: $cert1,
                    appearance: SignatureAppearance::at(15, 250, 80, 20, 1, "Cert{$i}"),
                    permission: CertificatePermission::FormFillingAndSigning,
                    info: ['Name' => 'Certifier', 'Reason' => 'Certification'],
                )
                ->addApprovalSignature(
                    certificate: $cert2,
                    appearance: SignatureAppearance::at(105, 250, 80, 20, 1, "Appr{$i}"),
                    info: ['Name' => 'Approver', 'Reason' => 'Approval'],
                );

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);

            $sigCount = substr_count($output, '/Type /Sig');
            $this->assertGreaterThanOrEqual(2, $sigCount);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('Dual digital signatures', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(120.0, $elapsed, 'Dual signatures too slow');
    }

    // ─── 7. File Save Throughput ──────────────────────────────

    public function test_load_file_save_throughput(): void
    {
        $iterations = 30;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $filePath = $this->tempDir . "/load_doc_{$i}.pdf";

            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->setFont('helvetica', '', 12)
                ->cell(0, 10, "File Save Test #{$i}", 0, 1);

            $pdf->save($filePath);

            $this->assertFileExists($filePath);
            $this->assertGreaterThan(500, filesize($filePath));
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('File save throughput', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(30.0, $elapsed, 'File save throughput too slow');
    }

    // ─── 8. Memory Leak Detection ─────────────────────────────

    public function test_memory_leak_detection(): void
    {
        $iterations = 30;
        $memSamples = [];

        // Warm up
        for ($i = 0; $i < 3; $i++) {
            $pdf = PDFDocument::create()->showHeader(false)->showFooter(false)
                ->addPage()->cell(0, 10, 'warmup', 0, 1);
            $pdf->toString();
            unset($pdf);
        }

        gc_collect_cycles();
        $baseline = memory_get_usage();

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->setFont('helvetica', '', 12)
                ->cell(0, 10, "Leak check #{$i}", 0, 1)
                ->writeHTML('<p>HTML content with <b>formatting</b> for iteration ' . $i . '</p>');

            $pdf->toString();
            unset($pdf);

            if ($i % 5 === 0) {
                gc_collect_cycles();
                $memSamples[] = memory_get_usage() - $baseline;
            }
        }

        gc_collect_cycles();
        $finalDelta = memory_get_usage() - $baseline;

        fwrite(STDERR, sprintf(
            "\n  🧠 Memory leak check: baseline %s | final Δ %s | samples: [%s]\n",
            $this->formatBytes($baseline),
            $this->formatBytes(max(0, $finalDelta)),
            implode(', ', array_map(fn($s) => $this->formatBytes(max(0, $s)), $memSamples)),
        ));

        // Allow up to 5 MB growth over 30 iterations — beyond that it's a leak
        $this->assertLessThan(
            5 * 1024 * 1024,
            max(0, $finalDelta),
            'Possible memory leak detected: memory grew by ' . $this->formatBytes(max(0, $finalDelta)),
        );
    }

    // ─── 9. Concurrent-like Burst (Sequential Rapid Fire) ─────

    public function test_load_rapid_burst_generation(): void
    {
        $iterations = 100;
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false)
                ->addPage()
                ->cell(0, 10, "Burst #{$i}", 0, 1);

            $output = $pdf->toString();
            $this->assertNotEmpty($output);
            unset($pdf, $output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('Rapid burst (100 PDFs)', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(60.0, $elapsed, 'Rapid burst too slow');
    }

    // ─── 10. Mixed Workload ───────────────────────────────────

    public function test_load_mixed_workload(): void
    {
        $iterations = 20;
        $cert = $this->getCertificate1();
        $memStart = memory_get_usage(true);
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $pdf = PDFDocument::create()
                ->showHeader(false)
                ->showFooter(false);

            // Mix: multiple pages with different content types
            // Page 1: Text
            $pdf->addPage()
                ->setFont('helvetica', 'B', 16)
                ->cell(0, 10, "Mixed Workload Doc #{$i}", 0, 1, 'C')
                ->setFont('helvetica', '', 11);

            for ($line = 0; $line < 10; $line++) {
                $pdf->cell(0, 6, "Paragraph line {$line}: Lorem ipsum dolor sit amet.", 0, 1);
            }

            // Page 2: HTML table
            $pdf->addPage()
                ->writeHTML('
                    <h2>Tabela de Dados</h2>
                    <table border="1" cellpadding="4" style="width:100%;">
                        <tr><th>Col A</th><th>Col B</th><th>Col C</th></tr>
                        <tr><td>Data 1</td><td>Data 2</td><td>Data 3</td></tr>
                        <tr><td>Data 4</td><td>Data 5</td><td>Data 6</td></tr>
                        <tr><td>Data 7</td><td>Data 8</td><td>Data 9</td></tr>
                    </table>
                ');

            // Page 3: More text
            $pdf->addPage()
                ->setFont('courier', '', 10);
            for ($line = 0; $line < 30; $line++) {
                $pdf->cell(0, 4, str_repeat('X', 80), 0, 1);
            }

            // Add signature on every other iteration
            if ($i % 2 === 0) {
                $pdf->addCertificationSignature(
                    certificate: $cert,
                    appearance: SignatureAppearance::at(15, 270, 80, 15, 1, "MixSig{$i}"),
                    permission: CertificatePermission::FormFillingAndSigning,
                    info: ['Name' => 'Mixed Signer', 'Reason' => 'Mixed load test'],
                );
            }

            $output = $pdf->toString();
            $this->assertStringStartsWith('%PDF', $output);
            unset($pdf, $output);
        }

        $elapsed = (hrtime(true) - $start) / 1e9;
        $memEnd = memory_get_usage(true);

        $this->report('Mixed workload (text+HTML+sig)', $iterations, $elapsed, $memStart, $memEnd);
        $this->assertLessThan(120.0, $elapsed, 'Mixed workload too slow');
    }

    // ─── Teardown ─────────────────────────────────────────────

    protected function tearDown(): void
    {
        $files = glob($this->tempDir . '/*');
        if ($files) {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
        @rmdir($this->tempDir);
    }
}
