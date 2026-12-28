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
 * Reports, on a class, each entry of a list for a method the class doesn't declare. A rule package
 * registers one beside each rule that takes a list.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OutdatedOwnTestsRule implements Rule
{
    /**
     * @param string $parameter the parameter that holds the list, such as `probe.ownTests`
     */
    public function __construct(private OwnTests $exempt, private string $parameter)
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
        $class = $node->getClassReflection();
        $errors = [];

        foreach ($this->exempt->outdated($class) as $entry) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                'The exemptions in `%s` are out of date: `%s` declares no method `%s`.',
                $this->parameter,
                $class->getName(),
                substr($entry->written, strlen($class->getName()) + 2),
            ))
                ->identifier('exemptions.outdated')
                ->tip('Ask for the entry to be corrected or removed where the list is kept.')
                ->build();
        }

        return $errors;
    }
}
