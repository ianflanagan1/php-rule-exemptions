<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports, on a class, each entry of a list of approved code that no longer holds: its method is gone,
 * or the class's file has changed. A rule package registers one beside each rule that takes a list.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OutdatedApprovedCodeRule implements Rule
{
    /**
     * @param string $parameter the parameter that holds the list, such as `noClockReads.approvedCode`
     */
    public function __construct(private ApprovedCode $exempt, private string $parameter)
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
                ->tip('Ask for the code to be approved again, or the entry removed, where the list is kept.')
                ->build();
        }

        return $errors;
    }
}
