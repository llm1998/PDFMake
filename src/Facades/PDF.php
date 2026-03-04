<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Facades;

use Illuminate\Support\Facades\Facade;
use LMoreli\LaravelPDF\PDFDocument;

/**
 * PDF Facade for Laravel.
 *
 * @method static PDFDocument create(\LMoreli\LaravelPDF\Enums\PageOrientation $orientation = \LMoreli\LaravelPDF\Enums\PageOrientation::Portrait, \LMoreli\LaravelPDF\Enums\Unit $unit = \LMoreli\LaravelPDF\Enums\Unit::Millimeter, \LMoreli\LaravelPDF\Enums\PageFormat|string|array $format = \LMoreli\LaravelPDF\Enums\PageFormat::A4, bool $unicode = true, string $encoding = 'UTF-8')
 * @method static PDFDocument fromHTML(string $html, \LMoreli\LaravelPDF\Enums\PageFormat $format = \LMoreli\LaravelPDF\Enums\PageFormat::A4, \LMoreli\LaravelPDF\Enums\PageOrientation $orientation = \LMoreli\LaravelPDF\Enums\PageOrientation::Portrait)
 * @method static PDFDocument fromView(string $view, array $data = [], \LMoreli\LaravelPDF\Enums\PageFormat $format = \LMoreli\LaravelPDF\Enums\PageFormat::A4, \LMoreli\LaravelPDF\Enums\PageOrientation $orientation = \LMoreli\LaravelPDF\Enums\PageOrientation::Portrait)
 * @method static static addPage(\LMoreli\LaravelPDF\Enums\PageOrientation $orientation = \LMoreli\LaravelPDF\Enums\PageOrientation::Portrait, \LMoreli\LaravelPDF\Enums\PageFormat|string|array $format = \LMoreli\LaravelPDF\Enums\PageFormat::A4)
 * @method static static setFont(string $family, string $style = '', float $size = 0)
 * @method static static setTitle(string $title)
 * @method static static setAuthor(string $author)
 * @method static static writeHTML(string $html, bool $ln = true, bool $fill = false, bool $resetH = false, bool $cell = false, string $align = '')
 * @method static static cell(float $width = 0, float $height = 0, string $text = '', string|int $border = 0, int $newLine = 0, string $align = '', bool $fill = false)
 * @method static static multiCell(float $width, float $height, string $text, string|int $border = 0, string $align = 'J', bool $fill = false, int $newLine = 1)
 * @method static static image(string $file, float $x = 0, float $y = 0, float $w = 0, float $h = 0)
 * @method static static addCertificationSignature(\LMoreli\LaravelPDF\Support\Certificate $certificate, \LMoreli\LaravelPDF\Signature\SignatureAppearance $appearance, \LMoreli\LaravelPDF\Enums\CertificatePermission $permission = \LMoreli\LaravelPDF\Enums\CertificatePermission::FormFillingAndSigning, array $info = [])
 * @method static static addApprovalSignature(\LMoreli\LaravelPDF\Support\Certificate $certificate, \LMoreli\LaravelPDF\Signature\SignatureAppearance $appearance, array $info = [])
 * @method static static addDualSignatures(\LMoreli\LaravelPDF\Support\Certificate $firstCertificate, \LMoreli\LaravelPDF\Support\Certificate $secondCertificate, ?\LMoreli\LaravelPDF\Signature\SignatureAppearance $firstAppearance = null, ?\LMoreli\LaravelPDF\Signature\SignatureAppearance $secondAppearance = null)
 * @method static string output(string $filename = 'document.pdf', \LMoreli\LaravelPDF\Enums\OutputDestination $destination = \LMoreli\LaravelPDF\Enums\OutputDestination::Inline)
 * @method static static save(string $filePath)
 * @method static string toString()
 * @method static string toBase64()
 * @method static string download(string $filename = 'document.pdf')
 * @method static mixed response(string $filename = 'document.pdf', bool $inline = true)
 *
 * @see \LMoreli\LaravelPDF\PDFDocument
 */
class PDF extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'laravelpdf';
    }
}
