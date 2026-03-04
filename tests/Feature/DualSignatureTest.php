<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Feature;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Support\Certificate;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end tests for PDF generation with digital signatures.
 *
 * These tests generate actual signed PDFs and verify the output.
 */
class DualSignatureTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/laravelpdf_sig_tests';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    public function test_generate_pdf_with_single_certification_signature(): void
    {
        [$cert1Pem, $key1Pem] = $this->generateTestCert('Signer One');
        $certificate1 = Certificate::fromPEM($cert1Pem, $key1Pem);

        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->setFont('helvetica', 'B', 16)
            ->cell(0, 10, 'Single Signature Test', 0, 1, 'C')
            ->addCertificationSignature(
                certificate: $certificate1,
                appearance: SignatureAppearance::at(15, 250, 80, 20, 1, 'Primary'),
                permission: CertificatePermission::FormFillingAndSigning,
                info: ['Name' => 'Signer One', 'Reason' => 'Test'],
            );

        $this->assertTrue($pdf->hasSignatures());
        $this->assertSame(1, $pdf->signatureCount());

        $output = $pdf->toString();

        $this->assertStringStartsWith('%PDF', $output);
        // Check that the signature structures are present
        $this->assertStringContainsString('/Type /Sig', $output);
        $this->assertStringContainsString('/Filter /Adobe.PPKLite', $output);
        $this->assertStringContainsString('/SubFilter /adbe.pkcs7.detached', $output);
        $this->assertStringContainsString('/ByteRange', $output);
    }

    public function test_generate_pdf_with_dual_signatures(): void
    {
        [$cert1Pem, $key1Pem] = $this->generateTestCert('First Signer');
        [$cert2Pem, $key2Pem] = $this->generateTestCert('Second Signer');

        $certificate1 = Certificate::fromPEM($cert1Pem, $key1Pem);
        $certificate2 = Certificate::fromPEM($cert2Pem, $key2Pem);

        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->setFont('helvetica', 'B', 16)
            ->cell(0, 10, 'Dual Signature Test', 0, 1, 'C')
            ->lineBreak(10)
            ->setFont('helvetica', '', 11)
            ->multiCell(0, 0, 'This document has been signed by two parties.', align: 'J')
            ->addDualSignatures(
                firstCertificate: $certificate1,
                secondCertificate: $certificate2,
                firstAppearance: SignatureAppearance::at(15, 250, 80, 20, 1, 'Sig1'),
                secondAppearance: SignatureAppearance::at(105, 250, 80, 20, 1, 'Sig2'),
                firstInfo: ['Name' => 'First Signer', 'Reason' => 'Certification'],
                secondInfo: ['Name' => 'Second Signer', 'Reason' => 'Approval'],
            );

        $this->assertSame(2, $pdf->signatureCount());

        // Generate the signed PDF
        $output = $pdf->toString();

        // Verify basic PDF structure
        $this->assertStringStartsWith('%PDF', $output);

        // Should have multiple signature structures (from incremental updates)
        $sigCount = substr_count($output, '/Type /Sig');
        $this->assertGreaterThanOrEqual(2, $sigCount, 'PDF should contain at least 2 signature dictionaries');

        // Should have incremental updates (multiple %%EOF markers)
        $eofCount = substr_count($output, '%%EOF');
        $this->assertGreaterThanOrEqual(2, $eofCount, 'PDF should have incremental updates (multiple %%EOF)');

        // Save for manual inspection
        $outputPath = $this->tempDir . '/dual_signature_test.pdf';
        file_put_contents($outputPath, $output);
        $this->assertFileExists($outputPath);
    }

    public function test_dual_signature_with_pfx(): void
    {
        [$cert1Pem, $key1Pem] = $this->generateTestCert('PFX Signer 1');
        [$cert2Pem, $key2Pem] = $this->generateTestCert('PFX Signer 2');

        // Create PFX files
        $pfx1Path = $this->tempDir . '/signer1.pfx';
        $pfx2Path = $this->tempDir . '/signer2.pfx';

        $certRes1 = openssl_x509_read($cert1Pem);
        $keyRes1 = openssl_pkey_get_private($key1Pem);
        openssl_pkcs12_export_to_file($certRes1, $pfx1Path, $keyRes1, 'pass1');

        $certRes2 = openssl_x509_read($cert2Pem);
        $keyRes2 = openssl_pkey_get_private($key2Pem);
        openssl_pkcs12_export_to_file($certRes2, $pfx2Path, $keyRes2, 'pass2');

        $certificate1 = Certificate::fromPFX($pfx1Path, 'pass1');
        $certificate2 = Certificate::fromPFX($pfx2Path, 'pass2');

        $pdf = PDFDocument::create()
            ->showHeader(false)
            ->showFooter(false)
            ->addPage()
            ->writeHTML('<h1>PFX Dual Signature Test</h1>')
            ->addDualSignatures(
                firstCertificate: $certificate1,
                secondCertificate: $certificate2,
            );

        $output = $pdf->toString();
        $this->assertStringStartsWith('%PDF', $output);

        $eofCount = substr_count($output, '%%EOF');
        $this->assertGreaterThanOrEqual(2, $eofCount);
    }

    /**
     * Generate a self-signed test certificate.
     *
     * @return array{string, string} [certPEM, keyPEM]
     */
    private function generateTestCert(string $cn = 'Test'): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $csr = openssl_csr_new([
            'CN' => $cn,
            'O' => 'LaravelPDF Tests',
            'C' => 'BR',
        ], $key);
        $cert = openssl_csr_sign($csr, null, $key, 365);

        $certPem = '';
        openssl_x509_export($cert, $certPem);

        $keyPem = '';
        openssl_pkey_export($key, $keyPem);

        return [$certPem, $keyPem];
    }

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
