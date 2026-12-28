<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions;

use InvalidArgumentException;
use PHPStan\Reflection\ClassReflection;

/**
 * One entry of a list: the class or method exempt, in lower case, since PHP ignores the case of
 * both names.
 */
final readonly class Entry
{
    private const string NAME = '[a-zA-Z_\x80-\xff][\w\x80-\xff]*';

    private function __construct(public string $class, public ?string $method, public string $written)
    {
    }

    /**
     * Throws InvalidArgumentException for a name that is no class's or method's, or an empty
     * reason: the list is a rule's settings, so a wrong one stops the run.
     */
    public static function parse(string $name, string $reason): self
    {
        $pattern = sprintf('/^(?<class>%1$s(?:\\\\%1$s)*)(?:::(?<method>%1$s)\(\))?$/D', self::NAME);

        if (preg_match($pattern, $name, $parts) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'The exemption `%s` must name a class, as `App\Money`, or a method, as `App\Money::parse()`, with no leading backslash.',
                $name,
            ));
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException(sprintf('The exemption `%s` gives no reason.', $name));
        }

        return new self(
            strtolower($parts['class']),
            isset($parts['method']) ? strtolower($parts['method']) : null,
            $name,
        );
    }

    /**
     * Whether the class declares the method itself, rather than inherits it or lacks it
     */
    public static function isDeclared(ClassReflection $class, string $method): bool
    {
        return $class->hasNativeMethod($method)
            && $class->getNativeMethod($method)->getDeclaringClass()->getName() === $class->getName();
    }
}
