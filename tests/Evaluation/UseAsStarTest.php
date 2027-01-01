<?php

namespace ScssPhp\ScssPhp\Tests\Evaluation;

use PHPUnit\Framework\TestCase;
use ScssPhp\ScssPhp\Compiler;

/**
 * `@use "..." as *` makes a built-in module's members available in the global
 * scope, like dart-sass' `_globalModules` in the Environment.
 */
class UseAsStarTest extends TestCase
{
    private function css(string $scss): string
    {
        return trim(preg_replace('/\s+/', ' ', (new Compiler())->compileString($scss)->getCss()));
    }

    public function testAsStarExposesCanonicalAndModuleOnlyMembers(): void
    {
        $this->assertSame(
            'a { b: true; c: 2; d: 3px; }',
            $this->css('@use "sass:math" as *; a { b: compatible(1px, 1in); c: div(6, 3); d: clamp(1px, 5px, 3px); }')
        );
    }

    public function testAsStarExposesModuleVariables(): void
    {
        $this->assertSame('a { b: 3.1415926536; }', $this->css('@use "sass:math" as *; a { b: $pi; }'));
    }

    /**
     * The sass-spec core_functions/modules/general/global case.
     */
    public function testSpecGlobalCase(): void
    {
        $this->assertSame('a { b: true; }', $this->css('@use "sass:math" as *; a {b: compatible(1px, 1in)}'));
    }

    public function testLocalFunctionOverridesGlobalModuleFunction(): void
    {
        $this->assertSame(
            'a { b: "shadow"; }',
            $this->css('@use "sass:math" as *; @function compatible($a, $b) { @return "shadow"; } a { b: compatible(1px, 1in); }')
        );
    }

    /**
     * Nested assignments shadow the module variable without touching it
     * (dart-sass setVariable only routes to global modules at the root scope).
     */
    public function testNestedVariableShadowsModuleVariable(): void
    {
        $this->assertSame(
            'a { b: 3; } c { d: 3.1415926536; }',
            $this->css('@use "sass:math" as *; a { $pi: 3; b: $pi; } c { d: $pi; }')
        );
    }

    /**
     * A root assignment to a variable provided by a global module is routed to
     * the (immutable) module, like dart-sass.
     */
    public function testRootAssignmentToModuleVariableThrows(): void
    {
        $this->expectExceptionMessage('Cannot modify built-in variable.');

        $this->css('@use "sass:math" as *; $pi: 3; a { b: 1; }');
    }

    /**
     * `index` exists in both sass:list and sass:string: referencing it after
     * two `as *` loads is an ambiguity error in dart-sass.
     */
    public function testAmbiguousMemberAcrossGlobalModules(): void
    {
        $this->expectExceptionMessage('This function is available from multiple global modules.');

        $this->css('@use "sass:list" as *; @use "sass:string" as *; a { b: index(a b c, 2); }');
    }

    public function testUnknownModuleWithAsStarStillFails(): void
    {
        $this->expectExceptionMessage('Can\'t find stylesheet to import.');

        $this->css('@use "library" as *; a { b: 1; }');
    }

    public function testAsStarDoesNotRegisterTheNamespace(): void
    {
        $this->expectExceptionMessage('There is no module with the namespace "math".');

        $this->css('@use "sass:math" as *; a { b: math.div(6, 3); }');
    }
}
