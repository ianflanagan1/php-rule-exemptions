<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions;

use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;

/**
 * A list of exempt classes and methods, each with the reason it is exempt. An entry holds only in
 * the tests of the project that declares it, and reaches no other class or method: not a
 * subclass, nor the methods of an exempt class.
 *
 * What the class or method is to a report, such as the method called or the class declared, is
 * for each rule to say.
 */
final readonly class OwnTests
{
    /**
     * @var list<Entry>
     */
    private array $entries;

    /**
     * @param array<string, string> $reasons each reason by the name it is for, `App\Money` or `App\Money::parse()`
     */
    public function __construct(array $reasons, private string $projectDirectory)
    {
        $this->entries = array_map(Entry::parse(...), array_keys($reasons), array_values($reasons));
    }

    /**
     * Whether the list exempts a report in the scope about the class.
     */
    public function coversClass(ClassReflection $class, Scope $scope): bool
    {
        return $this->lists($class, null) && $this->isOwnTest($class, $scope);
    }

    /**
     * Whether the list exempts a report in the scope about the method, which belongs to the class
     * that declares it, whichever subclass it is called on.
     */
    public function coversMethod(MethodReflection $method, Scope $scope): bool
    {
        $class = $method->getDeclaringClass();

        return $this->lists($class, $method->getName()) && $this->isOwnTest($class, $scope);
    }

    /**
     * @return list<Entry> the entries for a method of the class that it doesn't declare itself
     */
    public function outdated(ClassReflection $class): array
    {
        return array_values(array_filter(
            $this->entries,
            static fn (Entry $entry): bool => $entry->class === strtolower($class->getName())
                && $entry->method !== null
                && !self::declares($class, $entry->method),
        ));
    }

    private function lists(ClassReflection $class, ?string $method): bool
    {
        $className = strtolower($class->getName());
        $methodName = $method === null ? null : strtolower($method);

        return array_filter(
            $this->entries,
            static fn (Entry $entry): bool => $entry->class === $className && $entry->method === $methodName,
        ) !== [];
    }

    private function isOwnTest(ClassReflection $class, Scope $scope): bool
    {
        // PHPStan reads a trait's code once for each class that uses it, with that class's file
        // as the scope's, so the trait's own file is what tells whether the code is a test.
        $file = $scope->getTraitReflection()?->getFileName() ?? $scope->getFile();
        $directories = ProjectDirectories::of($this->projectDirectory);

        return $directories->holdCode($class->getFileName() ?? '') && $directories->holdTest($file);
    }

    private static function declares(ClassReflection $class, string $method): bool
    {
        return $class->hasNativeMethod($method)
            && $class->getNativeMethod($method)->getDeclaringClass()->getName() === $class->getName();
    }
}
