<?php

declare(strict_types=1);

namespace IanFlanagan\PhpRuleExemptions\Tests;

use IanFlanagan\PhpRuleExemptions\ApprovedCode;
use IanFlanagan\PhpRuleExemptions\CodeHash;
use IanFlanagan\PhpRuleExemptions\OutdatedApprovedCodeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OutdatedApprovedCodeRule>
 */
final class OutdatedApprovedCodeRuleTest extends RuleTestCase
{
    private const string FILE = __DIR__ . '/data/approved/SystemClock.php';

    private const string TIP = 'Ask for the code to be approved again, or the entry removed, where the list is kept.';

    public function test_each_entry_for_a_missing_method_or_for_code_that_has_changed_is_reported_on_the_class(): void
    {
        $this->analyse([self::FILE], [
            [
                'The approvals in `probe.approvedCode` are out of date: the code of `Fixture\Approved\SystemClock::later()` isn\'t the code approved, and its hash is now `' . CodeHash::of(self::FILE) . '`.',
                7,
                self::TIP,
            ],
            [
                'The approvals in `probe.approvedCode` are out of date: `Fixture\Approved\SystemClock::gone()` names a method the class doesn\'t declare.',
                7,
                self::TIP,
            ],
            [
                'The approvals in `probe.approvedCode` are out of date: `Fixture\Approved\SubClock::later()` names a method the class doesn\'t declare.',
                31,
                self::TIP,
            ],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        $approved = ['reason' => 'a reason', 'hash' => CodeHash::of(self::FILE)];

        return new OutdatedApprovedCodeRule(new ApprovedCode([
            'Fixture\Approved\SystemClock::now()' => $approved,
            'Fixture\Approved\SystemClock::later()' => ['reason' => 'a reason', 'hash' => 'another'],
            'Fixture\Approved\SystemClock::gone()' => $approved,
            'Fixture\Approved\SubClock::later()' => $approved,
        ]), 'probe.approvedCode');
    }
}
