# phpstan-exemptions

A library, published as a Composer package, that holds the lists of classes and methods a custom PHPStan rule doesn't report on, in one form for every rule. `OwnTests` is for a project's own tests, and `ApprovedCode` for the one class that may do what a rule keeps out of all other code. Its only rules, `OutdatedOwnTestsRule` and `OutdatedApprovedCodeRule`, report entries that are out of date.

## Checks

The project uses its own tools, not the PHP preset, because it supports PHP 8.3 to 8.5 (the CI matrix) and its fixtures in `tests/data/` are a project of their own.

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`. No Claude Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | `vendor/bin/pint` |
| `fix:check` | `vendor/bin/pint --test` |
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
- `tests/probe.neon` registers the list as README.md tells a rule package to; change both together.

A rule built on it takes the list from a PHPStan parameter and offers no other way to add an entry: no comment, attribute or tag. The PHP preset holds every list, in `config/exemptions.neon`.

Parallel agent sessions each work in a slot of the agent worktree pool (`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by `.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/phpstan-exemptions/slot-NN`, so a path to anything outside the repository must not be relative.

@~/projects/go/agent-worktrees/AGENT.md
