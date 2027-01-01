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
use ScssPhp\ScssPhp\Exception\SassScriptException;
use ScssPhp\ScssPhp\Module\BuiltInModule;
use ScssPhp\ScssPhp\SassCallable\BuiltInCallable;
use ScssPhp\ScssPhp\Value\Value;

/**
 * The built-in `sass:color` module.
 *
 * Port of dart-sass' `lib/src/functions/color.dart` (module list, as of
 * 1.77.6 — the version pinned by our sass-spec snapshot). Unlike the other
 * modules, the `sass:color` module is NOT a plain subset of the global color
 * functions:
 *
 * - it has module-exclusive members (`hwb`, `whiteness`, `blackness`);
 * - its variants of `invert`, `grayscale`, `opacity` and `alpha` warn with
 *   the `color-module-compat` deprecation on the plain-CSS paths where the
 *   globals pass through silently
 *   ({@see ColorFunctions::moduleInvert()} and friends);
 * - and the legacy aliases `adjust-hue`, `lighten`, `darken`, `saturate`,
 *   `desaturate`, `opacify`, `fade-in`, `transparentize` and `fade-out` are
 *   members that always throw: dart-sass replaced them with
 *   `_removedColorFunction()` stubs pointing at `color.adjust()`.
 *
 * @internal
 */
final class ColorModule
{
    /**
     * The URL of this module.
     */
    public const URL = 'sass:color';

    /**
     * Functions that are only available inside the module, never in the global
     * namespace (as of dart-sass 1.77.6, which the pinned sass-spec targets).
     *
     * `span_url => false` mirrors dart-sass' use of a bare
     * `BuiltInCallable.overloadedFunction()` call without a URL (hwb), as
     * opposed to the file's `_function()` helper which passes
     * `url: "sass:color"` (whiteness, blackness); it decides whether argument
     * errors show the module URL in the declaration span.
     *
     * @var array<string, array{overloads: array<string, callable(list<Value>): Value>, span_url?: bool}>
     */
    private const MODULE_ONLY_FUNCTIONS = [
        'hwb' => ['overloads' => [
            '$hue, $whiteness, $blackness, $alpha: 1' => [ColorFunctions::class, 'hwb'],
            '$channels' => [ColorFunctions::class, 'hwbOneArgs'],
        ], 'span_url' => false],
        'whiteness' => ['overloads' => ['$color' => [ColorFunctions::class, 'whiteness']]],
        'blackness' => ['overloads' => ['$color' => [ColorFunctions::class, 'blackness']]],
    ];

    /**
     * Members for which the module uses its own callable instead of the
     * identically named global one (see the class docblock).
     *
     * @var array<string, array{overloads: array<string, callable(list<Value>): Value>}>
     */
    private const MODULE_OVERRIDES = [
        'invert' => ['overloads' => ['$color, $weight: 100%' => [ColorFunctions::class, 'moduleInvert']]],
        'grayscale' => ['overloads' => ['$color' => [ColorFunctions::class, 'moduleGrayscale']]],
        'opacity' => ['overloads' => ['$color' => [ColorFunctions::class, 'moduleOpacity']]],
        'alpha' => ['overloads' => [
            '$color' => [ColorFunctions::class, 'moduleAlpha'],
            '$args...' => [ColorFunctions::class, 'moduleAlphaVariadic'],
        ]],
    ];

    /**
     * Legacy global functions that dart-sass' module exposes as
     * always-throwing "removed function" stubs recommending color.adjust().
     *
     * @var array<string, array{argument: string, negative?: bool}>
     */
    private const MODULE_REMOVED_FUNCTIONS = [
        'adjust-hue' => ['argument' => 'hue'],
        'lighten' => ['argument' => 'lightness'],
        'darken' => ['argument' => 'lightness', 'negative' => true],
        'saturate' => ['argument' => 'saturation'],
        'desaturate' => ['argument' => 'saturation', 'negative' => true],
        'opacify' => ['argument' => 'alpha'],
        'fade-in' => ['argument' => 'alpha'],
        'transparentize' => ['argument' => 'alpha', 'negative' => true],
        'fade-out' => ['argument' => 'alpha', 'negative' => true],
    ];

    private static ?BuiltInModule $module = null;

    /**
     * The `sass:color` module.
     *
     * Built once and reused for every load, like dart-sass' top-level
     * `final module = BuiltInModule("color", ...)`.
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
            $functions[$name] = BuiltInCallable::overloadedFunction(
                $name,
                $definition['overloads'],
                ($definition['span_url'] ?? true) ? $uri : null
            );
        }

        foreach (self::MODULE_OVERRIDES as $name => $definition) {
            $functions[$name] = BuiltInCallable::overloadedFunction($name, $definition['overloads'], $uri);
        }

        foreach (self::MODULE_REMOVED_FUNCTIONS as $name => $recommendation) {
            // Mirrors dart-sass' _removedColorFunction(): a $color, $amount
            // callable that always throws, with the URL of the module for the
            // error's declaration span.
            $functions[$name] = BuiltInCallable::overloadedFunction(
                $name,
                ['$color, $amount' => self::removedFunctionStub($name, $recommendation['argument'], $recommendation['negative'] ?? false)],
                $uri
            );
        }

        return new BuiltInModule('color', $functions);
    }

    /**
     * Builds the throwing callback for a function removed from the module,
     * with the exact message dart-sass produces.
     *
     * @return callable(list<Value>): Value
     */
    private static function removedFunctionStub(string $name, string $argument, bool $negative): callable
    {
        return static function (array $arguments) use ($name, $argument, $negative): Value {
            throw new SassScriptException(sprintf(
                "The function %s() isn't in the sass:color module.\n\nRecommendation: color.adjust(%s, \$%s: %s%s)\n\nMore info: https://sass-lang.com/documentation/functions/color#%s",
                $name,
                (string) $arguments[0],
                $argument,
                $negative ? '-' : '',
                (string) $arguments[1],
                $name
            ));
        };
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
