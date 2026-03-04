<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for image operations.
 */
trait ManagesImages
{
    /**
     * Add an image to the PDF.
     *
     * @param string $file Image file path or URL
     * @param float  $x    X position (empty = current)
     * @param float  $y    Y position (empty = current)
     * @param float  $w    Width (0 = auto)
     * @param float  $h    Height (0 = auto)
     */
    public function image(
        string $file,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        string $type = '',
        string $link = '',
        string $align = '',
        bool $resize = false,
        int $dpi = 300,
        string $palign = '',
        bool $isMask = false,
        mixed $imgMask = false,
        string|int $border = 0,
        bool $fitBox = false,
        bool $hidden = false,
        bool $fitonpage = false,
        bool $alt = false,
        array $altimgs = [],
    ): static {
        $this->tcpdf->Image(
            $file, $x, $y, $w, $h, $type, $link, $align,
            $resize, $dpi, $palign, $isMask, $imgMask, $border,
            $fitBox, $hidden, $fitonpage, $alt, $altimgs,
        );
        return $this;
    }

    /**
     * Add an SVG image.
     */
    public function imageSVG(
        string $file,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        string $link = '',
        string $align = '',
        string $palign = '',
        string|int $border = 0,
        bool $fitonpage = false,
    ): static {
        $this->tcpdf->ImageSVG(
            $file, $x, $y, $w, $h, $link, $align, $palign, $border, $fitonpage,
        );
        return $this;
    }

    /**
     * Add an image from a base64 encoded string.
     */
    public function imageBase64(
        string $base64Data,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        string $type = 'PNG',
        string $link = '',
        string $align = '',
        bool $resize = false,
        int $dpi = 300,
        string $palign = '',
    ): static {
        // Use TCPDF's @ prefix for base64 data
        $imgData = '@' . base64_decode($base64Data);
        $this->tcpdf->Image(
            $imgData, $x, $y, $w, $h, $type, $link, $align,
            $resize, $dpi, $palign,
        );
        return $this;
    }

    /**
     * Add an image from raw binary data.
     */
    public function imageFromString(
        string $imageData,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        string $type = 'PNG',
        string $link = '',
        string $align = '',
    ): static {
        $imgData = '@' . $imageData;
        $this->tcpdf->Image(
            $imgData, $x, $y, $w, $h, $type, $link, $align,
        );
        return $this;
    }

    /**
     * Set the image scale factor.
     */
    public function setImageScale(float $scale): static
    {
        $this->tcpdf->setImageScale($scale);
        return $this;
    }
}
