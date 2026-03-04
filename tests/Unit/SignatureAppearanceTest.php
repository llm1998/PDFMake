<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Tests\Unit;

use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use PHPUnit\Framework\TestCase;

class SignatureAppearanceTest extends TestCase
{
    public function test_create_invisible_signature(): void
    {
        $appearance = SignatureAppearance::invisible(page: 1, name: 'Test');

        $this->assertSame(0.0, $appearance->x);
        $this->assertSame(0.0, $appearance->y);
        $this->assertSame(0.0, $appearance->width);
        $this->assertSame(0.0, $appearance->height);
        $this->assertSame(1, $appearance->page);
        $this->assertSame('Test', $appearance->name);
        $this->assertFalse($appearance->isVisible());
    }

    public function test_create_visible_signature(): void
    {
        $appearance = SignatureAppearance::at(
            x: 10, y: 20, width: 80, height: 30,
            page: 2, name: 'Visible Sig',
        );

        $this->assertSame(10.0, $appearance->x);
        $this->assertSame(20.0, $appearance->y);
        $this->assertSame(80.0, $appearance->width);
        $this->assertSame(30.0, $appearance->height);
        $this->assertSame(2, $appearance->page);
        $this->assertTrue($appearance->isVisible());
    }

    public function test_default_page_is_last(): void
    {
        $appearance = new SignatureAppearance();
        $this->assertSame(-1, $appearance->page);
    }
}
