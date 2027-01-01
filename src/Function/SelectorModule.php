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

use ScssPhp\ScssPhp\Module\BuiltInModule;

/**
 * The built-in `sass:selector` module.
 *
 * Port of dart-sass' `lib/src/functions/selector.dart`. Unlike the other
 * modules, every selector member already exists globally under a
 * `selector-*` alias (the `selector-*` entries of
 * {@see FunctionRegistry::BUILTIN_FUNCTIONS} carry the canonical module
 * names), so there are no module-exclusive functions to declare here.
 *
 * @internal
 */
final class SelectorModule
{
    /**
     * The URL of this module.
     */
    public const URL = 'sass:selector';

    private static ?BuiltInModule $module = null;

    /**
     * The `sass:selector` module.
     *
     * Built once and reused for every load, like dart-sass' top-level
     * `final module = BuiltInModule("selector", ...)`.
     */
    public static function module(): BuiltInModule
    {
        return self::$module ??= new BuiltInModule('selector', FunctionRegistry::moduleFunctions(self::URL));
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
