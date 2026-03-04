<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Signature;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Support\Certificate;
use LMoreli\LaravelPDF\Support\TimestampAuthority;

/**
 * Represents a complete digital signature configuration.
 *
 * Combines certificate, appearance, metadata, and type information
 * needed to apply a signature to a PDF document.
 */
class DigitalSignature
{
    public function __construct(
        public readonly Certificate $certificate,
        public readonly SignatureAppearance $appearance,
        public readonly SignatureType $type = SignatureType::Certification,
        public readonly CertificatePermission $permission = CertificatePermission::FormFillingAndSigning,
        public readonly array $info = [],
        public readonly ?TimestampAuthority $timestampAuthority = null,
        public readonly int $maxSignatureLength = 32768,
    ) {}

    /**
     * Create a certification signature (first/primary signature).
     */
    public static function certification(
        Certificate $certificate,
        SignatureAppearance $appearance,
        CertificatePermission $permission = CertificatePermission::FormFillingAndSigning,
        array $info = [],
        ?TimestampAuthority $tsa = null,
    ): self {
        return new self(
            certificate: $certificate,
            appearance: $appearance,
            type: SignatureType::Certification,
            permission: $permission,
            info: $info,
            timestampAuthority: $tsa,
        );
    }

    /**
     * Create an approval signature (subsequent/secondary signature).
     */
    public static function approval(
        Certificate $certificate,
        SignatureAppearance $appearance,
        array $info = [],
        ?TimestampAuthority $tsa = null,
    ): self {
        return new self(
            certificate: $certificate,
            appearance: $appearance,
            type: SignatureType::Approval,
            permission: CertificatePermission::FormFillingAndSigning,
            info: $info,
            timestampAuthority: $tsa,
        );
    }

    /**
     * Get the signer name from info or certificate.
     */
    public function getSignerName(): string
    {
        return $this->info['Name'] ?? $this->certificate->getSubjectName();
    }

    /**
     * Get the signature reason.
     */
    public function getReason(): string
    {
        return $this->info['Reason'] ?? '';
    }

    /**
     * Get the signature location.
     */
    public function getLocation(): string
    {
        return $this->info['Location'] ?? '';
    }

    /**
     * Get the contact info.
     */
    public function getContactInfo(): string
    {
        return $this->info['ContactInfo'] ?? '';
    }
}
