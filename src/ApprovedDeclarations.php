<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions;

use PHPStan\Reflection\ClassReflection;

/**
 * A list of classes and methods whose declaration may be as a rule would not have it, each with the
 * reason, such as a class that a rule must not make final. It says nothing about the code in them,
 * so an entry has no hash and holds however that code changes.
 *
 * An entry reaches only the declaration it names: one for a class covers neither its methods nor its
 * subclasses, and one for a method not a subclass's override.
 */
final readonly class ApprovedDeclarations
{
    /**
     * @var list<Entry>
     */
    private array $entries;

    /**
     * @param array<string, string> $reasons each reason by the name it is for, `App\Money` or `App\Money::parse()`
     */
    public function __construct(array $reasons)
    {
        $this->entries = array_map(Entry::parse(...), array_keys($reasons), array_values($reasons));
    }

    /**
     * Whether the list names the class, interface, trait or enum, given by its full name
     */
    public function coversClass(string $class): bool
    {
        return $this->lists($class, null);
    }

    /**
     * Whether the list names the method, given by the full name of the class that declares it and its
     * own name
     */
    public function coversMethod(string $class, string $method): bool
    {
        return $this->lists($class, strtolower($method));
    }

    /**
     * What is wrong with each entry for the class that no longer holds, as the end of a sentence
     *
     * @return list<string>
     */
    public function outdated(ClassReflection $class): array
    {
        $problems = [];

        foreach ($this->entries as $entry) {
            if (
                $entry->class === strtolower($class->getName())
                && $entry->method !== null
                && !Entry::isDeclared($class, $entry->method)
            ) {
                $problems[] = sprintf('`%s` names a method the class doesn\'t declare', $entry->written);
            }
        }

        return $problems;
    }

    private function lists(string $class, ?string $method): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry->class === strtolower($class) && $entry->method === $method) {
                return true;
            }
        }

        return false;
    }
}
