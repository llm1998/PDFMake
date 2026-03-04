<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Output destination for PDF generation.
 */
enum OutputDestination: string
{
    /** Send to browser inline */
    case Inline = 'I';

    /** Force download */
    case Download = 'D';

    /** Save to file */
    case File = 'F';

    /** Return as string */
    case String = 'S';

    /** Save to file and send inline */
    case FileAndInline = 'FI';

    /** Save to file and force download */
    case FileAndDownload = 'FD';

    /** Return as base64 encoded */
    case Base64 = 'E';
}
