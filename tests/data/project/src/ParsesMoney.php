<?php

namespace Fixture;

trait ParsesMoney
{
    public function parsed(): void
    {
        Money::parse();
    }
}
