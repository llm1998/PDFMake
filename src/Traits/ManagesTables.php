<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for table creation helpers.
 */
trait ManagesTables
{
    /**
     * Create a simple table from data.
     *
     * @param array  $headers Column headers
     * @param array  $rows    Array of row data (each row is an array of cell values)
     * @param array  $widths  Column widths (empty = equal distribution)
     * @param array  $options Additional options (headerStyle, cellStyle, border, etc.)
     */
    public function table(
        array $headers,
        array $rows,
        array $widths = [],
        array $options = [],
    ): static {
        $defaultOptions = [
            'headerFont' => ['helvetica', 'B', 10],
            'cellFont' => ['helvetica', '', 9],
            'headerBg' => [220, 220, 220],
            'headerColor' => [0, 0, 0],
            'cellBg' => [255, 255, 255],
            'cellColor' => [0, 0, 0],
            'altRowBg' => [245, 245, 245],
            'border' => 1,
            'cellHeight' => 7,
            'headerHeight' => 8,
            'align' => 'L',
            'headerAlign' => 'C',
            'lineWidth' => 0.1,
            'lineColor' => [128, 128, 128],
        ];

        $options = array_merge($defaultOptions, $options);

        // Calculate column widths
        $colCount = count($headers);
        if (empty($widths)) {
            $pageWidth = $this->getPageWidth()
                - $this->tcpdf->getMargins()['left']
                - $this->tcpdf->getMargins()['right'];
            $widths = array_fill(0, $colCount, $pageWidth / $colCount);
        }

        // Set line style
        $this->tcpdf->SetLineWidth($options['lineWidth']);
        $this->tcpdf->SetDrawColor(...$options['lineColor']);

        // Draw headers
        $this->tcpdf->SetFont(...$options['headerFont']);
        $this->tcpdf->SetFillColor(...$options['headerBg']);
        $this->tcpdf->SetTextColor(...$options['headerColor']);

        foreach ($headers as $i => $header) {
            $w = $widths[$i] ?? $widths[0];
            $this->tcpdf->Cell(
                $w,
                $options['headerHeight'],
                $header,
                $options['border'],
                0,
                $options['headerAlign'],
                true,
            );
        }
        $this->tcpdf->Ln();

        // Draw rows
        $this->tcpdf->SetFont(...$options['cellFont']);
        $this->tcpdf->SetTextColor(...$options['cellColor']);

        foreach ($rows as $rowIndex => $row) {
            // Alternating row colors
            $bgColor = $rowIndex % 2 === 0 ? $options['cellBg'] : $options['altRowBg'];
            $this->tcpdf->SetFillColor(...$bgColor);

            foreach ($row as $i => $cell) {
                $w = $widths[$i] ?? $widths[0];
                $this->tcpdf->Cell(
                    $w,
                    $options['cellHeight'],
                    (string) $cell,
                    $options['border'],
                    0,
                    $options['align'],
                    true,
                );
            }
            $this->tcpdf->Ln();
        }

        return $this;
    }

    /**
     * Create a table from HTML markup.
     */
    public function htmlTable(string $html): static
    {
        $this->tcpdf->writeHTML($html, true, false, false, false, '');
        return $this;
    }
}
