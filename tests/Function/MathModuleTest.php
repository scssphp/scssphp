<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Function\FunctionRegistry;
use ScssPhp\ScssPhp\Function\MathModule;

class MathModuleTest extends TestCase
{
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:math', (string) MathModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(MathModule::module(), MathModule::module());
    }

    public function testExposesFunctionsByCanonicalName(): void
    {
        $module = MathModule::module();

        // Functions exposed under their canonical name within the module.
        $this->assertTrue($module->functionExists('compatible'));
        $this->assertTrue($module->functionExists('is-unitless'));
        $this->assertTrue($module->functionExists('unit'));
        // The legacy global names are not used inside the module.
        $this->assertFalse($module->functionExists('comparable'));
        $this->assertFalse($module->functionExists('unitless'));
    }

    /**
     * @dataProvider provideModuleOnlyMathFunctions
     */
    public function testModuleOnlyFunctions(string $name): void
    {
        $this->assertTrue(MathModule::module()->functionExists($name));
        // Module-exclusive functions are not available in the global namespace.
        $this->assertFalse(FunctionRegistry::has($name), "$name should not be a global function");
    }

    public static function provideModuleOnlyMathFunctions(): iterable
    {
        foreach (['div', 'clamp', 'hypot', 'log', 'pow', 'sqrt', 'cos', 'sin', 'tan', 'acos', 'asin', 'atan', 'atan2'] as $name) {
            yield $name => [$name];
        }
    }

    public function testExposesConstants(): void
    {
        $module = MathModule::module();

        foreach (['pi', 'e', 'epsilon', 'max-safe-integer', 'min-safe-integer', 'max-number', 'min-number'] as $name) {
            $this->assertNotNull($module->getVariable($name), "math.\$$name should exist");
        }
    }

    /**
     * Only `sass:math` is registered as a loadable built-in module so far; the
     * other `sass:*` modules expose their members globally but can't be loaded
     * with `@use` yet, and userland modules are not supported at all.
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
        yield 'list' => ['sass:list'];
        yield 'map' => ['sass:map'];
        yield 'meta' => ['sass:meta'];
        yield 'selector' => ['sass:selector'];
        yield 'string' => ['sass:string'];
        yield 'bogus' => ['sass:bogus'];
        yield 'userland' => ['library'];
    }
}
