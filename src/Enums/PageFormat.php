<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Common page formats for PDF documents.
 */
enum PageFormat: string
{
    case A3 = 'A3';
    case A4 = 'A4';
    case A5 = 'A5';
    case A6 = 'A6';
    case Letter = 'LETTER';
    case Legal = 'LEGAL';
    case Executive = 'EXECUTIVE';
    case Folio = 'FOLIO';
    case B5 = 'B5';
    case Tabloid = 'TABLOID';

    /**
     * Get dimensions in millimeters [width, height].
     */
    public function dimensions(): array
    {
        return match ($this) {
            self::A3 => [297.0, 420.0],
            self::A4 => [210.0, 297.0],
            self::A5 => [148.0, 210.0],
            self::A6 => [105.0, 148.0],
            self::Letter => [215.9, 279.4],
            self::Legal => [215.9, 355.6],
            self::Executive => [184.15, 266.7],
            self::Folio => [215.9, 330.2],
            self::B5 => [176.0, 250.0],
            self::Tabloid => [279.4, 431.8],
        };
    }
}
