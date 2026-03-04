<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default PDF Settings
    |--------------------------------------------------------------------------
    |
    | These are the default settings used when creating a new PDFDocument.
    | You can override them per-document when needed.
    |
    */

    'defaults' => [
        'orientation' => 'P',    // P = Portrait, L = Landscape
        'unit' => 'mm',          // mm, cm, in, pt
        'format' => 'A4',        // A3, A4, A5, Letter, Legal, etc.
        'unicode' => true,
        'encoding' => 'UTF-8',
    ],

    /*
    |--------------------------------------------------------------------------
    | Document Info
    |--------------------------------------------------------------------------
    |
    | Default document metadata applied to all generated PDFs.
    |
    */

    'document_info' => [
        'creator' => 'LaravelPDF',
        'author' => env('APP_NAME', 'Laravel'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Margins (in default units)
    |--------------------------------------------------------------------------
    */

    'margins' => [
        'left' => 15,
        'top' => 27,
        'right' => 15,
        'bottom' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Header & Footer
    |--------------------------------------------------------------------------
    */

    'header' => [
        'enabled' => true,
        'margin' => 5,
        'font' => ['helvetica', 'B', 10],
    ],

    'footer' => [
        'enabled' => true,
        'margin' => 10,
        'font' => ['helvetica', 'I', 8],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Font
    |--------------------------------------------------------------------------
    */

    'font' => [
        'family' => 'dejavusans',
        'style' => '',
        'size' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Scale
    |--------------------------------------------------------------------------
    |
    | Ratio used to adjust image sizes. Default TCPDF value is PDF_IMAGE_SCALE_RATIO.
    |
    */

    'image_scale' => 1.25,

    /*
    |--------------------------------------------------------------------------
    | Digital Signatures
    |--------------------------------------------------------------------------
    |
    | Configuration for digital signature capabilities.
    | You can define named certificate profiles for reuse.
    |
    */

    'signatures' => [

        /*
        | Maximum hex length for signature content.
        | Increase if your certificates have long chains.
        */
        'max_length' => 32768,

        /*
        | Named certificate profiles.
        | Reference these by name when signing documents.
        |
        | Example:
        | 'certificates' => [
        |     'company' => [
        |         'type' => 'pfx',  // pfx, pem, or files
        |         'path' => storage_path('certs/company.pfx'),
        |         'password' => env('PDF_CERT_COMPANY_PASSWORD', ''),
        |     ],
        |     'director' => [
        |         'type' => 'pfx',
        |         'path' => storage_path('certs/director.pfx'),
        |         'password' => env('PDF_CERT_DIRECTOR_PASSWORD', ''),
        |     ],
        | ],
        */
        'certificates' => [],

    ],

    /*
    |--------------------------------------------------------------------------
    | Timestamp Authority (TSA)
    |--------------------------------------------------------------------------
    |
    | RFC 3161 Timestamp Authority configuration for signature timestamps.
    |
    */

    'tsa' => [
        'enabled' => false,
        'host' => env('PDF_TSA_HOST', ''),
        'username' => env('PDF_TSA_USERNAME', ''),
        'password' => env('PDF_TSA_PASSWORD', ''),
        'cert_path' => env('PDF_TSA_CERT_PATH', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Default disk and path for storing generated PDFs.
    |
    */

    'storage' => [
        'disk' => env('PDF_STORAGE_DISK', 'local'),
        'path' => env('PDF_STORAGE_PATH', 'pdfs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Temporary Files
    |--------------------------------------------------------------------------
    |
    | Directory for temporary files used during PDF generation and signing.
    |
    */

    'temp_dir' => env('PDF_TEMP_DIR', sys_get_temp_dir()),

];
