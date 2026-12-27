<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanExemptions;

/**
 * Where a project keeps its code and its tests, as its composer.json says: the directories of
 * autoload.psr-4 and of autoload-dev.psr-4.
 */
final readonly class ProjectDirectories
{
    /**
     * @param list<string> $code
     * @param list<string> $tests
     */
    private function __construct(private array $code, private array $tests)
    {
    }

    /**
     * A project with no composer.json, or one that maps no namespace, has no code and no tests.
     */
    public static function of(string $projectDirectory): self
    {
        $file = $projectDirectory . '/composer.json';
        $manifest = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return new self(
            self::mapped($manifest, 'autoload', $projectDirectory),
            self::mapped($manifest, 'autoload-dev', $projectDirectory),
        );
    }

    public function holdCode(string $file): bool
    {
        return self::isIn($file, $this->code);
    }

    /**
     * Whether the file is a test. One in a directory of the code is not, though autoload-dev names
     * the directory too: otherwise a project could make its own code count as tests.
     */
    public function holdTest(string $file): bool
    {
        return self::isIn($file, $this->tests) && !self::isIn($file, $this->code);
    }

    /**
     * @return list<string> each with no symbolic link and a trailing slash
     */
    private static function mapped(mixed $manifest, string $section, string $projectDirectory): array
    {
        $autoload = is_array($manifest) ? $manifest[$section] ?? null : null;
        $psr4 = is_array($autoload) ? $autoload['psr-4'] ?? null : null;
        $directories = [];

        foreach (is_array($psr4) ? $psr4 : [] as $paths) {
            foreach (is_array($paths) ? $paths : [$paths] as $path) {
                $directory = is_string($path) ? realpath($projectDirectory . '/' . $path) : false;

                if ($directory !== false) {
                    $directories[] = $directory . '/';
                }
            }
        }

        return $directories;
    }

    /**
     * @param list<string> $directories
     */
    private static function isIn(string $file, array $directories): bool
    {
        $path = realpath($file);

        return $path !== false
            && array_filter($directories, static fn (string $directory): bool => str_starts_with($path, $directory)) !== [];
    }
}
