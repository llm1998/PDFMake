<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Unit of measurement for PDF coordinates.
 */
enum Unit: string
{
    case Millimeter = 'mm';
    case Centimeter = 'cm';
    case Inch = 'in';
    case Point = 'pt';
}
