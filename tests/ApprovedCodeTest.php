<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions\Tests;

use IanFlanagan\PhpstanExemptions\ApprovedCode;
use IanFlanagan\PhpstanExemptions\CodeHash;
use InvalidArgumentException;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ApprovedProbeRule>
 */
final class ApprovedCodeTest extends RuleTestCase
{
    private const string FILES = __DIR__ . '/data/approved';

    private string $method = 'Fixture\Approved\SystemClock::now()';

    private string $approvedFile = self::FILES . '/SystemClock.php';

    public function test_only_the_approved_methods_own_code_is_covered(): void
    {
        $this->analyse([self::FILES . '/SystemClock.php'], [
            ['A static call', 18],
            ['A static call', 27],
            ['A static call', 35],
            ['A static call', 41],
        ]);
    }

    public function test_an_entry_ignores_the_case_of_names_as_php_does(): void
    {
        $this->method = 'fixture\approved\SYSTEMCLOCK::Now()';

        $this->analyse([self::FILES . '/SystemClock.php'], [
            ['A static call', 18],
            ['A static call', 27],
            ['A static call', 35],
            ['A static call', 41],
        ]);
    }

    public function test_an_approval_holds_when_only_comments_and_white_space_change(): void
    {
        $this->assertSame(CodeHash::of(self::FILES . '/SystemClock.php'), CodeHash::of(self::FILES . '/Reformatted.php.txt'));
        $this->assertNotSame(CodeHash::of(self::FILES . '/SystemClock.php'), CodeHash::of(self::FILES . '/Changed.php.txt'));
    }

    public function test_an_approval_stops_holding_when_the_files_code_changes(): void
    {
        $this->approvedFile = self::FILES . '/Changed.php.txt';

        $this->analyse([self::FILES . '/SystemClock.php'], [
            ['A static call', 14],
            ['A static call', 18],
            ['A static call', 22],
            ['A static call', 27],
            ['A static call', 35],
            ['A static call', 41],
        ]);
    }

    public function test_a_method_that_a_trait_gives_the_class_is_not_covered(): void
    {
        $this->method = 'Fixture\Approved\TraitClock::now()';
        $this->approvedFile = self::FILES . '/ReadsTime.php';

        $this->analyse([self::FILES . '/ReadsTime.php'], [['A static call', 11]]);
    }

    public function test_an_entry_that_names_a_class_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The approval `App\SystemClock` must name a method');

        new ApprovedCode(['App\SystemClock' => ['reason' => 'it reads the clock', 'hash' => '']]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ApprovedProbeRule(new ApprovedCode([
            $this->method => ['reason' => 'it is the one place that reads the clock', 'hash' => CodeHash::of($this->approvedFile)],
        ]));
    }
}
