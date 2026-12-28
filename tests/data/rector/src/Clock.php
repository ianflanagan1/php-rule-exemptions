<?php

namespace Fixture\Rector;

class Clock
{
    public function now(): void
    {
        Source::approved();
    }

    public function later(): void
    {
        Source::unapproved();
    }
}

class SubClock extends Clock
{
    public function now(): void
    {
        Source::inSubclass();
    }
}
