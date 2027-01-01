<?php

/**
 * SCSSPHP
 *
 * @copyright 2012-2020 Leaf Corcoran
 *
 * @license http://opensource.org/licenses/MIT MIT
 *
 * @link http://scssphp.github.io/scssphp
 */

namespace ScssPhp\ScssPhp\Function;

use League\Uri\Uri;
use ScssPhp\ScssPhp\Module\BuiltInModule;
use ScssPhp\ScssPhp\SassCallable\BuiltInCallable;
use ScssPhp\ScssPhp\Value\Value;

/**
 * The built-in `sass:map` module.
 *
 * Port of dart-sass' `lib/src/functions/map.dart`: the module-exclusive
 * members are defined here, while the members shared with the global
 * namespace come from the url-tagged entries of
 * {@see FunctionRegistry::BUILTIN_FUNCTIONS}.
 *
 * @internal
 */
final class MapModule
{
    /**
     * The URL of this module.
     */
    public const URL = 'sass:map';

    /**
     * Functions that are only available inside the module, never in the global
     * namespace (dart-sass exposes no `map-*` global aliases for these).
     *
     * The `url` key mirrors dart-sass' map.dart: `_set` is built with a plain
     * `BuiltInCallable.overloadedFunction()` call (no URL, so its argument
     * errors show a declaration span without a module origin), while
     * `_deepMerge`/`_deepRemove` go through the file's `_function` helper
     * which passes `url: "sass:map"`.
     *
     * @var array<string, array{overloads: array<string, callable(list<Value>): Value>, url?: string}>
     */
    private const MODULE_ONLY_FUNCTIONS = [
        'set' => ['overloads' => [
            '$map, $key, $value' => [MapFunctions::class, 'setTwoArgs'],
            '$map, $args...' => [MapFunctions::class, 'setVariadic'],
        ]],
        'deep-merge' => ['overloads' => ['$map1, $map2' => [MapFunctions::class, 'deepMerge']], 'url' => self::URL],
        'deep-remove' => ['overloads' => ['$map, $key, $keys...' => [MapFunctions::class, 'deepRemove']], 'url' => self::URL],
    ];

    private static ?BuiltInModule $module = null;

    /**
     * The `sass:map` module.
     *
     * Built once and reused for every load, like dart-sass' top-level
     * `final module = BuiltInModule("map", ...)`.
     */
    public static function module(): BuiltInModule
    {
        return self::$module ??= self::build();
    }

    private static function build(): BuiltInModule
    {
        // Members shared with the global namespace, exposed under their
        // canonical module name.
        $functions = FunctionRegistry::moduleFunctions(self::URL);

        foreach (self::MODULE_ONLY_FUNCTIONS as $name => $definition) {
            $functions[$name] = BuiltInCallable::overloadedFunction(
                $name,
                $definition['overloads'],
                isset($definition['url']) ? Uri::new($definition['url']) : null
            );
        }

        return new BuiltInModule('map', $functions);
    }

    /**
     * This class is not meant to be instantiated.
     *
     * @codeCoverageIgnore
     */
    private function __construct()
    {
    }
}
