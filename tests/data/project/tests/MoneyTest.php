<?php

namespace Fixture\Tests;

use Acme\Lib;
use Fixture\Money;
use Fixture\SubMoney;

class MoneyTest
{
    public function run(): void
    {
        Money::parse();
        Money::other();
        SubMoney::parse();
        Lib::parse();
        Helper::parse();
    }
}
