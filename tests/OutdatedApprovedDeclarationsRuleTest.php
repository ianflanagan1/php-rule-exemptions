<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions\Tests;

use IanFlanagan\PhpRuleExemptions\OutdatedApprovedDeclarationsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * The rule as a Rector rule's package registers it, with the list rector-exemptions.php gives
 *
 * @extends RuleTestCase<OutdatedApprovedDeclarationsRule>
 */
final class OutdatedApprovedDeclarationsRuleTest extends RuleTestCase
{
    private const string TIP = 'Ask for the entry to be corrected or removed where the list is kept.';

    public function test_an_entry_for_a_method_its_class_does_not_declare_is_reported_on_the_class(): void
    {
        $this->analyse([__DIR__ . '/data/rector/src/Clock.php'], [
            [
                'The approvals in `rectorProbe.approvedDeclarations` are out of date: `Fixture\Rector\Clock::renamed()` names a method the class doesn\'t declare.',
                5,
                self::TIP,
            ],
            [
                'The approvals in `rectorProbe.approvedDeclarations` are out of date: `Fixture\Rector\SubClock::later()` names a method the class doesn\'t declare.',
                18,
                self::TIP,
            ],
        ]);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rector-probe.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(OutdatedApprovedDeclarationsRule::class);
    }
}
