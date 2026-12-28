<?php

declare(strict_types=1);

// The lists of a Rector rule, as README.md tells a preset to keep them: rector-probe.php and
// rector-probe.neon both read this file
return [
    'parameters' => [
        'rectorProbe' => [
            'ownTests' => [
                'Fixture\Rector\Source::inOwnTests()' => 'the call is in the tests of the project that declares it',
            ],
            'approvedCode' => [
                'Fixture\Rector\Clock::now()' => ['reason' => 'its file has changed since it was approved', 'hash' => 'another'],
            ],
            'approvedDeclarations' => [
                'Fixture\Rector\Clock' => 'the class is declared',
                'fixture\rector\CLOCK::Later()' => 'the method is declared, and PHP ignores the case of names',
                'Fixture\Rector\Clock::renamed()' => 'the class no longer declares the method',
                'Fixture\Rector\SubClock::later()' => 'the method is Clock\'s, which the class only inherits',
                'Fixture\Rector\Removed::now()' => 'no analysed file declares the class',
            ],
        ],
    ],
];
