<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs Rector itself on the project in data/rector/, with the lists in rector-exemptions.php. It
 * runs as a command, in the project's root, because OwnTests reads the composer.json there.
 */
final class RectorRuleTest extends TestCase
{
    private const string PROJECT = __DIR__ . '/data/rector';

    /**
     * `Clock::now()` is among the code left alone, though its approval has the wrong hash:
     * OutdatedRectorEntriesTest shows that PHPStan reports it.
     */
    public function test_a_rector_rule_changes_only_the_code_its_lists_do_not_name(): void
    {
        $this->assertSame([
            'src/Clock.php' => [
                // The entry for Clock doesn't reach its methods
                'final public function now(): void',
                'Source::changed();',
                'final class SubClock extends Clock',
                'final public function now(): void',
                'Source::changed();',
            ],
            'tests/SourceTest.php' => ['Source::changed();'],
        ], self::linesWritten());
    }

    /**
     * @return array<string, list<string>> the lines Rector would write, by file
     */
    private static function linesWritten(): array
    {
        $process = proc_open(
            [
                PHP_BINARY,
                __DIR__ . '/../vendor/bin/rector',
                'process',
                'src',
                'tests',
                '--config=' . __DIR__ . '/rector-probe.php',
                '--clear-cache',
                '--dry-run',
                '--output-format=json',
            ],
            [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            self::PROJECT,
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        proc_close($process);

        $report = json_decode($output, true);
        self::assertIsArray($report, $output);
        self::assertIsArray($report['file_diffs'] ?? null, $output);
        $lines = [];

        foreach ($report['file_diffs'] as $change) {
            self::assertIsArray($change);
            self::assertIsString($change['file']);
            self::assertIsString($change['diff']);
            preg_match_all('/^\+(?!\+\+)\s*(.+)$/m', $change['diff'], $added);
            $lines[$change['file']] = $added[1];
        }

        ksort($lines);

        return $lines;
    }
}
