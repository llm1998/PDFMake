<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for text and cell content operations.
 */
trait ManagesContent
{
    /**
     * Print a cell (rectangular area with text).
     */
    public function cell(
        float $width = 0,
        float $height = 0,
        string $text = '',
        string|int $border = 0,
        int $newLine = 0,
        string $align = '',
        bool $fill = false,
        string $link = '',
        int $stretch = 0,
        bool $ignoreMinHeight = false,
        string $calign = 'T',
        string $valign = 'M',
    ): static {
        $this->tcpdf->Cell(
            $width, $height, $text, $border, $newLine,
            $align, $fill, $link, $stretch, $ignoreMinHeight,
            $calign, $valign,
        );
        return $this;
    }

    /**
     * Print a multi-line cell.
     */
    public function multiCell(
        float $width,
        float $height,
        string $text,
        string|int $border = 0,
        string $align = 'J',
        bool $fill = false,
        int $newLine = 1,
        float $x = 0,
        float $y = 0,
        bool $resetH = true,
        int $stretch = 0,
        bool $isHTML = false,
        bool $autopadding = true,
        float $maxH = 0,
        string $valign = 'T',
        bool $fitcell = false,
    ): static {
        $this->tcpdf->MultiCell(
            $width, $height, $text, $border, $align,
            $fill, $newLine, $x, $y, $resetH, $stretch,
            $isHTML, $autopadding, $maxH, $valign, $fitcell,
        );
        return $this;
    }

    /**
     * Print text with automatic wrapping.
     */
    public function write(
        float $height,
        string $text,
        string $link = '',
        bool $fill = false,
        string $align = '',
        bool $ln = false,
        int $stretch = 0,
        bool $firstline = false,
        bool $firstblock = false,
        float $maxH = 0,
        float $wadj = 0,
        array $margin = [],
    ): static {
        $this->tcpdf->Write(
            $height, $text, $link, $fill, $align,
            $ln, $stretch, $firstline, $firstblock,
            $maxH, $wadj, $margin,
        );
        return $this;
    }

    /**
     * Write text at specified position.
     */
    public function text(float $x, float $y, string $text, bool $fstroke = false, bool $fclip = false, bool $ffill = true, string|int $border = 0, int $ln = 0, string $align = '', bool $fill = false, string $link = '', int $stretch = 0, bool $ignoreMinHeight = false, string $calign = 'T', string $valign = 'M', bool $rtloff = false): static
    {
        $this->tcpdf->Text($x, $y, $text, $fstroke, $fclip, $ffill, $border, $ln, $align, $fill, $link, $stretch, $ignoreMinHeight, $calign, $valign, $rtloff);
        return $this;
    }

    /**
     * Draw a line.
     */
    public function line(float $x1, float $y1, float $x2, float $y2, array $style = []): static
    {
        $this->tcpdf->Line($x1, $y1, $x2, $y2, $style);
        return $this;
    }

    /**
     * Draw a rectangle.
     */
    public function rect(float $x, float $y, float $w, float $h, string $style = '', array $borderStyle = [], array $fillColor = []): static
    {
        $this->tcpdf->Rect($x, $y, $w, $h, $style, $borderStyle, $fillColor);
        return $this;
    }

    /**
     * Draw a rounded rectangle.
     */
    public function roundedRect(float $x, float $y, float $w, float $h, float $r, string $roundCorner = '1111', string $style = '', array $borderStyle = [], array $fillColor = []): static
    {
        $this->tcpdf->RoundedRect($x, $y, $w, $h, $r, $roundCorner, $style, $borderStyle, $fillColor);
        return $this;
    }

    /**
     * Draw a circle.
     */
    public function circle(float $x0, float $y0, float $r, float $angstr = 0, float $angend = 360, string $style = '', array $lineStyle = [], array $fillColor = [], int $nc = 2): static
    {
        $this->tcpdf->Circle($x0, $y0, $r, $angstr, $angend, $style, $lineStyle, $fillColor, $nc);
        return $this;
    }

    /**
     * Draw an ellipse.
     */
    public function ellipse(float $x0, float $y0, float $rx, float $ry = 0, float $angle = 0, float $angstr = 0, float $angend = 360, string $style = '', array $lineStyle = [], array $fillColor = [], int $nc = 2): static
    {
        $this->tcpdf->Ellipse($x0, $y0, $rx, $ry, $angle, $angstr, $angend, $style, $lineStyle, $fillColor, $nc);
        return $this;
    }

    /**
     * Draw a polygon.
     */
    public function polygon(array $points, string $style = '', array $lineStyle = [], array $fillColor = [], bool $closed = true): static
    {
        $this->tcpdf->Polygon($points, $style, $lineStyle, $fillColor, $closed);
        return $this;
    }

    /**
     * Set line style.
     */
    public function setLineStyle(array $style): static
    {
        $this->tcpdf->SetLineStyle($style);
        return $this;
    }

    /**
     * Set line width.
     */
    public function setLineWidth(float $width): static
    {
        $this->tcpdf->SetLineWidth($width);
        return $this;
    }

    /**
     * Set the transparency/alpha.
     */
    public function setAlpha(float $alpha, string $blendMode = 'Normal'): static
    {
        $this->tcpdf->setAlpha($alpha, $blendMode);
        return $this;
    }
}
