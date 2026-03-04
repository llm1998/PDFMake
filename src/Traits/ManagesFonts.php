<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for font management.
 */
trait ManagesFonts
{
    /**
     * Set the current font.
     *
     * @param string $family Font family (helvetica, times, courier, dejavusans, etc.)
     * @param string $style  Font style: B=bold, I=italic, BI=bold+italic, U=underline
     * @param float  $size   Font size in points
     */
    public function setFont(string $family, string $style = '', float $size = 0): static
    {
        $this->tcpdf->SetFont($family, $style, $size);
        return $this;
    }

    /**
     * Set font size.
     */
    public function setFontSize(float $size): static
    {
        $this->tcpdf->SetFontSize($size);
        return $this;
    }

    /**
     * Set text color (RGB).
     */
    public function setTextColor(int $red, int $green = -1, int $blue = -1): static
    {
        $this->tcpdf->SetTextColor($red, $green, $blue);
        return $this;
    }

    /**
     * Set text color from hex.
     */
    public function setTextColorHex(string $hex): static
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $this->tcpdf->SetTextColor($r, $g, $b);
        return $this;
    }

    /**
     * Set draw color (for lines, borders).
     */
    public function setDrawColor(int $red, int $green = -1, int $blue = -1): static
    {
        $this->tcpdf->SetDrawColor($red, $green, $blue);
        return $this;
    }

    /**
     * Set draw color from hex.
     */
    public function setDrawColorHex(string $hex): static
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $this->tcpdf->SetDrawColor($r, $g, $b);
        return $this;
    }

    /**
     * Set fill color (for filled rectangles, cells).
     */
    public function setFillColor(int $red, int $green = -1, int $blue = -1): static
    {
        $this->tcpdf->SetFillColor($red, $green, $blue);
        return $this;
    }

    /**
     * Set fill color from hex.
     */
    public function setFillColorHex(string $hex): static
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $this->tcpdf->SetFillColor($r, $g, $b);
        return $this;
    }

    /**
     * Add a TrueType font.
     *
     * @param string $fontFile Path to the .ttf file
     * @param string $fontName Custom name for the font
     * @return string The font key name to use with setFont()
     */
    public function addFont(string $fontFile, string $fontName = ''): string
    {
        return $this->tcpdf->addTTFfont($fontFile, 'TrueTypeUnicode', '', 96, $fontName) ?: '';
    }

    /**
     * Set font stretching.
     */
    public function setFontStretching(float $stretching = 100): static
    {
        $this->tcpdf->setFontStretching($stretching);
        return $this;
    }

    /**
     * Set font spacing.
     */
    public function setFontSpacing(float $spacing = 0): static
    {
        $this->tcpdf->setFontSpacing($spacing);
        return $this;
    }

    /**
     * Convert hex color to RGB array.
     *
     * @return array{int, int, int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }
}
