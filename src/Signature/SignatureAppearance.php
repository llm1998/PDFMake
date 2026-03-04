<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Signature;

/**
 * Represents the visual appearance/position of a signature field on the PDF.
 */
readonly class SignatureAppearance
{
    /**
     * @param float  $x      X position in user units
     * @param float  $y      Y position in user units
     * @param float  $width  Width in user units
     * @param float  $height Height in user units
     * @param int    $page   Page number (1-based, -1 for last page)
     * @param string $name   Field name
     */
    public function __construct(
        public float $x = 0,
        public float $y = 0,
        public float $width = 0,
        public float $height = 0,
        public int $page = -1,
        public string $name = '',
    ) {}

    /**
     * Create an invisible signature (no visual representation).
     */
    public static function invisible(int $page = 1, string $name = ''): self
    {
        return new self(x: 0, y: 0, width: 0, height: 0, page: $page, name: $name);
    }

    /**
     * Create a visible signature at the specified position.
     */
    public static function at(
        float $x,
        float $y,
        float $width,
        float $height,
        int $page = -1,
        string $name = '',
    ): self {
        return new self(
            x: $x,
            y: $y,
            width: $width,
            height: $height,
            page: $page,
            name: $name,
        );
    }

    /**
     * Check if this is a visible signature.
     */
    public function isVisible(): bool
    {
        return $this->width > 0 && $this->height > 0;
    }
}
