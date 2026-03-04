<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;

/**
 * Trait for page management operations.
 */
trait ManagesPages
{
    /**
     * Add a new page to the document.
     */
    public function addPage(
        PageOrientation $orientation = PageOrientation::Portrait,
        PageFormat|string|array $format = PageFormat::A4,
    ): static {
        $formatValue = $format instanceof PageFormat ? $format->value : $format;
        $this->tcpdf->AddPage($orientation->value, $formatValue);
        return $this;
    }

    /**
     * Set page margins.
     */
    public function setMargins(
        float $left,
        float $top,
        float $right = -1,
        bool $keepMargins = false,
    ): static {
        $this->tcpdf->SetMargins($left, $top, $right, $keepMargins);
        return $this;
    }

    /**
     * Set cell margins (padding inside cells).
     */
    public function setCellMargins(
        float $left = 0,
        float $top = 0,
        float $right = 0,
        float $bottom = 0,
    ): static {
        $this->tcpdf->setCellMargins($left, $top, $right, $bottom);
        return $this;
    }

    /**
     * Set header margin.
     */
    public function setHeaderMargin(float $margin): static
    {
        $this->tcpdf->setHeaderMargin($margin);
        return $this;
    }

    /**
     * Set footer margin.
     */
    public function setFooterMargin(float $margin): static
    {
        $this->tcpdf->setFooterMargin($margin);
        return $this;
    }

    /**
     * Enable or disable auto page break.
     */
    public function setAutoPageBreak(bool $auto, float $margin = 0): static
    {
        $this->tcpdf->setAutoPageBreak($auto, $margin);
        return $this;
    }

    /**
     * Set the current page number.
     */
    public function setPage(int $pageNumber): static
    {
        $this->tcpdf->setPage($pageNumber);
        return $this;
    }

    /**
     * Get the current page number.
     */
    public function getPage(): int
    {
        return $this->tcpdf->getPage();
    }

    /**
     * Get total number of pages.
     */
    public function getNumPages(): int
    {
        return $this->tcpdf->getNumPages();
    }

    /**
     * Set X and Y coordinates.
     */
    public function setXY(float $x, float $y): static
    {
        $this->tcpdf->setXY($x, $y);
        return $this;
    }

    /**
     * Set X coordinate.
     */
    public function setX(float $x): static
    {
        $this->tcpdf->setX($x);
        return $this;
    }

    /**
     * Set Y coordinate.
     */
    public function setY(float $y): static
    {
        $this->tcpdf->setY($y);
        return $this;
    }

    /**
     * Get current X coordinate.
     */
    public function getX(): float
    {
        return $this->tcpdf->GetX();
    }

    /**
     * Get current Y coordinate.
     */
    public function getY(): float
    {
        return $this->tcpdf->GetY();
    }

    /**
     * Get page width.
     */
    public function getPageWidth(): float
    {
        return $this->tcpdf->getPageWidth();
    }

    /**
     * Get page height.
     */
    public function getPageHeight(): float
    {
        return $this->tcpdf->getPageHeight();
    }

    /**
     * Add a line break.
     */
    public function lineBreak(float $height = 0): static
    {
        $this->tcpdf->Ln($height);
        return $this;
    }

    /**
     * Insert a page break.
     */
    public function pageBreak(): static
    {
        $this->addPage();
        return $this;
    }
}
