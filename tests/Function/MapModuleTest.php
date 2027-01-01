<?php

namespace ScssPhp\ScssPhp\Tests\Function;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Function\FunctionRegistry;
use ScssPhp\ScssPhp\Function\MapModule;

class MapModuleTest extends TestCase
{
    public function testModuleUrl(): void
    {
        $this->assertSame('sass:map', (string) MapModule::module()->getUrl());
    }

    public function testModuleIsSharedAcrossLoads(): void
    {
        $this->assertSame(MapModule::module(), MapModule::module());
    }

    public function testExposesSharedFunctions(): void
    {
        $module = MapModule::module();

        foreach (['get', 'merge', 'remove', 'keys', 'values', 'has-key'] as $name) {
            $this->assertTrue($module->functionExists($name), "map.$name should exist");
        }
    }

    /**
     * `set`, `deep-merge` and `deep-remove` are module-exclusive: reachable
     * through the module, never global (dart-sass exposes no map-* global
     * aliases for them either).
     *
     * @dataProvider provideModuleOnlyMapFunctions
     */
    public function testModuleOnlyFunctions(string $name): void
    {
        $this->assertTrue(MapModule::module()->functionExists($name));
        $this->assertFalse(FunctionRegistry::has($name), "$name should not be a global function");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideModuleOnlyMapFunctions(): iterable
    {
        yield 'set' => ['set'];
        yield 'deep-merge' => ['deep-merge'];
        yield 'deep-remove' => ['deep-remove'];
    }

    private function compile(string $expr): string
    {
        return trim(preg_replace('/\s+/', ' ', (new Compiler())->compileString('@use "sass:map"; a { b: ' . $expr . ' }')->getCss()));
    }

    public function testSet(): void
    {
        // Maps are not valid CSS values, expectations use inspect() like the
        // sass-spec cases do.
        $this->assertSame('a { b: (a: 1, b: 2); }', $this->compile('inspect(map.set((a: 1), b, 2))'));
        $this->assertSame('a { b: (a: 9); }', $this->compile('inspect(map.set((a: 1), a, 9))'));
        $this->assertSame('a { b: (a: (b: 5, c: 2)); }', $this->compile('inspect(map.set((a: (b: 1, c: 2)), a, b, 5))'));
        // Missing nested maps are created (addNesting defaults to true).
        $this->assertSame('a { b: (a: 1, x: (y: z)); }', $this->compile('inspect(map.set((a: 1), x, y, z))'));
    }

    public function testSetVariadicErrors(): void
    {
        $this->expectExceptionMessage('Expected $args to contain a key.');

        $this->compile('map.set((a: 1))');
    }

    public function testSetVariadicWithoutValue(): void
    {
        $this->expectExceptionMessage('Expected $args to contain a value.');

        $this->compile('map.set((a: 1), b)');
    }

    public function testDeepMerge(): void
    {
        $this->assertSame('a { b: (a: (b: 3, c: 2)); }', $this->compile('inspect(map.deep-merge((a: (b: 1, c: 2)), (a: (b: 3))))'));
    }

    public function testDeepRemove(): void
    {
        $this->assertSame('a { b: (a: (c: 2)); }', $this->compile('inspect(map.deep-remove((a: (b: 1, c: 2)), a, b))'));
        // Without addNesting, a missing or non-map intermediate leaves the map
        // unchanged (dart-sass' _modify short-circuit).
        $this->assertSame('a { b: (a: 1); }', $this->compile('inspect(map.deep-remove((a: 1), z))'));
        $this->assertSame('a { b: (a: 1); }', $this->compile('inspect(map.deep-remove((a: 1), a, b))'));
    }

    public function testSharedMembersResolveThroughModule(): void
    {
        $this->assertSame('a { b: 2; }', $this->compile('map.get((a: 1, b: 2), b)'));
        $this->assertSame('a { b: (a: 1, b: 2); }', $this->compile('inspect(map.merge((a: 1), (b: 2)))'));
        $this->assertSame('a { b: (b: 2); }', $this->compile('inspect(map.remove((a: 1, b: 2), a))'));
        $this->assertSame('a { b: true; }', $this->compile('map.has-key((a: (b: 1)), a, b)'));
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
        yield 'meta' => ['sass:meta'];
        yield 'selector' => ['sass:selector'];
        yield 'bogus' => ['sass:bogus'];
        yield 'userland' => ['library'];
    }
}
