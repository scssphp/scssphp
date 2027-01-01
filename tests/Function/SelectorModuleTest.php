<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Function\SelectorModule;

class SelectorModuleTest extends TestCase
{
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:selector', (string) SelectorModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(SelectorModule::module(), SelectorModule::module());
    }

    /**
     * sass:selector has no module-exclusive functions: the module exposes
     * exactly the canonical names of the selector-* global aliases.
     *
     * @dataProvider provideModuleFunctions
     */
    public function testExposesSharedFunctions(string $name): void
    {
        $this->assertTrue(SelectorModule::module()->functionExists($name), "selector.$name should exist");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideModuleFunctions(): iterable
    {
        foreach (['is-superselector', 'simple-selectors', 'parse', 'nest', 'append', 'extend', 'replace', 'unify'] as $name) {
            yield $name => [$name];
        }
    }

    private function compile(string $expr): string
    {
        return trim(preg_replace('/\s+/', ' ', (new Compiler())->compileString('@use "sass:selector"; a { b: ' . $expr . ' }')->getCss()));
    }

    public function testParse(): void
    {
        $this->assertSame('a { b: .foo .bar, .baz; }', $this->compile('selector.parse(".foo .bar, .baz")'));
    }

    public function testUnify(): void
    {
        $this->assertSame('a { b: (.a.b,); }', $this->compile('inspect(selector.unify(".a", ".b"))'));
        // dart-sass returns null (not an empty list) for un-unifiable selectors.
        $this->assertSame('a { b: null; }', $this->compile('inspect(selector.unify(a, b))'));
    }

    public function testIsSuperselector(): void
    {
        $this->assertSame('a { b: false; }', $this->compile('selector.is-superselector(".a.b", ".a")'));
        $this->assertSame('a { b: true; }', $this->compile('selector.is-superselector(".a", ".a.b")'));
    }

    public function testAppendNestReplace(): void
    {
        $this->assertSame('a { b: (.a-b,); }', $this->compile('inspect(selector.append(".a", "-b"))'));
        $this->assertSame('a { b: (.a > .b,); }', $this->compile('inspect(selector.nest(".a", "& > .b"))'));
        $this->assertSame('a { b: (.c .b,); }', $this->compile('inspect(selector.replace(".a .b", ".a", ".c"))'));
    }

    public function testSimpleSelectorsAndExtend(): void
    {
        $this->assertSame('a { b: .a, .b; }', $this->compile('selector.simple-selectors(".a.b")'));
        $this->assertSame('a { b: .a .b, .c .b; }', $this->compile('selector.extend(".a .b", ".a", ".c")'));
    }
}
