<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions\Tests;

use IanFlanagan\PhpstanExemptions\CodeHash;
use IanFlanagan\PhpstanExemptions\OutdatedApprovedCodeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OutdatedApprovedCodeRule>
 */
final class OutdatedRectorEntriesTest extends RuleTestCase
{
    private const string FILE = __DIR__ . '/data/rector/src/Clock.php';

    public function test_phpstan_reports_a_changed_approval_that_a_rector_rule_still_leaves_alone(): void
    {
        $this->analyse([self::FILE], [
            [
                'The approvals in `rectorProbe.approvedCode` are out of date: the code of `Fixture\Rector\Clock::now()` isn\'t the code approved, and its hash is now `' . CodeHash::of(self::FILE) . '`.',
                5,
                'Ask for the code to be approved again, or the entry removed, where the list is kept.',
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
        return self::getContainer()->getByType(OutdatedApprovedCodeRule::class);
    }
}
