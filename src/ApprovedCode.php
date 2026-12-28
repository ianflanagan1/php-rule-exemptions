<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions;

use InvalidArgumentException;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;

/**
 * A list of methods whose own code may do what a rule reports, each with the reason and the hash of
 * the file that was approved. It is for the one class that does something the rule keeps out of all
 * other code, such as the adapter that reads the clock.
 *
 * An entry holds in the method it names, closures in it included, and nowhere else: not in a
 * subclass's override, nor in an anonymous class inside the method. It stops holding once the
 * method's file changes in more than comments and white space.
 */
final readonly class ApprovedCode
{
    /**
     * @var list<array{Entry, string}>
     */
    private array $entries;

    /**
     * @param array<string, array{reason: string, hash: string}> $approvals each by the method it is for, `App\SystemClock::now()`
     */
    public function __construct(array $approvals)
    {
        $entries = [];

        foreach ($approvals as $name => ['reason' => $reason, 'hash' => $hash]) {
            $entry = Entry::parse($name, $reason);

            if ($entry->method === null) {
                throw new InvalidArgumentException(sprintf('The approval `%s` must name a method, as `App\SystemClock::now()`.', $name));
            }

            $entries[] = [$entry, $hash];
        }

        $this->entries = $entries;
    }

    /**
     * Whether the list exempts a report on the code in the scope
     */
    public function covers(Scope $scope): bool
    {
        foreach ($this->approvedHashes($scope) as $hash) {
            if ($hash === CodeHash::of($scope->getFile())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the list names the method whose code is in the scope, even if that code has changed
     * since it was approved. It is for a rule that rewrites code, such as a Rector rule, which would
     * otherwise rewrite approved code on its first change, before OutdatedApprovedCodeRule reports it.
     */
    public function names(Scope $scope): bool
    {
        return $this->approvedHashes($scope) !== [];
    }

    /**
     * What is wrong with each entry for the class that no longer holds, as the end of a sentence
     *
     * @return list<string>
     */
    public function outdated(ClassReflection $class): array
    {
        $file = $class->getFileName();
        $problems = [];

        foreach ($this->entries as [$entry, $hash]) {
            if ($file === null || $entry->class !== strtolower($class->getName())) {
                continue;
            }

            if (!Entry::isDeclared($class, (string) $entry->method)) {
                $problems[] = sprintf('`%s` names a method the class doesn\'t declare', $entry->written);
            } elseif ($hash !== CodeHash::of($file)) {
                $problems[] = sprintf('the code of `%s` isn\'t the code approved, and its hash is now `%s`', $entry->written, CodeHash::of($file));
            }
        }

        return $problems;
    }

    /**
     * @return list<string> the hash of each entry for the method whose own code is in the scope
     */
    private function approvedHashes(Scope $scope): array
    {
        $method = $scope->getFunction();

        // A trait's code isn't in the file that was approved, but in the trait's
        if (!$method instanceof MethodReflection || $scope->isInTrait()) {
            return [];
        }

        $hashes = [];

        foreach ($this->entries as [$entry, $hash]) {
            if (
                $entry->class === strtolower($method->getDeclaringClass()->getName())
                && $entry->method === strtolower($method->getName())
            ) {
                $hashes[] = $hash;
            }
        }

        return $hashes;
    }
}
