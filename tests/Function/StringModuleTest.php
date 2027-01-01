<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Function\FunctionRegistry;
use ScssPhp\ScssPhp\Function\StringModule;

class StringModuleTest extends TestCase
{
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:string', (string) StringModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(StringModule::module(), StringModule::module());
    }

    public function testExposesSharedFunctions(): void
    {
        $module = StringModule::module();

        foreach (['unquote', 'quote', 'to-upper-case', 'to-lower-case', 'length', 'insert', 'index', 'slice', 'unique-id'] as $name) {
            $this->assertTrue($module->functionExists($name), "string.$name should exist");
        }
    }

    /**
     * `split` is module-exclusive: reachable through the module, never global.
     */
    public function testSplitIsModuleOnly(): void
    {
        $this->assertTrue(StringModule::module()->functionExists('split'));
        $this->assertFalse(FunctionRegistry::has('split'), 'split should not be a global function');
    }

    private function compileSplit(string $scss): string
    {
        return trim(preg_replace('/\s+/', ' ', (new Compiler())->compileString('@use "sass:string"; a { b: ' . $scss . ' }')->getCss()));
    }

    public function testSplitBasics(): void
    {
        $this->assertSame('a { b: ["a", "b", "c"]; }', $this->compileSplit('string.split("a-b-c", "-")'));
        // dart-sass counts splits, not parts: a limit of 2 yields 3 chunks,
        // the last one holding the remainder (sass-spec string/split/limit).
        $this->assertSame('a { b: ["a", "b", "c, d"]; }', $this->compileSplit('string.split("a, b, c, d", ", ", 2)'));
        $this->assertSame('a { b: ["a", "b", ""]; }', $this->compileSplit('string.split("a-b-", "-")'));
        $this->assertSame('a { b: ["abc"]; }', $this->compileSplit('string.split("abc", "-")'));
    }

    public function testSplitEmptyInputs(): void
    {
        $this->assertSame('a { b: []; }', $this->compileSplit('string.split("", "-")'));
        $this->assertSame('a { b: ["a", "b", "c"]; }', $this->compileSplit('string.split("abc", "")'));
    }

    public function testSplitKeepsQuotesAndSplitsCodepoints(): void
    {
        $this->assertSame('a { b: [x, y]; }', $this->compileSplit('string.split(unquote("x-y"), "-")'));
        // Strings are sequences of code points, not UTF-16 units (sass-spec
        // string/split/double_width_character). The spec expects the non-ASCII
        // output to be prefixed with `@charset "UTF-8";`.
        $this->assertStringContainsString('b: ["👭", "a"];', $this->compileSplit('string.split("👭a", "")'));
    }

    public function testSplitLimitMustBeAtLeastOne(): void
    {
        $this->expectExceptionMessage('$limit: Must be 1 or greater, was 0.');

        $this->compileSplit('string.split("x", "-", 0)');
    }

    public function testSplitLimitMustBeAnInteger(): void
    {
        $this->expectExceptionMessage('$limit: 1.5 is not an int.');

        $this->compileSplit('string.split("x", "-", 1.5)');
    }

    /**
     * Only the modules registered in BuiltInModules::core() are loadable.
     *
     * @dataProvider provideUnsupportedModuleUrls
     */
    public function testUnsupportedModuleCannotBeLoaded(string $url): void
    {
        $this->expectExceptionMessage('Can\'t find stylesheet to import.');

        (new Compiler())->compileString('@use "' . $url . '"; a { b: 1; }');
    }

    public static function provideUnsupportedModuleUrls(): iterable
    {
        yield 'color' => ['sass:color'];
        yield 'map' => ['sass:map'];
        yield 'meta' => ['sass:meta'];
        yield 'selector' => ['sass:selector'];
        yield 'bogus' => ['sass:bogus'];
        yield 'userland' => ['library'];
    }
}
