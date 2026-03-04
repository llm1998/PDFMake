<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for header and footer management.
 */
trait ManagesHeaders
{
    /** @var callable|null Custom header callback */
    protected $headerCallback = null;

    /** @var callable|null Custom footer callback */
    protected $footerCallback = null;

    /**
     * Set a custom header using a callback.
     *
     * The callback receives the PDFDocument instance as parameter.
     *
     * Example:
     * $pdf->setHeaderCallback(function (PDFDocument $pdf) {
     *     $pdf->setFont('helvetica', 'B', 10);
     *     $pdf->cell(0, 10, 'My Header', 'B', 1, 'C');
     * });
     */
    public function setHeaderCallback(callable $callback): static
    {
        $this->headerCallback = $callback;

        // Create a custom TCPDF subclass that calls our callback
        $this->tcpdf->setHeaderFunction(function () {
            if ($this->headerCallback) {
                ($this->headerCallback)($this);
            }
        });

        return $this;
    }

    /**
     * Set a custom footer using a callback.
     *
     * Example:
     * $pdf->setFooterCallback(function (PDFDocument $pdf) {
     *     $pdf->setFont('helvetica', 'I', 8);
     *     $pdf->cell(0, 10, 'Page ' . $pdf->getPage(), 'T', 0, 'C');
     * });
     */
    public function setFooterCallback(callable $callback): static
    {
        $this->footerCallback = $callback;

        $this->tcpdf->setFooterFunction(function () {
            if ($this->footerCallback) {
                ($this->footerCallback)($this);
            }
        });

        return $this;
    }

    /**
     * Set a simple text header.
     */
    public function setSimpleHeader(
        string $title,
        string $subtitle = '',
        string $logoPath = '',
        float $logoWidth = 0,
    ): static {
        if ($logoPath) {
            $this->tcpdf->setHeaderData($logoPath, $logoWidth, $title, $subtitle);
        } else {
            $this->tcpdf->setHeaderData('', 0, $title, $subtitle);
        }
        return $this;
    }

    /**
     * Set header font.
     */
    public function setHeaderFont(string $family = 'helvetica', string $style = 'B', float $size = 10): static
    {
        $this->tcpdf->setHeaderFont([$family, $style, $size]);
        return $this;
    }

    /**
     * Set footer font.
     */
    public function setFooterFont(string $family = 'helvetica', string $style = 'I', float $size = 8): static
    {
        $this->tcpdf->setFooterFont([$family, $style, $size]);
        return $this;
    }

    /**
     * Enable or disable the header.
     */
    public function showHeader(bool $show = true): static
    {
        $this->tcpdf->setPrintHeader($show);
        return $this;
    }

    /**
     * Enable or disable the footer.
     */
    public function showFooter(bool $show = true): static
    {
        $this->tcpdf->setPrintFooter($show);
        return $this;
    }

    /**
     * Set the page alias for total number of pages.
     */
    public function setPageAlias(string $alias = '{:ptp:}'): static
    {
        $this->tcpdf->AliasNbPages($alias);
        return $this;
    }
}
