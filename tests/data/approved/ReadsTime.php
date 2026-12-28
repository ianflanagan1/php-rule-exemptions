<?php

namespace Fixture\Approved;

use Fixture\Money;

trait ReadsTime
{
    public function now(): void
    {
        Money::parse();
    }
}

final class TraitClock
{
    use ReadsTime;
}
