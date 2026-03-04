<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Type of digital signature.
 */
enum SignatureType: string
{
    /** Certification signature (first signature, sets DocMDP) */
    case Certification = 'certification';

    /** Approval signature (subsequent signatures via incremental update) */
    case Approval = 'approval';
}
