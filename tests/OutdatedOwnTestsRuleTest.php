<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions\Tests;

use IanFlanagan\PhpRuleExemptions\OutdatedOwnTestsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * The rule as a rule package's rules.neon registers it, with the list probe.neon gives
 *
 * @extends RuleTestCase<OutdatedOwnTestsRule>
 */
final class OutdatedOwnTestsRuleTest extends RuleTestCase
{
    private const string PROJECT = __DIR__ . '/data/project';

    public function test_an_entry_for_a_method_its_class_does_not_declare_is_reported_on_the_class(): void
    {
        $this->analyse([self::PROJECT . '/src/Money.php', self::PROJECT . '/src/SubMoney.php', self::PROJECT . '/src/Order.php'], [
            [
                'The exemptions in `probe.ownTests` are out of date: `Fixture\Money` declares no method `renamed()`.',
                5,
                'Ask for the entry to be corrected or removed where the list is kept.',
            ],
            [
                'The exemptions in `probe.ownTests` are out of date: `Fixture\SubMoney` declares no method `parse()`.',
                5,
                'Ask for the entry to be corrected or removed where the list is kept.',
            ],
        ]);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/probe.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(OutdatedOwnTestsRule::class);
    }
}
