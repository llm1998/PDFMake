<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for HTML content writing.
 */
trait ManagesHTML
{
    /**
     * Write HTML content to the PDF.
     *
     * Supports a subset of HTML including:
     * - Basic formatting: <b>, <i>, <u>, <s>, <sub>, <sup>
     * - Headings: <h1> - <h6>
     * - Paragraphs: <p>, <br>
     * - Lists: <ul>, <ol>, <li>
     * - Tables: <table>, <tr>, <td>, <th>
     * - Images: <img>
     * - Links: <a>
     * - Styles via inline CSS
     */
    public function writeHTML(
        string $html,
        bool $ln = true,
        bool $fill = false,
        bool $resetH = false,
        bool $cell = false,
        string $align = '',
    ): static {
        $this->tcpdf->writeHTML($html, $ln, $fill, $resetH, $cell, $align);
        return $this;
    }

    /**
     * Write HTML content inside a cell.
     */
    public function writeHTMLCell(
        float $width,
        float $height,
        float $x = 0,
        float $y = 0,
        string $html = '',
        string|int $border = 0,
        int $ln = 0,
        bool $fill = false,
        bool $resetH = true,
        string $align = '',
        bool $autopadding = true,
    ): static {
        $this->tcpdf->writeHTMLCell(
            $width, $height, $x, $y, $html,
            $border, $ln, $fill, $resetH, $align, $autopadding,
        );
        return $this;
    }

    /**
     * Write HTML from a Blade view.
     */
    public function writeView(string $view, array $data = [], string $align = ''): static
    {
        if (!function_exists('view')) {
            throw new \RuntimeException('Laravel view() helper not available.');
        }

        $html = view($view, $data)->render();
        return $this->writeHTML($html, align: $align);
    }

    /**
     * Write HTML from a file.
     */
    public function writeHTMLFile(string $filePath, string $align = ''): static
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("HTML file not found: {$filePath}");
        }

        $html = file_get_contents($filePath);

        if ($html === false) {
            throw new \RuntimeException("Cannot read HTML file: {$filePath}");
        }

        return $this->writeHTML($html, align: $align);
    }

    /**
     * Set default CSS for writeHTML.
     */
    public function setDefaultCSS(string $css): static
    {
        // TCPDF doesn't have a direct method for this, but we can use setHtmlVSpace
        // and custom tag handling via CSS parsing
        if (method_exists($this->tcpdf, 'setHtmlVSpace')) {
            // Parse CSS and apply basic styles
            $this->parseAndApplyCSS($css);
        }
        return $this;
    }

    /**
     * Parse basic CSS and apply to HTML rendering settings.
     */
    private function parseAndApplyCSS(string $css): void
    {
        // Parse margins/spacing for common elements
        $elements = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'ul', 'ol', 'li', 'table', 'tr', 'td', 'th'];

        foreach ($elements as $element) {
            $pattern = "/{$element}\s*\{([^}]+)\}/i";
            if (preg_match($pattern, $css, $matches)) {
                $styles = $matches[1];

                $spacing = ['n' => 0, 'h' => 0];

                if (preg_match('/margin-top\s*:\s*(\d+(?:\.\d+)?)\s*(px|mm|pt)?/i', $styles, $m)) {
                    $spacing['n'] = (int) $m[1];
                }

                if (preg_match('/line-height\s*:\s*(\d+(?:\.\d+)?)/i', $styles, $m)) {
                    $spacing['h'] = (float) $m[1];
                }

                $this->tcpdf->setHtmlVSpace([
                    $element => [
                        0 => $spacing,
                        1 => $spacing,
                    ],
                ]);
            }
        }
    }
}
