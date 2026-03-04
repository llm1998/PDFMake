<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Unit;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Exceptions\SignatureException;
use LMoreli\LaravelPDF\Signature\DigitalSignature;
use LMoreli\LaravelPDF\Signature\MultiSignatureManager;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Support\Certificate;
use PHPUnit\Framework\TestCase;

class MultiSignatureManagerTest extends TestCase
{
    public function test_add_certification_signature(): void
    {
        $manager = new MultiSignatureManager();
        $sig = $this->createCertificationSignature();

        $manager->addCertificationSignature($sig);

        $this->assertSame(1, $manager->count());
        $this->assertTrue($manager->hasCertificationSignature());
    }

    public function test_add_approval_signature(): void
    {
        $manager = new MultiSignatureManager();
        $cert = $this->createCertificationSignature();
        $approval = $this->createApprovalSignature();

        $manager->addCertificationSignature($cert);
        $manager->addApprovalSignature($approval);

        $this->assertSame(2, $manager->count());
    }

    public function test_certification_must_be_first(): void
    {
        $manager = new MultiSignatureManager();
        $approval = $this->createApprovalSignature();

        // First add an approval, then try certification
        $manager->addApprovalSignature($approval);

        $this->expectException(SignatureException::class);
        $this->expectExceptionMessage('must be the first');

        $manager->addCertificationSignature($this->createCertificationSignature());
    }

    public function test_wrong_type_throws(): void
    {
        $manager = new MultiSignatureManager();

        $this->expectException(SignatureException::class);
        $manager->addCertificationSignature($this->createApprovalSignature());
    }

    public function test_reset(): void
    {
        $manager = new MultiSignatureManager();
        $manager->addCertificationSignature($this->createCertificationSignature());
        $manager->addApprovalSignature($this->createApprovalSignature());

        $this->assertSame(2, $manager->count());

        $manager->reset();

        $this->assertSame(0, $manager->count());
        $this->assertFalse($manager->hasCertificationSignature());
    }

    public function test_get_signatures(): void
    {
        $manager = new MultiSignatureManager();
        $cert = $this->createCertificationSignature();
        $approval = $this->createApprovalSignature();

        $manager->addCertificationSignature($cert);
        $manager->addApprovalSignature($approval);

        $sigs = $manager->getSignatures();

        $this->assertCount(2, $sigs);
        $this->assertSame($cert, $sigs[0]);
        $this->assertSame($approval, $sigs[1]);
    }

    public function test_apply_all_throws_with_no_signatures(): void
    {
        $manager = new MultiSignatureManager();

        $this->expectException(SignatureException::class);
        $this->expectExceptionMessage('No signatures registered');

        $manager->applyAll('%PDF-1.4 dummy content');
    }

    private function createCertificationSignature(): DigitalSignature
    {
        return new DigitalSignature(
            certificate: new Certificate('dummy-cert'),
            appearance: SignatureAppearance::invisible(),
            type: SignatureType::Certification,
            permission: CertificatePermission::FormFillingAndSigning,
        );
    }

    private function createApprovalSignature(): DigitalSignature
    {
        return new DigitalSignature(
            certificate: new Certificate('dummy-cert'),
            appearance: SignatureAppearance::invisible(),
            type: SignatureType::Approval,
        );
    }
}
