<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Page orientation for PDF documents.
 */
enum PageOrientation: string
{
    case Portrait = 'P';
    case Landscape = 'L';
}
