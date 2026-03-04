<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Support;

use InvalidArgumentException;

/**
 * Represents a digital certificate for PDF signing.
 *
 * Wraps certificate and private key data with validation.
 */
readonly class Certificate
{
    /**
     * @param string $certificate PEM certificate content or file:// path
     * @param string $privateKey  PEM private key content or file:// path (defaults to certificate)
     * @param string $password    Private key password
     * @param string $extraCerts  Path to file with extra CA certificates for the chain
     */
    public function __construct(
        public string $certificate,
        public string $privateKey = '',
        public string $password = '',
        public string $extraCerts = '',
    ) {
        if (empty($this->certificate)) {
            throw new InvalidArgumentException('Certificate content or path is required.');
        }
    }

    /**
     * Create a Certificate from file paths.
     */
    public static function fromFiles(
        string $certPath,
        string $keyPath = '',
        string $password = '',
        string $extraCertsPath = '',
    ): self {
        $certContent = self::resolveFilePath($certPath);
        $keyContent = $keyPath ? self::resolveFilePath($keyPath) : $certContent;
        $extraCerts = $extraCertsPath ? self::resolveFilePath($extraCertsPath) : '';

        return new self(
            certificate: $certContent,
            privateKey: $keyContent,
            password: $password,
            extraCerts: $extraCerts,
        );
    }

    /**
     * Create a Certificate from PEM string content.
     */
    public static function fromPEM(
        string $certPEM,
        string $keyPEM = '',
        string $password = '',
        string $extraCertsPEM = '',
    ): self {
        return new self(
            certificate: $certPEM,
            privateKey: $keyPEM ?: $certPEM,
            password: $password,
            extraCerts: $extraCertsPEM,
        );
    }

    /**
     * Create a Certificate from a PFX/P12 file.
     */
    public static function fromPFX(
        string $pfxPath,
        string $password = '',
    ): self {
        if (!file_exists($pfxPath)) {
            throw new InvalidArgumentException("PFX file not found: {$pfxPath}");
        }

        $pfxContent = file_get_contents($pfxPath);

        if ($pfxContent === false) {
            throw new InvalidArgumentException("Unable to read PFX file: {$pfxPath}");
        }

        $certs = [];
        if (!openssl_pkcs12_read($pfxContent, $certs, $password)) {
            throw new InvalidArgumentException(
                'Unable to parse PFX file. Check password and file integrity. OpenSSL error: ' . openssl_error_string()
            );
        }

        $extraCerts = '';
        if (!empty($certs['extracerts']) && is_array($certs['extracerts'])) {
            $extraCerts = implode("\n", $certs['extracerts']);
        }

        return new self(
            certificate: $certs['cert'],
            privateKey: $certs['pkey'],
            password: '',
            extraCerts: $extraCerts,
        );
    }

    /**
     * Get the effective private key (defaults to certificate if not set).
     */
    public function getEffectivePrivateKey(): string
    {
        return $this->privateKey ?: $this->certificate;
    }

    /**
     * Validate that the certificate and key are readable by OpenSSL.
     *
     * @throws InvalidArgumentException
     */
    public function validate(): self
    {
        $certContent = $this->resolveCertContent();

        $cert = @openssl_x509_read($certContent);
        if ($cert === false) {
            throw new InvalidArgumentException(
                'Invalid certificate. OpenSSL error: ' . openssl_error_string()
            );
        }

        $keyContent = $this->resolveKeyContent();
        $key = @openssl_pkey_get_private($keyContent, $this->password);
        if ($key === false) {
            throw new InvalidArgumentException(
                'Invalid private key or wrong password. OpenSSL error: ' . openssl_error_string()
            );
        }

        // Verify the key matches the certificate
        if (!openssl_x509_check_private_key($cert, $key)) {
            throw new InvalidArgumentException(
                'Private key does not match the certificate.'
            );
        }

        return $this;
    }

    /**
     * Get certificate info (subject, issuer, validity, etc.).
     */
    public function getInfo(): array
    {
        $certContent = $this->resolveCertContent();
        $cert = @openssl_x509_read($certContent);

        if ($cert === false) {
            return [];
        }

        return openssl_x509_parse($cert) ?: [];
    }

    /**
     * Get the subject common name from the certificate.
     */
    public function getSubjectName(): string
    {
        $info = $this->getInfo();
        return $info['subject']['CN'] ?? $info['subject']['O'] ?? 'Unknown';
    }

    /**
     * Check if the certificate is still valid.
     */
    public function isValid(): bool
    {
        $info = $this->getInfo();

        if (empty($info)) {
            return false;
        }

        $now = time();
        $validFrom = $info['validFrom_time_t'] ?? 0;
        $validTo = $info['validTo_time_t'] ?? 0;

        return $now >= $validFrom && $now <= $validTo;
    }

    private function resolveCertContent(): string
    {
        if (str_starts_with($this->certificate, 'file://')) {
            $path = substr($this->certificate, 7);
            $content = file_get_contents($path);
            if ($content === false) {
                throw new InvalidArgumentException("Cannot read certificate file: {$path}");
            }
            return $content;
        }

        return $this->certificate;
    }

    private function resolveKeyContent(): string
    {
        $key = $this->getEffectivePrivateKey();

        if (str_starts_with($key, 'file://')) {
            $path = substr($key, 7);
            $content = file_get_contents($path);
            if ($content === false) {
                throw new InvalidArgumentException("Cannot read private key file: {$path}");
            }
            return $content;
        }

        return $key;
    }

    private static function resolveFilePath(string $path): string
    {
        if (str_starts_with($path, 'file://')) {
            return $path;
        }

        if (!file_exists($path)) {
            throw new InvalidArgumentException("File not found: {$path}");
        }

        return 'file://' . realpath($path);
    }
}
