<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Signature\DigitalSignature;
use LMoreli\LaravelPDF\Signature\MultiSignatureManager;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Support\Certificate;
use LMoreli\LaravelPDF\Support\TimestampAuthority;

/**
 * Trait for digital signature operations.
 */
trait ManagesSignatures
{
    /** @var MultiSignatureManager */
    protected MultiSignatureManager $signatureManager;

    /**
     * Initialize the signature manager.
     */
    protected function initSignatureManager(): void
    {
        $this->signatureManager = new MultiSignatureManager();
    }

    /**
     * Add a certification (primary) digital signature.
     *
     * This must be the first signature and sets the document permissions.
     */
    public function addCertificationSignature(
        Certificate $certificate,
        SignatureAppearance $appearance,
        CertificatePermission $permission = CertificatePermission::FormFillingAndSigning,
        array $info = [],
        ?TimestampAuthority $tsa = null,
        int $maxSignatureLength = 32768,
    ): static {
        $signature = new DigitalSignature(
            certificate: $certificate,
            appearance: $appearance,
            type: SignatureType::Certification,
            permission: $permission,
            info: $info,
            timestampAuthority: $tsa,
            maxSignatureLength: $maxSignatureLength,
        );

        $this->signatureManager->addCertificationSignature($signature);
        return $this;
    }

    /**
     * Add an approval (secondary) digital signature.
     *
     * Can be added after a certification signature.
     */
    public function addApprovalSignature(
        Certificate $certificate,
        SignatureAppearance $appearance,
        array $info = [],
        ?TimestampAuthority $tsa = null,
        int $maxSignatureLength = 32768,
    ): static {
        $signature = new DigitalSignature(
            certificate: $certificate,
            appearance: $appearance,
            type: SignatureType::Approval,
            permission: CertificatePermission::FormFillingAndSigning,
            info: $info,
            timestampAuthority: $tsa,
            maxSignatureLength: $maxSignatureLength,
        );

        $this->signatureManager->addApprovalSignature($signature);
        return $this;
    }

    /**
     * Convenience method: Add two signatures at once.
     *
     * The first certificate becomes the certification signature,
     * the second becomes the approval signature.
     */
    public function addDualSignatures(
        Certificate $firstCertificate,
        Certificate $secondCertificate,
        ?SignatureAppearance $firstAppearance = null,
        ?SignatureAppearance $secondAppearance = null,
        CertificatePermission $permission = CertificatePermission::FormFillingAndSigning,
        array $firstInfo = [],
        array $secondInfo = [],
    ): static {
        $firstAppearance ??= SignatureAppearance::invisible(page: -1, name: 'Signature 1');
        $secondAppearance ??= SignatureAppearance::invisible(page: -1, name: 'Signature 2');

        $this->addCertificationSignature(
            certificate: $firstCertificate,
            appearance: $firstAppearance,
            permission: $permission,
            info: $firstInfo,
        );

        $this->addApprovalSignature(
            certificate: $secondCertificate,
            appearance: $secondAppearance,
            info: $secondInfo,
        );

        return $this;
    }

    /**
     * Get the signature manager for advanced operations.
     */
    public function signatures(): MultiSignatureManager
    {
        return $this->signatureManager;
    }

    /**
     * Check if any signatures are registered.
     */
    public function hasSignatures(): bool
    {
        return $this->signatureManager->count() > 0;
    }

    /**
     * Get the number of registered signatures.
     */
    public function signatureCount(): int
    {
        return $this->signatureManager->count();
    }

    /**
     * Clear all registered signatures.
     */
    public function clearSignatures(): static
    {
        $this->signatureManager->reset();
        return $this;
    }
}
