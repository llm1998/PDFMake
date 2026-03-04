<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Support;

use TCPDF;

/**
 * Extended TCPDF class with callback-based header/footer support.
 *
 * This class bridges TCPDF's header/footer system with
 * the modern callback-based approach used by LaravelPDF.
 *
 * @internal
 */
class ExtendedTCPDF extends TCPDF
{
    /** @var callable|null */
    protected $headerFunction = null;

    /** @var callable|null */
    protected $footerFunction = null;

    /**
     * Set a callback for custom header rendering.
     */
    public function setHeaderFunction(callable $callback): void
    {
        $this->headerFunction = $callback;
    }

    /**
     * Set a callback for custom footer rendering.
     */
    public function setFooterFunction(callable $callback): void
    {
        $this->footerFunction = $callback;
    }

    /**
     * Override TCPDF header method.
     */
    public function Header(): void
    {
        if ($this->headerFunction !== null) {
            ($this->headerFunction)();
        } else {
            parent::Header();
        }
    }

    /**
     * Override TCPDF footer method.
     */
    public function Footer(): void
    {
        if ($this->footerFunction !== null) {
            ($this->footerFunction)();
        } else {
            parent::Footer();
        }
    }

    /**
     * Get margins array.
     *
     * @return array{left: float, right: float, top: float, bottom: float}
     */
    public function getMargins(): array
    {
        return [
            'left' => $this->lMargin,
            'right' => $this->rMargin,
            'top' => $this->tMargin,
            'bottom' => $this->bMargin,
        ];
    }
}
