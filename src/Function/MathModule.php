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
use ScssPhp\ScssPhp\Value\SassNumber;
use ScssPhp\ScssPhp\Value\Value;

/**
 * The built-in `sass:math` module.
 *
 * Port of dart-sass' `lib/src/functions/math.dart`: like dart, a module keeps
 * its own definition in one place — the module-exclusive members and the
 * variables live here, while the members shared with the global namespace are
 * declared in {@see FunctionRegistry::BUILTIN_FUNCTIONS} (url-tagged) and
 * exposed inside the module under their canonical name.
 *
 * @internal
 */
final class MathModule
{
    /**
     * The URL of this module.
     */
    public const URL = 'sass:math';

    /**
     * Functions that are only available inside the module, never in the global
     * namespace.
     *
     * Several of them (`clamp`, `sin`, ...) share a name with a plain CSS
     * function that stays a calculation when used without a namespace, so they
     * must not be reachable through {@see FunctionRegistry::has()} or
     * {@see FunctionRegistry::get()}.
     *
     * @var array<string, array{overloads: array<string, callable(list<Value>): Value>}>
     */
    private const MODULE_ONLY_FUNCTIONS = [
        'div' => ['overloads' => ['$number1, $number2' => [MathFunctions::class, 'div']]],
        'clamp' => ['overloads' => ['$min, $number, $max' => [MathFunctions::class, 'clamp']]],
        'hypot' => ['overloads' => ['$numbers...' => [MathFunctions::class, 'hypot']]],
        'log' => ['overloads' => ['$number, $base: null' => [MathFunctions::class, 'log']]],
        'pow' => ['overloads' => ['$base, $exponent' => [MathFunctions::class, 'pow']]],
        'sqrt' => ['overloads' => ['$number' => [MathFunctions::class, 'sqrt']]],
        'cos' => ['overloads' => ['$number' => [MathFunctions::class, 'cos']]],
        'sin' => ['overloads' => ['$number' => [MathFunctions::class, 'sin']]],
        'tan' => ['overloads' => ['$number' => [MathFunctions::class, 'tan']]],
        'acos' => ['overloads' => ['$number' => [MathFunctions::class, 'acos']]],
        'asin' => ['overloads' => ['$number' => [MathFunctions::class, 'asin']]],
        'atan' => ['overloads' => ['$number' => [MathFunctions::class, 'atan']]],
        'atan2' => ['overloads' => ['$y, $x' => [MathFunctions::class, 'atan2']]],
    ];

    private static ?BuiltInModule $module = null;

    /**
     * The `sass:math` module.
     *
     * Built once and reused for every load, like dart-sass' top-level
     * `final module = BuiltInModule("math", ...)`.
     */
    public static function module(): BuiltInModule
    {
        return self::$module ??= self::build();
    }

    private static function build(): BuiltInModule
    {
        $uri = Uri::new(self::URL);

        // Members shared with the global namespace, exposed under their
        // canonical module name (e.g. `comparable` is `compatible` in the
        // module), like dart-sass where the module list references the same
        // callables as the global list.
        $functions = FunctionRegistry::moduleFunctions(self::URL);

        foreach (self::MODULE_ONLY_FUNCTIONS as $name => $definition) {
            $functions[$name] = BuiltInCallable::overloadedFunction($name, $definition['overloads'], $uri);
        }

        return new BuiltInModule('math', $functions, self::variables());
    }

    /**
     * The variables exposed by the module, keyed by their name without the
     * leading `$`.
     *
     * @return array<string, Value>
     */
    private static function variables(): array
    {
        return [
            'e' => SassNumber::create(M_E),
            'pi' => SassNumber::create(M_PI),
            'epsilon' => SassNumber::create(2.220446049250313e-16),
            'max-safe-integer' => SassNumber::create(9007199254740991),
            'min-safe-integer' => SassNumber::create(-9007199254740991),
            'max-number' => SassNumber::create(PHP_FLOAT_MAX),
            // dart-sass uses `double.minPositive`, the smallest positive
            // representable double, which is subnormal: 4.9406564584124654e-324.
            // PHP_FLOAT_MIN is only the smallest *normal* double and does not
            // match; the literal below is the smallest subnormal value.
            'min-number' => SassNumber::create(5.0e-324),
        ];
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
