<?php

namespace Fixture\Rector\Tests;

use Fixture\Rector\Source;

final class SourceTest
{
    final public function run(): void
    {
        Source::inOwnTests();
        Source::unapproved();
    }
}
