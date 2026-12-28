<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports, on a class, each entry of a list of approved declarations for a method the class doesn't
 * declare. A rule package registers one beside each rule that takes a list.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OutdatedApprovedDeclarationsRule implements Rule
{
    /**
     * @param string $parameter the parameter that holds the list, such as `makeClassesFinal.approvedDeclarations`
     */
    public function __construct(private ApprovedDeclarations $exempt, private string $parameter)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        foreach ($this->exempt->outdated($node->getClassReflection()) as $problem) {
            $errors[] = RuleErrorBuilder::message(sprintf('The approvals in `%s` are out of date: %s.', $this->parameter, $problem))
                ->identifier('exemptions.outdated')
                ->tip('Ask for the entry to be corrected or removed where the list is kept.')
                ->build();
        }

        return $errors;
    }
}
