<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Support;

use InvalidArgumentException;

/**
 * Manages named certificate profiles from config.
 *
 * Allows loading certificates by name as defined in the
 * laravelpdf.signatures.certificates config array.
 */
class CertificateManager
{
    /** @var array<string, array> */
    private array $profiles;

    /** @var array<string, Certificate> Cached certificate instances */
    private array $cache = [];

    public function __construct(array $profiles = [])
    {
        $this->profiles = $profiles;
    }

    /**
     * Get a certificate by profile name.
     *
     * @throws InvalidArgumentException If the profile doesn't exist
     */
    public function get(string $name): Certificate
    {
        if (isset($this->cache[$name])) {
            return $this->cache[$name];
        }

        if (!isset($this->profiles[$name])) {
            throw new InvalidArgumentException(
                "Certificate profile '{$name}' not found. Available profiles: " . implode(', ', array_keys($this->profiles))
            );
        }

        $profile = $this->profiles[$name];
        $cert = $this->createFromProfile($profile);
        $this->cache[$name] = $cert;

        return $cert;
    }

    /**
     * Check if a certificate profile exists.
     */
    public function has(string $name): bool
    {
        return isset($this->profiles[$name]);
    }

    /**
     * Get all available profile names.
     *
     * @return string[]
     */
    public function available(): array
    {
        return array_keys($this->profiles);
    }

    /**
     * Add a certificate profile at runtime.
     */
    public function add(string $name, array $profile): self
    {
        $this->profiles[$name] = $profile;
        unset($this->cache[$name]); // Clear cache
        return $this;
    }

    /**
     * Create a Certificate instance from a profile config array.
     */
    private function createFromProfile(array $profile): Certificate
    {
        $type = $profile['type'] ?? 'pfx';

        return match ($type) {
            'pfx', 'p12' => Certificate::fromPFX(
                pfxPath: $profile['path'],
                password: $profile['password'] ?? '',
            ),
            'pem' => Certificate::fromPEM(
                certPEM: $profile['cert'] ?? '',
                keyPEM: $profile['key'] ?? '',
                password: $profile['password'] ?? '',
                extraCertsPEM: $profile['extra_certs'] ?? '',
            ),
            'files' => Certificate::fromFiles(
                certPath: $profile['cert_path'] ?? $profile['path'] ?? '',
                keyPath: $profile['key_path'] ?? '',
                password: $profile['password'] ?? '',
                extraCertsPath: $profile['extra_certs_path'] ?? '',
            ),
            default => throw new InvalidArgumentException(
                "Unknown certificate type: '{$type}'. Supported: pfx, p12, pem, files"
            ),
        };
    }
}
