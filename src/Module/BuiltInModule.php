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

namespace ScssPhp\ScssPhp\Module;

use League\Uri\Contracts\UriInterface;
use League\Uri\Uri;
use ScssPhp\ScssPhp\Ast\AstNode;
use ScssPhp\ScssPhp\Exception\SassScriptException;
use ScssPhp\ScssPhp\SassCallable\SassCallable;
use ScssPhp\ScssPhp\Value\Value;

/**
 * A module provided by Sass itself, available under the special `sass:` URL
 * space.
 *
 * Port of dart-sass' `BuiltInModule` (lib/src/module/built_in.dart). The parts
 * of dart-sass' `Module` interface that only matter for userland modules (CSS
 * output, extend state, upstream modules, configuration) are deliberately
 * omitted: built-in modules emit no CSS, cannot be configured, and userland
 * modules are not implemented yet.
 *
 * Built-in modules are immutable: they expose a fixed set of functions and
 * variables.
 *
 * @internal
 */
final class BuiltInModule
{
    private readonly UriInterface $url;

    /**
     * The functions exposed by this module, keyed by their canonical name.
     *
     * @var array<string, SassCallable>
     */
    private readonly array $functions;

    /**
     * The variables exposed by this module, keyed by their name without the
     * leading `$`.
     *
     * @var array<string, Value>
     */
    private readonly array $variables;

    /**
     * The mixins exposed by this module. Built-in modules don't define any
     * mixins for now, but dart-sass' `BuiltInModule` accepts the map, so the
     * shape is kept for parity.
     *
     * @var array<string, SassCallable>
     */
    private readonly array $mixins;

    /**
     * @param string                      $name      The module name, without the `sass:` scheme (e.g. `math`).
     * @param array<string, SassCallable> $functions
     * @param array<string, Value>        $variables
     * @param array<string, SassCallable> $mixins
     */
    public function __construct(string $name, array $functions, array $variables = [], array $mixins = [])
    {
        // Same as dart-sass' `Uri(scheme: "sass", path: name)`.
        $this->url = Uri::new('sass:' . $name);
        $this->functions = $functions;
        $this->variables = $variables;
        $this->mixins = $mixins;
    }

    public function getUrl(): UriInterface
    {
        return $this->url;
    }

    public function getFunction(string $name): ?SassCallable
    {
        return $this->functions[$name] ?? null;
    }

    public function functionExists(string $name): bool
    {
        return isset($this->functions[$name]);
    }

    public function getVariable(string $name): ?Value
    {
        return $this->variables[$name] ?? null;
    }

    public function getMixin(string $name): ?SassCallable
    {
        return $this->mixins[$name] ?? null;
    }

    public function mixinExists(string $name): bool
    {
        return isset($this->mixins[$name]);
    }

    public function variableExists(string $name): bool
    {
        return isset($this->variables[$name]);
    }

    /**
     * @return list<string> The names (without leading `$`) of the variables
     * this module exposes.
     */
    public function getVariableNames(): array
    {
        return array_keys($this->variables);
    }

    /**
     * Assigning to a module member is always an error for built-in modules,
     * like dart-sass' `BuiltInModule.setVariable`.
     *
     * @throws SassScriptException always
     */
    public function setVariable(string $name, Value $value, AstNode $nodeWithSpan): void
    {
        if (!isset($this->variables[$name])) {
            throw new SassScriptException('Undefined variable.');
        }

        throw new SassScriptException('Cannot modify built-in variable.');
    }
}
