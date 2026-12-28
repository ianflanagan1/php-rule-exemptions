<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions\Tests;

use IanFlanagan\PhpRuleExemptions\OwnTests;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports every static call unless its list exempts the class or the method called, so a fixture
 * line with no expected error states that it is exempt.
 *
 * @implements Rule<StaticCall>
 */
final readonly class ProbeRule implements Rule
{
    public function __construct(private OwnTests $exempt, private ReflectionProvider $reflectionProvider)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Name || !$node->name instanceof Identifier) {
            return [];
        }

        $class = $this->reflectionProvider->getClass($scope->resolveName($node->class));
        $method = $class->getMethod($node->name->toString(), $scope);

        if ($this->exempt->coversClass($class, $scope) || $this->exempt->coversMethod($method, $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s::%s() is called', $class->getName(), $method->getName()))
                ->identifier('probe.call')
                ->build(),
        ];
    }
}
