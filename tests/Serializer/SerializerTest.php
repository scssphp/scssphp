<?php

/**
 * SCSSPHP
 *
 * @copyright 2018-2020 Anthon Pang
 *
 * @license http://opensource.org/licenses/MIT MIT
 *
 * @link http://scssphp.github.io/scssphp
 */

namespace ScssPhp\ScssPhp\Tests\Serializer;

use ScssPhp\ScssPhp\Serializer\Serializer;
use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Value\SassNumber;
use ScssPhp\ScssPhp\Value\SassString;

class SerializerTest extends TestCase
{
    /**
     * @dataProvider provideNumbers
     */
    public function testSerializeNumber(string $expected, float $input)
    {
        $this->assertSame($expected, Serializer::serializeValue(SassNumber::create($input)));
    }

    /**
     * @return iterable<array{string, float}>
     */
    public static function provideNumbers(): iterable
    {
        // Small numbers that PHP stringifies with exponent notation and a "1.0E-x"
        // style mantissa must not keep a spurious trailing zero once expanded.
        yield ['0.000001', 1.0E-6];
        yield ['0.0000001', 1.0E-7];
        yield ['0.00000001', 1.0E-8];
        yield ['0.0000002', 2.0E-7];
        yield ['0.0000005', 5.0E-7];
        yield ['-0.000001', -1.0E-6];

        // Mantissas with significant fractional digits must be preserved.
        yield ['0.00000015', 1.5E-7];
        yield ['0.0000000001', 1.0E-10];

        // Large numbers using positive exponents are unaffected.
        yield ['100000000000000000000', 1.0E+20];
        yield ['1200000000000000000000', 1.2E+21];
    }

    /**
     * @dataProvider provideQuotedStrings
     */
    public function testSerializeQuotedString($expected, $input)
    {
        $this->assertSame($expected, Serializer::serializeValue(new SassString($input)));
    }

    public static function provideQuotedStrings(): iterable
    {
        yield [
            '"foo"',
            'foo',
        ];
        yield [
            '"fo\'o"',
            'fo\'o',
        ];
        yield [
            '\'fo"o\'',
            'fo"o',
        ];
        yield [
            '"f\\"o\'o"',
            'f"o\'o',
        ];
        yield [
            '"fo\\\\o"',
            'fo\\o',
        ];
        yield [
            "\"fo\to\"",
            "fo\to",
        ];
        yield [
            '"fo\ao"',
            "fo\no",
        ];
        yield [
            '"fo\a 1o"',
            "fo\n1o",
        ];
        yield [
            '"fo\a Ao"',
            "fo\nAo",
        ];
        yield [
            '"fo\a  o"',
            "fo\n o",
        ];
        yield [
            "\"fo\\a \to\"",
            "fo\n\to",
        ];
        yield [
            '"fo\a co"',
            "fo\nco",
        ];
        yield [
            '"foo\a"',
            "foo\n",
        ];
        yield [
            '"à👭b👬c"',
            'à👭b👬c',
        ];
        yield [
            '"\e600 f"',
            "\u{E600}f",
        ];
    }

    /**
     * @dataProvider provideUnquotedStrings
     */
    public function testSerializeUnquotedString($expected, $input)
    {
        $this->assertSame($expected, Serializer::serializeValue(new SassString($input, false)));
    }

    public static function provideUnquotedStrings(): iterable
    {
        yield [
            'foo',
            'foo',
        ];
        yield [
            'fo\'o',
            'fo\'o',
        ];
        yield [
            'fo"o',
            'fo"o',
        ];
        yield [
            'f"o\'o',
            'f"o\'o',
        ];
        yield [
            'fo\\o',
            'fo\\o',
        ];
        yield [
            "fo\to",
            "fo\to",
        ];
        yield [
            'fo o',
            "fo\no",
        ];
        yield [
            'fo 1o',
            "fo\n1o",
        ];
        yield [
            'fo A o',
            "fo\nA o",
        ];
        yield [
            'fo o',
            "fo\n   o",
        ];
        yield [
            "fo \to",
            "fo\n\to",
        ];
        yield [
            'à👭b👬c',
            'à👭b👬c',
        ];
        yield [
            '\e600 f',
            "\u{E600}f",
        ];
    }
}
