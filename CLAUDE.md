# php-rule-exemptions

A library, published as a Composer package, that holds the lists of classes and methods a custom PHPStan or Rector rule leaves alone, in one form for every rule. `OwnTests` is for a project's own tests, `ApprovedCode` for the one class that may do what a rule keeps out of all other code, and `ApprovedDeclarations` for a class or method whose declaration may be as a rule would not have it. Its only rules, `OutdatedOwnTestsRule`, `OutdatedApprovedCodeRule` and `OutdatedApprovedDeclarationsRule`, are PHPStan's, and report entries that are out of date, a Rector rule's too.

Rector runs on PHPStan and gives its rules PHPStan's own `Scope` and reflection, so the lists serve both. Keep Rector out of `src/`: it is a development dependency, for the tests.

## Checks

The project uses its own tools, not the PHP preset, because it supports PHP 8.3 to 8.5 (the CI matrix) and its fixtures in `tests/data/` are a project of their own.

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`. No Claude Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | `vendor/bin/php-cs-fixer fix --show-progress none`, with `.php-cs-fixer.php` |
| `fix:check` | `vendor/bin/php-cs-fixer check --show-progress none --diff` |
| `lint` | Nothing: the project has no rules of its own yet |
| `analyze` | `vendor/bin/phpstan analyse --no-progress`, with `phpstan.neon` |
| `test:unit` | `vendor/bin/phpunit` |
| `test:all` (alias `test`) | `test:unit`; there are no other tests |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`; for CI |

## Layout

- `tests/ProbeRule.php` is a test-only rule that reports every static call not exempt, so a fixture line with no expected error states that it is.
- `tests/data/project/` is a small project the probe reads, with its own `composer.json`, code, tests and `vendor/`.
- `tests/ApprovedProbeRule.php` is the same for `ApprovedCode`, and reads `tests/data/approved/`. The two `.php.txt` files there are copies of `SystemClock.php`, one laid out differently and one with a token changed: change them with it.
- `tests/ProbeRector.php` is a test-only Rector rule that takes all three lists. `RectorRuleTest` runs Rector itself with it, as a command, on `tests/data/rector/`, a project of its own.
- `tests/rector-exemptions.php` holds that rule's lists, and `tests/rector-probe.php` (for Rector) and `tests/rector-probe.neon` (for PHPStan) both read it, as README.md tells a rule package and a preset to; change them together.
- `tests/probe.neon` registers the list as README.md tells a rule package to; change both together.

A PHPStan rule built on it takes the list from a PHPStan parameter, and a Rector rule from its configuration. Neither offers any other way to add an entry: no comment, attribute or tag. The PHP preset holds every list, a PHPStan rule's in `config/exemptions.neon`. No Rector rule takes a list yet.

Parallel agent sessions each work in a slot of the agent worktree pool (`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by `.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/php-rule-exemptions/slot-NN`, so a path to anything outside the repository must not be relative.

@~/projects/go/agent-worktrees/AGENT.md
