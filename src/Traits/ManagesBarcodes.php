<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for barcode generation.
 */
trait ManagesBarcodes
{
    /**
     * Write a 1D barcode.
     *
     * Supported types: C39, C39+, C39E, C39E+, C93, S25, S25+, I25, I25+,
     * C128, C128A, C128B, C128C, EAN2, EAN5, EAN8, EAN13, UPCA, UPCE,
     * MSI, MSI+, POSTNET, PLANET, RMS4CC, KIX, IMB, CODABAR, CODE11,
     * PHARMA, PHARMA2T
     */
    public function write1DBarcode(
        string $code,
        string $type,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        float $xres = 0.4,
        array $style = [],
        string $align = '',
    ): static {
        $this->tcpdf->write1DBarcode(
            $code, $type, $x, $y, $w, $h, $xres, $style, $align,
        );
        return $this;
    }

    /**
     * Write a 2D barcode (QR Code, DataMatrix, PDF417).
     *
     * Supported types: QRCODE, PDF417, DATAMATRIX, RAW, RAW2
     */
    public function write2DBarcode(
        string $code,
        string $type,
        float $x = 0,
        float $y = 0,
        float $w = 0,
        float $h = 0,
        array $style = [],
        string $align = '',
        bool $distort = false,
    ): static {
        $this->tcpdf->write2DBarcode(
            $code, $type, $x, $y, $w, $h, $style, $align, $distort,
        );
        return $this;
    }

    /**
     * Write a QR Code.
     */
    public function qrCode(
        string $data,
        float $x = 0,
        float $y = 0,
        float $size = 30,
        string $errorCorrection = 'L',
        array $style = [],
    ): static {
        $defaultStyle = array_merge([
            'border' => false,
            'vpadding' => 'auto',
            'hpadding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
            'module_width' => 1,
            'module_height' => 1,
        ], $style);

        $this->tcpdf->write2DBarcode(
            $data, 'QRCODE,' . $errorCorrection,
            $x, $y, $size, $size, $defaultStyle,
        );
        return $this;
    }

    /**
     * Write a DataMatrix barcode.
     */
    public function dataMatrix(
        string $data,
        float $x = 0,
        float $y = 0,
        float $size = 30,
        array $style = [],
    ): static {
        $defaultStyle = array_merge([
            'border' => false,
            'padding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
        ], $style);

        $this->tcpdf->write2DBarcode(
            $data, 'DATAMATRIX',
            $x, $y, $size, $size, $defaultStyle,
        );
        return $this;
    }

    /**
     * Write a PDF417 barcode.
     */
    public function pdf417(
        string $data,
        float $x = 0,
        float $y = 0,
        float $w = 60,
        float $h = 30,
        array $style = [],
    ): static {
        $defaultStyle = array_merge([
            'border' => false,
            'padding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
        ], $style);

        $this->tcpdf->write2DBarcode(
            $data, 'PDF417',
            $x, $y, $w, $h, $defaultStyle,
        );
        return $this;
    }

    /**
     * Write a Code 128 barcode.
     */
    public function code128(
        string $data,
        float $x = 0,
        float $y = 0,
        float $w = 60,
        float $h = 15,
        array $style = [],
    ): static {
        $defaultStyle = array_merge([
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => true,
            'cellfitalign' => '',
            'border' => false,
            'hpadding' => 'auto',
            'vpadding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
            'text' => true,
            'font' => 'helvetica',
            'fontsize' => 8,
            'stretchtext' => 4,
        ], $style);

        $this->tcpdf->write1DBarcode(
            $data, 'C128', $x, $y, $w, $h, 0.4, $defaultStyle,
        );
        return $this;
    }

    /**
     * Write an EAN-13 barcode.
     */
    public function ean13(
        string $data,
        float $x = 0,
        float $y = 0,
        float $w = 60,
        float $h = 15,
        array $style = [],
    ): static {
        $this->tcpdf->write1DBarcode($data, 'EAN13', $x, $y, $w, $h, 0.4, $style);
        return $this;
    }
}
