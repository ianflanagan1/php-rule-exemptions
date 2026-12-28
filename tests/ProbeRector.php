<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions\Tests;

use IanFlanagan\PhpstanExemptions\ApprovedCode;
use IanFlanagan\PhpstanExemptions\ApprovedDeclarations;
use IanFlanagan\PhpstanExemptions\OwnTests;
use Override;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;

/**
 * Renames the method of every static call to `changed`, and makes every class and method final,
 * unless its lists exempt the code
 */
final class ProbeRector extends AbstractRector implements ConfigurableRectorInterface
{
    private OwnTests $ownTests;

    private ApprovedCode $approvedCode;

    private ApprovedDeclarations $approvedDeclarations;

    public function __construct(private readonly ReflectionProvider $classes)
    {
    }

    /**
     * @param array{
     *     ownTests: array<string, string>,
     *     approvedCode: array<string, array{reason: string, hash: string}>,
     *     approvedDeclarations: array<string, string>,
     * } $configuration
     */
    #[Override]
    public function configure(array $configuration): void
    {
        $this->ownTests = new OwnTests($configuration['ownTests'], (string) getcwd());
        $this->approvedCode = new ApprovedCode($configuration['approvedCode']);
        $this->approvedDeclarations = new ApprovedDeclarations($configuration['approvedDeclarations']);
    }

    #[Override]
    public function getNodeTypes(): array
    {
        return [Class_::class, ClassMethod::class, StaticCall::class];
    }

    /**
     * @param Class_|ClassMethod|StaticCall $node
     */
    #[Override]
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof StaticCall) {
            return $this->renamed($node);
        }

        if ($node->isFinal() || $this->isApproved($node)) {
            return null;
        }

        $node->flags |= Modifiers::FINAL;

        return $node;
    }

    private function isApproved(Class_|ClassMethod $node): bool
    {
        if ($node instanceof Class_) {
            return $this->approvedDeclarations->coversClass((string) $node->namespacedName);
        }

        $class = ScopeFetcher::fetch($node)->getClassReflection();

        return $class !== null && $this->approvedDeclarations->coversMethod($class->getName(), $node->name->toString());
    }

    private function renamed(StaticCall $call): ?StaticCall
    {
        $scope = ScopeFetcher::fetch($call);
        $class = (string) $this->getName($call->class);
        $method = (string) $this->getName($call->name);

        if (
            $method === 'changed'
            || $this->approvedCode->names($scope)
            || $this->ownTests->coversMethod($this->classes->getClass($class)->getNativeMethod($method), $scope)
        ) {
            return null;
        }

        $call->name = new Identifier('changed');

        return $call;
    }
}
