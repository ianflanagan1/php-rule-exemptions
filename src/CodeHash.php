<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions;

use PhpToken;

/**
 * A hash of a PHP file's code, which changes with any of its tokens but comments and white space
 */
final readonly class CodeHash
{
    public static function of(string $file): string
    {
        $code = '';

        foreach (PhpToken::tokenize((string) file_get_contents($file)) as $token) {
            if (!$token->isIgnorable()) {
                $code .= trim($token->text) . "\n";
            }
        }

        return hash('sha256', $code);
    }
}
