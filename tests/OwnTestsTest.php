<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions\Tests;

use IanFlanagan\PhpstanExemptions\OwnTests;
use InvalidArgumentException;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @extends RuleTestCase<ProbeRule>
 */
final class OwnTestsTest extends RuleTestCase
{
    private const string PROJECT = __DIR__ . '/data/project';

    /**
     * @var array<string, string>
     */
    private array $reasons = [];

    private string $projectDirectory = self::PROJECT;

    public function test_an_exempt_method_is_covered_in_its_own_projects_tests_and_wherever_a_subclass_inherits_it(): void
    {
        $this->reasons = ['Fixture\Money::parse()' => 'its tests check what it promises'];

        $this->analyse([self::PROJECT . '/tests/MoneyTest.php'], [
            ['Fixture\Money::other() is called', 14],
            ['Acme\Lib::parse() is called', 16],
            ['Fixture\Tests\Helper::parse() is called', 17],
        ]);
    }

    public function test_an_exempt_class_is_covered_without_its_subclasses(): void
    {
        $this->reasons = ['Fixture\Money' => 'its tests check what it promises'];

        $this->analyse([self::PROJECT . '/tests/MoneyTest.php'], [
            ['Fixture\SubMoney::parse() is called', 15],
            ['Acme\Lib::parse() is called', 16],
            ['Fixture\Tests\Helper::parse() is called', 17],
        ]);
    }

    public function test_an_entry_is_read_as_php_reads_names_ignoring_case(): void
    {
        $this->reasons = ['fixture\MONEY::Parse()' => 'its tests check what it promises'];

        $this->analyse([self::PROJECT . '/tests/MoneyTest.php'], [
            ['Fixture\Money::other() is called', 14],
            ['Acme\Lib::parse() is called', 16],
            ['Fixture\Tests\Helper::parse() is called', 17],
        ]);
    }

    public function test_nothing_is_covered_outside_tests_even_where_autoload_dev_names_the_code_directory(): void
    {
        $this->reasons = ['Fixture\Money::parse()' => 'its tests check what it promises'];

        $this->analyse([self::PROJECT . '/src/Order.php'], [
            ['Fixture\Money::parse() is called', 9],
        ]);
    }

    public function test_nothing_is_covered_in_a_trait_outside_tests_that_a_test_uses(): void
    {
        $this->reasons = ['Fixture\Money::parse()' => 'its tests check what it promises'];

        $this->analyse([self::PROJECT . '/tests/TraitTest.php', self::PROJECT . '/src/ParsesMoney.php'], [
            ['Fixture\Money::parse() is called', 9],
        ]);
    }

    public function test_a_declaration_of_a_package_or_of_the_tests_themselves_is_never_covered(): void
    {
        $this->reasons = [
            'Acme\Lib::parse()' => 'another package declares it',
            'Fixture\Tests\Helper::parse()' => 'the tests declare it',
        ];

        $this->analyse([self::PROJECT . '/tests/MoneyTest.php'], [
            ['Fixture\Money::parse() is called', 13],
            ['Fixture\Money::other() is called', 14],
            ['Fixture\SubMoney::parse() is called', 15],
            ['Acme\Lib::parse() is called', 16],
            ['Fixture\Tests\Helper::parse() is called', 17],
        ]);
    }

    public function test_nothing_is_covered_in_a_project_with_no_composer_json(): void
    {
        $this->reasons = ['Fixture\Money::parse()' => 'its tests check what it promises'];
        $this->projectDirectory = self::PROJECT . '/src';

        $this->analyse([self::PROJECT . '/tests/MoneyTest.php'], [
            ['Fixture\Money::parse() is called', 13],
            ['Fixture\Money::other() is called', 14],
            ['Fixture\SubMoney::parse() is called', 15],
            ['Acme\Lib::parse() is called', 16],
            ['Fixture\Tests\Helper::parse() is called', 17],
        ]);
    }

    #[DataProvider('malformedNames')]
    public function test_an_entry_that_names_no_class_or_method_is_refused(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('The exemption `%s` must name a class', $name));

        new OwnTests([$name => 'a reason'], self::PROJECT);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedNames(): array
    {
        return [
            'a leading backslash' => ['\Fixture\Money'],
            'a method with no parentheses' => ['Fixture\Money::parse'],
            'a property' => ['Fixture\Money::$pence'],
            'a namespace' => ['Fixture\\'],
            'a wildcard' => ['Fixture\*'],
            'a file' => ['src/Money.php'],
            'nothing' => [''],
            'a trailing newline' => ["Fixture\\Money\n"],
        ];
    }

    public function test_an_entry_with_no_reason_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The exemption `Fixture\Money` gives no reason');

        new OwnTests(['Fixture\Money' => ' '], self::PROJECT);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ProbeRule(new OwnTests($this->reasons, $this->projectDirectory), self::createReflectionProvider());
    }
}
