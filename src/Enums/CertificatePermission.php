<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Enums;

/**
 * Certificate permission level (DocMDP).
 *
 * Controls what changes are allowed after the document is signed.
 */
enum CertificatePermission: int
{
    /** No changes allowed at all */
    case NoChanges = 1;

    /** Form filling and signing allowed */
    case FormFillingAndSigning = 2;

    /** Form filling, signing, and annotation creation allowed */
    case FormFillingSigningAndAnnotations = 3;
}
