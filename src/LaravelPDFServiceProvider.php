<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF;

use Illuminate\Support\ServiceProvider;
use LMoreli\LaravelPDF\Enums\PageFormat;
use LMoreli\LaravelPDF\Enums\PageOrientation;
use LMoreli\LaravelPDF\Enums\Unit;

/**
 * Laravel Service Provider for LaravelPDF.
 *
 * Registers the PDF service, publishes config, and sets up the Facade.
 */
class LaravelPDFServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        // Merge default config
        $this->mergeConfigFrom(
            __DIR__ . '/../config/laravelpdf.php',
            'laravelpdf',
        );

        // Register the PDFDocument factory
        $this->app->bind('laravelpdf', function ($app) {
            $config = $app['config']->get('laravelpdf', []);
            $defaults = $config['defaults'] ?? [];

            $orientation = PageOrientation::tryFrom($defaults['orientation'] ?? 'P') ?? PageOrientation::Portrait;
            $unit = Unit::tryFrom($defaults['unit'] ?? 'mm') ?? Unit::Millimeter;
            $format = PageFormat::tryFrom($defaults['format'] ?? 'A4') ?? PageFormat::A4;

            $pdf = new PDFDocument(
                orientation: $orientation,
                unit: $unit,
                format: $format,
                unicode: $defaults['unicode'] ?? true,
                encoding: $defaults['encoding'] ?? 'UTF-8',
            );

            // Apply document info defaults
            $docInfo = $config['document_info'] ?? [];
            if (!empty($docInfo)) {
                $pdf->setDocumentInfo(
                    author: $docInfo['author'] ?? null,
                    creator: $docInfo['creator'] ?? null,
                );
            }

            // Apply margins
            $margins = $config['margins'] ?? [];
            if (!empty($margins)) {
                $pdf->setMargins(
                    left: $margins['left'] ?? 15,
                    top: $margins['top'] ?? 27,
                    right: $margins['right'] ?? 15,
                );
                $pdf->setAutoPageBreak(true, $margins['bottom'] ?? 25);
            }

            // Apply header settings
            $header = $config['header'] ?? [];
            $pdf->showHeader($header['enabled'] ?? true);
            if (isset($header['margin'])) {
                $pdf->setHeaderMargin($header['margin']);
            }
            if (isset($header['font'])) {
                $pdf->setHeaderFont(...$header['font']);
            }

            // Apply footer settings
            $footer = $config['footer'] ?? [];
            $pdf->showFooter($footer['enabled'] ?? true);
            if (isset($footer['margin'])) {
                $pdf->setFooterMargin($footer['margin']);
            }
            if (isset($footer['font'])) {
                $pdf->setFooterFont(...$footer['font']);
            }

            // Apply default font
            $font = $config['font'] ?? [];
            if (!empty($font)) {
                $pdf->setFont(
                    $font['family'] ?? 'dejavusans',
                    $font['style'] ?? '',
                    (float) ($font['size'] ?? 10),
                );
            }

            // Apply image scale
            if (isset($config['image_scale'])) {
                $pdf->setImageScale((float) $config['image_scale']);
            }

            return $pdf;
        });

        // Register the CertificateManager
        $this->app->singleton('laravelpdf.certificates', function ($app) {
            return new Support\CertificateManager(
                $app['config']->get('laravelpdf.signatures.certificates', []),
            );
        });
    }

    /**
     * Bootstrap the service provider.
     */
    public function boot(): void
    {
        // Publish config
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/laravelpdf.php' => config_path('laravelpdf.php'),
            ], 'laravelpdf-config');
        }
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return ['laravelpdf', 'laravelpdf.certificates'];
    }
}
