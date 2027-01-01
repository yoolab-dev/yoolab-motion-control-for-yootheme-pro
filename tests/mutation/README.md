# Mutation testing

The unit tests and the code have one author, so a green suite says little by itself. This check asks the other
question: **when the code is wrong, does a test fail?**

Pest changes one detail of the code at a time (a *mutant*: `>` becomes `>=`, a call is removed, a `return` comes too
early) and runs the tests that execute that line. A mutant no test notices *survived*: the suite would let that wrong
answer through. The **score** is the share of mutants that were noticed. Code that no test runs counts against it.

## Run it

```bash
composer mutate                                                            # everything, about 10 seconds on 8 threads
tests/mutation/run.sh --path=modules/motioncontrol/src/Header.php --min=0  # one class, while you write its tests
tests/mutation/run.sh --id=0d5e6da712b64a4b                                # one mutant again, by the id printed with it
```

It needs PHP with a coverage driver (pcov). Where PHP has none, the script starts itself again in a PHP 8.4 container
(`Dockerfile`, built on first use on top of the lab's WordPress image). The container gets a copy of the repo, no
network and no privileges: a mutant is this plugin with a fault put in, and one of them can write or delete files. CI
installs pcov itself (job *Mutation tests*) and needs no container.

Mutated: `modules/motioncontrol/src` (the core: which kinds of motion stop, where the button goes, its markup, the fields in
the customizer, what a fault leaves behind) and `modules/motioncontrol-wordpress/src/Updates.php` (the update notice). The
adapters are tested against the CMSs' own code by PHPStan and on real sites (`tests/e2e/`), not here; what the script does in
the page has its own tests (`tests/js/`, `tests/e2e/`). A new path goes into `paths` in `settings` **and** into `<source>` in
`phpunit.xml`; without the second, every mutant in it counts as not covered.

## The number

`min` in `settings` (beside `run.sh`) is the lowest score a run may have; below it the command fails. It only moves up:
raise it when the score has risen by a whole percent.

| Run | Mutants | Noticed | Survived | Not covered | Score |
|---|---|---|---|---|---|
| 2026-12-31, the tests as they were, with the shared tests of the update notice | 433 | 298 | 54 | 81 | 68.82 % |
| 2026-12-31, with tests for the two listeners, the button's markup, every position and the fault line in the log | 436 | 390 | 12 | 34 | 89.45 % |

What the survivors showed, now with their tests: nothing ran the two listeners that put the script into the page and the panel
into the customizer, and nothing noticed a button that lost its icon or its name.

## When the score falls

A change came in without a test that would notice it going wrong.

1. Read the list above the score: every survivor has its file and line, the change that was made, and an id.
2. For each one in the code you changed, write the test that fails with that change. Compare whole results (`toBe`):
   a look at one field lets output through that is wrong beside it.
3. A mutant that no input can tell from the code is *equivalent*. Add it to the list below, with the reason.
4. Never lower `min` to get a push through. If the score fell because code was removed, say so in the commit.

## Survivors that stay

**Not covered, 34.** All on lines PHP does not execute, constants: the positions in `Header` (20), the kinds of motion in
`Settings` (5), the attributes in `Runtime` (4), the icons in `Toggle` (3) and the size limit of the update file in `Updates`
(2). Tests compare them value by value or read them through the code that uses them; Pest reports a mutant there as not covered
whatever the tests do.

**Survived, 12.** Read one by one on 2026-12-31:

| Where | Mutants | Why no input can tell them apart, or whose they are |
|---|---|---|
| `Runtime::script()`, lines 22 and 23 | 4 | Two casts of a result that is always a text here, and the two replacements for a comment: the space or line end before a comment that stays or goes is taken out one line later |
| `Runtime::version()`, line 32 | 1 | A cast of a checksum that is a text for every file that can be read |
| `Settings::fromArray()`, line 41 | 1 | The early answer for a value that is no list. Without it each `??` finds nothing in it and gives the same defaults |
| `LoadHead::load()`, line 37 | 1 | `!== false` becomes `!== true`: a text is neither |
| `Header::addFields()`, line 76 | 1 | The second part of the list becomes the whole list; `+` keeps the first of two equal keys |
| `Header::placements()`, line 91 | 1 | "In two parts" becomes "in three": every accepted value has one colon |
| `Updates`, lines 50, 92 and 157 | 3 | A shared file with a shared test (the same in every Yoolab plugin; they change at the source, not here): two defaults that can never equal what they are compared with, and an `&&` after which `??` gives the same answer |

## Traps

- **Never pass `--processes`.** Pest hands it to the run of every mutant, PHPUnit refuses the unknown option, and a run
  that fails counts as a mutant noticed: 100 % of the covered code, meaning nothing. `--parallel` alone uses the CPUs
  the process may use.
- **Every test file must run alone.** `--parallel` gives each file its own process; a class or function defined in
  another test file is not there. Helpers shared by test files are in
  `tests/Support/`.
- **`composer mutate` has no time limit** (Composer stops other scripts after 300 seconds).
- Ids change with the path of the repo and with every edit of the file: they are good for one sitting.
