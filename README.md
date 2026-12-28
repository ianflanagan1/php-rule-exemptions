# phpstan-exemptions

A PHP library that gives custom PHPStan rules one form of exemption list: which classes and methods a rule doesn't report on, why, and where that holds. It is the PHP counterpart of [go-analyzer-exemptions](https://github.com/ianflanagan1/go-analyzer-exemptions).

A library sometimes promises something that a guardrail stops any code from checking. An entry lets the library's own tests, and no other code, check the promise.

## The list

```neon
parameters:
    noExample:
        ownTests:
            'App\Money::parse()': "its tests check what it promises beside a failure"
```

Each key is a declaration's full name, and each value the reason it is exempt:

| Declaration | Its full name |
|---|---|
| A class, interface, trait or enum | `App\Money` |
| A method | `App\Money::parse()` |

Names ignore case, as PHP's do. A malformed name, a leading backslash or an empty reason stops PHPStan with an error. Quote both sides: NEON reads the parentheses of a name and a comma in a reason as syntax.

An entry reaches only what it names. One for a class covers neither its methods nor its subclasses. One for a method is by the class that declares it, and holds wherever a subclass inherits it. A function, a property, a constant, a file, a namespace and a package can't be exempted.

An `OwnTests` entry holds only in the tests of the project that declares the name, which its `composer.json` tells: the declaration is in a directory of `autoload.psr-4`, and the report is in a directory of `autoload-dev.psr-4`. A directory in both counts as code, and so does a trait outside the tests that a test uses. Everywhere else the rule reports as if there were no entry.

## Approved code

Some rules keep something out of all code but one class, such as a rule against reading the clock, which only the adapter behind a `Clock` port may do. `ApprovedCode` lists the methods whose own code may do it:

```neon
parameters:
    noExample:
        approvedCode:
            'App\SystemClock::now()':
                reason: "the one place that reads the clock"
                hash: 'b5bb9d8014a0f9b1d61e21e796d78dccdf1352f23cd32812f4850b878ae4944c'
```

An entry names a method, never a class. It holds in that method's code, closures included, but not in a subclass's override, an anonymous class inside the method, or a trait's method.

The hash is of the code in the method's file, without comments and white space. An entry holds only while the file has that hash, so approving a method approves the code that was read, and not whatever the method says later. When the code changes, `OutdatedApprovedCodeRule` reports the class and gives the new hash. To get the first hash, add the entry with an empty one.

## Who can add an entry

The list is an argument of the rule, which the rule's package takes from a PHPStan parameter, and the preset that runs the rule sets the parameter. A rule built on this library must offer no other way to add an entry: no comment, attribute or tag. So the code being analysed, and whoever writes it, can't exempt itself; an entry is a commit to the preset's repository.

That holds as far as a project can't change the preset it runs, or give PHPStan settings of its own. While a preset is used from a local checkout, its files need protecting from whoever works on the project, who can also reach them through `vendor/`. Once it is published, the version a project's `composer.lock` pins is fixed, but a changed `composer.json` or task could still run other settings, as with any check.

## Using it in a rule

Take the list as an argument of the rule's constructor, and ask it before reporting:

```php
public function __construct(private OwnTests $exempt) {}

public function processNode(Node $node, Scope $scope): array
{
    // …
    if ($this->exempt->coversMethod($method, $scope)) {
        return [];
    }
    // …
}
```

In the package's `rules.neon`, declare the parameter, empty, and register the list, the rule and an `OutdatedOwnTestsRule`:

```neon
parameters:
    noExample:
        ownTests: []

parametersSchema:
    noExample: structure([
        ownTests: arrayOf(string(), string())
    ])

services:
    noExampleOwnTests:
        class: IanFlanagan\PhpstanExemptions\OwnTests
        arguments:
            reasons: %noExample.ownTests%
            projectDirectory: %currentWorkingDirectory%
        autowired: false
    -
        class: IanFlanagan\PhpstanRules\NoExample\NoExampleRule
        arguments:
            exempt: @noExampleOwnTests
        tags:
            - phpstan.rules.rule
    -
        class: IanFlanagan\PhpstanExemptions\OutdatedOwnTestsRule
        arguments:
            exempt: @noExampleOwnTests
            parameter: noExample.ownTests
        tags:
            - phpstan.rules.rule
```

- **`coversClass()` and `coversMethod()`** take what the report is about, which each rule's README names, such as the method called.
- **`OutdatedOwnTestsRule`** reports an entry for a method its class no longer declares, on the class, as `exemptions.outdated`. An entry for a class that was renamed or removed isn't found; it exempts nothing.

PHPStan must run from the project's root, where its `composer.json` is.

A rule that takes a list of approved code asks `$this->exempt->covers($scope)`, and its `rules.neon` registers the list the same way:

```neon
parameters:
    noExample:
        approvedCode: []

parametersSchema:
    noExample: structure([
        approvedCode: arrayOf(structure([reason: string(), hash: string()]), string())
    ])

services:
    noExampleApprovedCode:
        class: IanFlanagan\PhpstanExemptions\ApprovedCode
        arguments:
            approvals: %noExample.approvedCode%
        autowired: false
    -
        class: IanFlanagan\PhpstanExemptions\OutdatedApprovedCodeRule
        arguments:
            exempt: @noExampleApprovedCode
            parameter: noExample.approvedCode
        tags:
            - phpstan.rules.rule
```

Give a rule the argument when it first needs an entry, not before.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # Pint, PHPStan and PHPUnit, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with Pint, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

## License

MIT
