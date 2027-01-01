<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Function\FunctionRegistry;
use ScssPhp\ScssPhp\Function\ListModule;

class ListModuleTest extends TestCase
{
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:list', (string) ListModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(ListModule::module(), ListModule::module());
    }

    public function testExposesSharedFunctions(): void
    {
        $module = ListModule::module();

        foreach (['length', 'nth', 'set-nth', 'join', 'append', 'zip', 'index', 'is-bracketed', 'separator'] as $name) {
            $this->assertTrue($module->functionExists($name), "list.$name should exist");
        }
    }

    /**
     * `slash` is module-exclusive: reachable through the module, never global.
     */
    public function testSlashIsModuleOnly(): void
    {
        $this->assertTrue(ListModule::module()->functionExists('slash'));
        $this->assertFalse(FunctionRegistry::has('slash'), 'slash should not be a global function');
    }

    public function testSlashJoinsElementsWithSlashes(): void
    {
        $css = (new Compiler())->compileString('@use "sass:list"; a { b: list.slash(c, d); }')->getCss();

        $this->assertStringContainsString('b: c / d;', $css);
    }

    public function testSlashWithTwoElementsRequiresAtLeastTwo(): void
    {
        $this->expectExceptionMessage('At least two elements are required.');

        (new Compiler())->compileString('@use "sass:list"; a { b: list.slash(c); }');
    }

    /**
     * Only `sass:math` and `sass:list` are loadable built-in modules so far.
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
        yield 'string' => ['sass:string'];
        yield 'bogus' => ['sass:bogus'];
        yield 'userland' => ['library'];
    }
}
