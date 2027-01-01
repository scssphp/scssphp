<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Deprecation;
use ScssPhp\ScssPhp\Function\ColorModule;
use ScssPhp\ScssPhp\Logger\LoggerInterface;

class ColorModuleTest extends TestCase
{
    /**
     * A logger collecting raw warnings instead of formatting them.
     *
     * @return array{LoggerInterface, \ArrayObject<int, array{string, ?Deprecation}>}
     */
    private function capturingLogger(): array
    {
        $warnings = new \ArrayObject();

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('warn')
            ->willReturnCallback(function (string $message, ?Deprecation $deprecation = null) use ($warnings): void {
                $warnings[] = [$message, $deprecation];
            });

        return [$logger, $warnings];
    }
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:color', (string) ColorModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(ColorModule::module(), ColorModule::module());
    }

    /**
     * The dart-sass 1.77.6 module list: working members, module-exclusive
     * members and the legacy names that exist in the module only as
     * always-throwing "removed function" stubs.
     *
     * @dataProvider provideModuleMembers
     */
    public function testModuleMembers(string $name): void
    {
        $this->assertTrue(ColorModule::module()->functionExists($name), "color.$name should be a module member");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideModuleMembers(): iterable
    {
        $members = [
            'red', 'green', 'blue', 'mix', 'invert', 'hue', 'saturation', 'lightness', 'complement',
            'grayscale', 'hwb', 'whiteness', 'blackness', 'alpha', 'opacity', 'adjust', 'scale', 'change', 'ie-hex-str',
            // removed-but-present (throw when called):
            'adjust-hue', 'lighten', 'darken', 'saturate', 'desaturate', 'opacify', 'fade-in', 'transparentize', 'fade-out',
        ];
        foreach ($members as $name) {
            yield $name => [$name];
        }
    }

    /**
     * rgb()/hsl()/color()/adjust-color() are not sass:color members in
     * dart-sass 1.77.6.
     *
     * @dataProvider provideNonMembers
     */
    public function testNonMembers(string $name): void
    {
        $this->assertFalse(ColorModule::module()->functionExists($name), "color.$name should NOT be a module member");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideNonMembers(): iterable
    {
        yield 'rgb' => ['rgb'];
        yield 'hsl' => ['hsl'];
        yield 'color' => ['color'];
        yield 'adjust-color' => ['adjust-color'];
    }

    private function compile(string $expr): string
    {
        return trim(preg_replace('/\s+/', ' ', (new Compiler())->compileString('@use "sass:color"; a { b: ' . $expr . ' }')->getCss()));
    }

    public function testWhitenessAndBlackness(): void
    {
        $this->assertSame('a { b: 40%; }', $this->compile('color.whiteness(#cc6666)'));
        $this->assertSame('a { b: 20%; }', $this->compile('color.blackness(#cc6666)'));
    }

    public function testHwb(): void
    {
        $this->assertSame('a { b: #1acc1a; }', $this->compile('color.hwb(120deg, 10%, 20%)'));
        $this->assertSame('a { b: lime; }', $this->compile('color.hwb(120, 0%, 0%)'));
        $this->assertSame('a { b: #1a1ae6; }', $this->compile('color.hwb(240 10% 10%)'));
    }

    public function testHwbRejectsNonPercentageUnits(): void
    {
        $this->expectExceptionMessage('$whiteness');

        $this->compile('color.hwb(120deg, 10, 20%)');
    }

    public function testAlphaAndOpacity(): void
    {
        $this->assertSame('a { b: 0.6666666667; }', $this->compile('color.alpha(#ff0000aa)'));
        $this->assertSame('a { b: 0.6666666667; }', $this->compile('color.opacity(#ff0000aa)'));
    }

    public function testRemovedLightenMessage(): void
    {
        $exception = null;

        try {
            $this->compile('color.lighten(#abcdef, 10%)');
        } catch (\Throwable $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertStringContainsString("The function lighten() isn't in the sass:color module.", $exception->getMessage());
        $this->assertStringContainsString('Recommendation: color.adjust(#abcdef, $lightness: 10%)', $exception->getMessage());
        $this->assertStringContainsString('https://sass-lang.com/documentation/functions/color#lighten', $exception->getMessage());
    }

    public function testRemovedDarkenUsesNegativeAmount(): void
    {
        $this->expectExceptionMessage('color.adjust(#abcdef, $lightness: -10%)');

        $this->compile('color.darken(#abcdef, 10%)');
    }

    public function testRemovedSaturate(): void
    {
        $this->expectExceptionMessage("The function saturate() isn't in the sass:color module.");

        $this->compile('color.saturate(#abcdef, 10%)');
    }

    public function testCssOverloadsWarnAndPassThrough(): void
    {
        [$logger, $warnings] = $this->capturingLogger();
        $compiler = new Compiler();
        $compiler->setLogger($logger);
        $css = $compiler->compileString('@use "sass:color"; a { x: color.grayscale(0.5); y: color.opacity(0.5); z: color.alpha(c=d); w: color.invert(1); }')->getCss();

        $this->assertStringContainsString('x: grayscale(0.5);', $css);
        $this->assertStringContainsString('y: opacity(0.5);', $css);
        $this->assertStringContainsString('z: alpha(c=d);', $css);
        $this->assertStringContainsString('w: invert(1);', $css);

        $messages = array_map(fn (array $w): string => $w[0], iterator_to_array($warnings));
        $this->assertStringContainsString('Passing a number (0.5) to color.grayscale() is deprecated.', $messages[0] ?? '');
        // The missing ")" is present in dart-sass itself (color.dart 1.77.6).
        $this->assertStringContainsString('Passing a number (0.5 to color.opacity() is deprecated.', $messages[1] ?? '');
        $this->assertStringContainsString('Using color.alpha() for a Microsoft filter is deprecated.', $messages[2] ?? '');
        $this->assertStringContainsString('Passing a number (1) to color.invert() is deprecated.', $messages[3] ?? '');

        foreach ($warnings as $w) {
            $this->assertSame(Deprecation::colorModuleCompat, $w[1]);
        }
    }

    public function testInvertWithNonFullWeightAndNumberThrows(): void
    {
        $this->expectExceptionMessage('Only one argument may be passed to the plain-CSS invert() function.');

        $this->compile('color.invert(1, 50%)');
    }

    public function testAlphaWithTooManyArgs(): void
    {
        $this->expectExceptionMessage('Only 1 argument allowed');

        $this->compile('color.alpha("a", "b")');
    }

    public function testAlphaMicrosoftFilterMultiArgPassesThrough(): void
    {
        [$logger, $warnings] = $this->capturingLogger();
        $compiler = new Compiler();
        $compiler->setLogger($logger);
        $css = $compiler->compileString('@use "sass:color"; a { b: color.alpha(c=d, e=f); }')->getCss();

        $this->assertStringContainsString('b: alpha(c=d, e=f);', $css);
        $this->assertCount(1, $warnings);
        $this->assertStringContainsString('Using color.alpha() for a Microsoft filter is deprecated.', $warnings[0][0]);
        $this->assertSame(Deprecation::colorModuleCompat, $warnings[0][1]);
    }

    public function testNamespaceCallOfNonMemberFails(): void
    {
        $this->expectExceptionMessage('Undefined function');

        $this->compile('color.rgb(1, 2, 3)');
    }
}
