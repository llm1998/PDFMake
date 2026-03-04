<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Signature;

use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Exceptions\SignatureException;

/**
 * Orchestrates the application of multiple digital signatures to a PDF.
 *
 * Usage Flow:
 * 1. Generate the base PDF (unsigned)
 * 2. Add signatures in order (first = certification, subsequent = approval)
 * 3. Each signature is applied via incremental PDF update
 *
 * This ensures all signatures remain valid because each one signs
 * the complete document up to that point.
 */
class MultiSignatureManager
{
    /** @var DigitalSignature[] */
    private array $signatures = [];

    /** @var int Maximum hex length for signature content */
    private int $maxSignatureLength = 32768;

    /**
     * Add a certification signature (primary/first signature).
     * Must be added before any approval signatures.
     */
    public function addCertificationSignature(DigitalSignature $signature): self
    {
        if (!empty($this->signatures)) {
            throw new SignatureException(
                'Certification signature must be the first signature added.'
            );
        }

        if ($signature->type !== SignatureType::Certification) {
            throw new SignatureException(
                'Expected a certification signature. Use DigitalSignature::certification() to create one.'
            );
        }

        $this->signatures[] = $signature;
        return $this;
    }

    /**
     * Add an approval signature (secondary/subsequent signature).
     */
    public function addApprovalSignature(DigitalSignature $signature): self
    {
        if ($signature->type !== SignatureType::Approval) {
            throw new SignatureException(
                'Expected an approval signature. Use DigitalSignature::approval() to create one.'
            );
        }

        $this->signatures[] = $signature;
        return $this;
    }

    /**
     * Add a signature (auto-detects type based on position).
     */
    public function addSignature(DigitalSignature $signature): self
    {
        if ($signature->type === SignatureType::Certification) {
            return $this->addCertificationSignature($signature);
        }

        return $this->addApprovalSignature($signature);
    }

    /**
     * Set the maximum signature hex length.
     */
    public function setMaxSignatureLength(int $length): self
    {
        $this->maxSignatureLength = $length;
        return $this;
    }

    /**
     * Get all registered signatures.
     *
     * @return DigitalSignature[]
     */
    public function getSignatures(): array
    {
        return $this->signatures;
    }

    /**
     * Get the count of registered signatures.
     */
    public function count(): int
    {
        return count($this->signatures);
    }

    /**
     * Check if a certification signature is registered.
     */
    public function hasCertificationSignature(): bool
    {
        return !empty($this->signatures)
            && $this->signatures[0]->type === SignatureType::Certification;
    }

    /**
     * Apply all signatures to the PDF content.
     *
     * @param string $pdfContent The unsigned PDF content
     * @return string The fully signed PDF content
     * @throws SignatureException
     */
    public function applyAll(string $pdfContent): string
    {
        if (empty($this->signatures)) {
            throw new SignatureException('No signatures registered.');
        }

        $signedPdf = $pdfContent;

        foreach ($this->signatures as $index => $signature) {
            try {
                $signer = new IncrementalPDFSigner($signedPdf, $signature->maxSignatureLength);
                $signedPdf = $signer->sign($signature);
            } catch (\Throwable $e) {
                throw new SignatureException(
                    sprintf(
                        'Failed to apply signature #%d (%s): %s',
                        $index + 1,
                        $signature->getSignerName(),
                        $e->getMessage(),
                    ),
                    previous: $e,
                );
            }
        }

        return $signedPdf;
    }

    /**
     * Reset all signatures.
     */
    public function reset(): self
    {
        $this->signatures = [];
        return $this;
    }
}
