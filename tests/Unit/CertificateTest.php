<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Unit;

use InvalidArgumentException;
use LMoreli\LaravelPDF\Support\Certificate;
use PHPUnit\Framework\TestCase;

class CertificateTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/laravelpdf_cert_tests';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    public function test_create_from_pem(): void
    {
        // Generate a self-signed certificate
        [$certPem, $keyPem] = $this->generateTestCertificate();

        $cert = Certificate::fromPEM($certPem, $keyPem);

        $this->assertNotEmpty($cert->certificate);
        $this->assertNotEmpty($cert->privateKey);
    }

    public function test_create_from_pfx(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate();

        // Create PFX file
        $pfxPath = $this->tempDir . '/test.pfx';
        $certResource = openssl_x509_read($certPem);
        $keyResource = openssl_pkey_get_private($keyPem);
        openssl_pkcs12_export_to_file($certResource, $pfxPath, $keyResource, 'testpass');

        $cert = Certificate::fromPFX($pfxPath, 'testpass');

        $this->assertNotEmpty($cert->certificate);
        $this->assertNotEmpty($cert->privateKey);
    }

    public function test_pfx_wrong_password_throws(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate();

        $pfxPath = $this->tempDir . '/test_wrong_pass.pfx';
        $certResource = openssl_x509_read($certPem);
        $keyResource = openssl_pkey_get_private($keyPem);
        openssl_pkcs12_export_to_file($certResource, $pfxPath, $keyResource, 'correct');

        $this->expectException(InvalidArgumentException::class);
        Certificate::fromPFX($pfxPath, 'wrong_password');
    }

    public function test_pfx_not_found_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Certificate::fromPFX('/nonexistent/path.pfx', '');
    }

    public function test_empty_certificate_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Certificate('');
    }

    public function test_get_subject_name(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate('Test Subject CN');

        $cert = Certificate::fromPEM($certPem, $keyPem);
        $name = $cert->getSubjectName();

        $this->assertSame('Test Subject CN', $name);
    }

    public function test_is_valid(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate();

        $cert = Certificate::fromPEM($certPem, $keyPem);

        $this->assertTrue($cert->isValid());
    }

    public function test_get_info(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate('Info Test');

        $cert = Certificate::fromPEM($certPem, $keyPem);
        $info = $cert->getInfo();

        $this->assertIsArray($info);
        $this->assertArrayHasKey('subject', $info);
        $this->assertSame('Info Test', $info['subject']['CN']);
    }

    public function test_validate_valid_cert(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate();

        $cert = Certificate::fromPEM($certPem, $keyPem);
        $result = $cert->validate();

        $this->assertSame($cert, $result);
    }

    public function test_validate_mismatched_key_throws(): void
    {
        [$certPem1, ] = $this->generateTestCertificate('Cert 1');
        [, $keyPem2] = $this->generateTestCertificate('Cert 2');

        $cert = Certificate::fromPEM($certPem1, $keyPem2);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match');
        $cert->validate();
    }

    public function test_effective_private_key_defaults_to_cert(): void
    {
        $cert = new Certificate('dummy-cert-content');

        $this->assertSame('dummy-cert-content', $cert->getEffectivePrivateKey());
    }

    public function test_from_files(): void
    {
        [$certPem, $keyPem] = $this->generateTestCertificate();

        $certPath = $this->tempDir . '/test_cert.pem';
        $keyPath = $this->tempDir . '/test_key.pem';

        file_put_contents($certPath, $certPem);
        file_put_contents($keyPath, $keyPem);

        $cert = Certificate::fromFiles($certPath, $keyPath);

        $this->assertNotEmpty($cert->certificate);
        $this->assertNotEmpty($cert->privateKey);
    }

    /**
     * Generate a self-signed test certificate.
     *
     * @return array{string, string} [certPEM, keyPEM]
     */
    private function generateTestCertificate(string $cn = 'Test Certificate'): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);

        $csr = openssl_csr_new([
            'CN' => $cn,
            'O' => 'Test Organization',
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
