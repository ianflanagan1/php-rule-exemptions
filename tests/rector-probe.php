<?php

declare(strict_types=1);

use IanFlanagan\PhpstanExemptions\Tests\ProbeRector;
use Rector\Config\RectorConfig;

$exemptions = require __DIR__ . '/rector-exemptions.php';

return RectorConfig::configure()
    ->withoutParallel()
    // A directory of its own, since the test clears it
    ->withCache(sys_get_temp_dir() . '/phpstan-exemptions-rector')
    ->withConfiguredRule(ProbeRector::class, $exemptions['parameters']['rectorProbe']);
