<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions\Tests;

use IanFlanagan\PhpRuleExemptions\ApprovedCode;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports every static call unless its list approves the code that makes it
 *
 * @implements Rule<StaticCall>
 */
final readonly class ApprovedProbeRule implements Rule
{
    public function __construct(private ApprovedCode $exempt)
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
        return $this->exempt->covers($scope)
            ? []
            : [RuleErrorBuilder::message('A static call')->identifier('probe.call')->build()];
    }
}
