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
 * The built-in `sass:list` module.
 *
 * Port of dart-sass' `lib/src/functions/list.dart`: the module-exclusive
 * members are defined here, while the members shared with the global
 * namespace come from the url-tagged entries of
 * {@see FunctionRegistry::BUILTIN_FUNCTIONS}.
 *
 * @internal
 */
final class ListModule
{
    /**
     * The URL of this module.
     */
    public const URL = 'sass:list';

    /**
     * Functions that are only available inside the module, never in the global
     * namespace.
     *
     * @var array<string, array{overloads: array<string, callable(list<Value>): Value>}>
     */
    private const MODULE_ONLY_FUNCTIONS = [
        'slash' => ['overloads' => ['$elements...' => [ListFunctions::class, 'slash']]],
    ];

    private static ?BuiltInModule $module = null;

    /**
     * The `sass:list` module.
     *
     * Built once and reused for every load, like dart-sass' top-level
     * `final module = BuiltInModule("list", ...)`.
     */
    public static function module(): BuiltInModule
    {
        return self::$module ??= self::build();
    }

    private static function build(): BuiltInModule
    {
        $uri = Uri::new(self::URL);

        // Members shared with the global namespace, exposed under their
        // canonical module name.
        $functions = FunctionRegistry::moduleFunctions(self::URL);

        foreach (self::MODULE_ONLY_FUNCTIONS as $name => $definition) {
            $functions[$name] = BuiltInCallable::overloadedFunction($name, $definition['overloads'], $uri);
        }

        return new BuiltInModule('list', $functions);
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
