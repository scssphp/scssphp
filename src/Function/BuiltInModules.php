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
 * The registry of the built-in modules supported by scssphp.
 *
 * This mirrors dart-sass' `coreModules` list, which the evaluator consumes to
 * fill its `_builtInModules` map. A module is added here only once it is fully
 * supported: its module-exclusive members implemented and covered by the
 * sass-spec suite.
 *
 * @internal
 */
final class BuiltInModules
{
    /**
     * The built-in modules that can be loaded with `@use`.
     *
     * The other `sass:*` modules expose their members globally but can't be
     * loaded as modules yet (they're missing their module-exclusive members
     * and/or aren't covered by the spec suite), so `@use`-ing them must fail
     * rather than half-work.
     *
     * @return list<BuiltInModule>
     */
    public static function core(): array
    {
        return [
            MathModule::module(),
            ListModule::module(),
            StringModule::module(),
            MapModule::module(),
            SelectorModule::module(),
            ColorModule::module(),
        ];
    }

    /**
     * The URLs of the modules supported by {@see core()}.
     *
     * @return list<string>
     */
    public static function supportedUrls(): array
    {
        return array_map(static function (BuiltInModule $module): string {
            return (string) $module->getUrl();
        }, self::core());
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
