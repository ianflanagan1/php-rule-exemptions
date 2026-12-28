<?php

namespace Fixture\Approved;

use Fixture\Money;

class SystemClock
{
    public const string ZONE = 'UTC';

    // The one place that reads it
    public function now(): \Closure
    {
        Money::parse();
        new class () {
            public function now(): void
            {
                Money::parse();
            }
        };

        return static fn () => Money::parse();
    }

    public function later(): void
    {
        Money::parse();
    }
}

class SubClock extends SystemClock
{
    public function now(): \Closure
    {
        return static fn () => Money::parse();
    }
}

function now(): void
{
    Money::parse();
}
