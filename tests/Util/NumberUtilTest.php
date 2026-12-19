<?php

namespace ScssPhp\ScssPhp\Tests\Util;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Util\NumberUtil;

class NumberUtilTest extends TestCase
{
    /**
     * @dataProvider provideFuzzyAsInt
     */
    public function testFuzzyAsInt(?int $expected, float $number): void
    {
        // Out-of-range float to int conversions emit a warning since PHP 8.5, and error handlers
        // commonly turn warnings into exceptions.
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $this->assertSame($expected, NumberUtil::fuzzyAsInt($number));
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @return iterable<array{int|null, float}>
     */
    public static function provideFuzzyAsInt(): iterable
    {
        yield [0, 0.0];
        yield [42, 42.0];
        yield [-42, -42.0];
        yield [null, 42.5];
        yield [\PHP_INT_MIN, (float) \PHP_INT_MIN];
        // 2^63 is the smallest float above the int range (PHP_INT_MAX is not representable as a float)
        yield [null, (float) \PHP_INT_MAX];
        yield [null, 1.0E+19];
        yield [null, -1.0E+19];
        yield [null, \INF];
        yield [null, \NAN];
    }

    public function testCompileNumberAtIntMax(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $css = (new Compiler())->compileString('a { b: 9223372036854775807; }')->getCss();
        } finally {
            restore_error_handler();
        }

        // the digits after the 15th significant one depend on the "precision" ini setting
        $this->assertMatchesRegularExpression('/^a \{\n  b: 92233720368\d{8};\n\}$/', $css);
    }
}
