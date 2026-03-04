<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Unit;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\OutputDestination;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;
use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Enums\Unit;
use PHPUnit\Framework\TestCase;

class EnumTest extends TestCase
{
    public function test_page_orientation_values(): void
    {
        $this->assertSame('P', PageOrientation::Portrait->value);
        $this->assertSame('L', PageOrientation::Landscape->value);
    }

    public function test_page_format_values(): void
    {
        $this->assertSame('A4', PageFormat::A4->value);
        $this->assertSame('LETTER', PageFormat::Letter->value);
    }

    public function test_page_format_dimensions(): void
    {
        $dims = PageFormat::A4->dimensions();
        $this->assertSame(210.0, $dims[0]);
        $this->assertSame(297.0, $dims[1]);
    }

    public function test_unit_values(): void
    {
        $this->assertSame('mm', Unit::Millimeter->value);
        $this->assertSame('pt', Unit::Point->value);
    }

    public function test_certificate_permission_values(): void
    {
        $this->assertSame(1, CertificatePermission::NoChanges->value);
        $this->assertSame(2, CertificatePermission::FormFillingAndSigning->value);
        $this->assertSame(3, CertificatePermission::FormFillingSigningAndAnnotations->value);
    }

    public function test_signature_type_values(): void
    {
        $this->assertSame('certification', SignatureType::Certification->value);
        $this->assertSame('approval', SignatureType::Approval->value);
    }

    public function test_output_destination_values(): void
    {
        $this->assertSame('I', OutputDestination::Inline->value);
        $this->assertSame('D', OutputDestination::Download->value);
        $this->assertSame('F', OutputDestination::File->value);
        $this->assertSame('S', OutputDestination::String->value);
    }
}
