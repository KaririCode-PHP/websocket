# QD-V4110-COMPLIANCE: kariricode/websocket

Quality record of version 6.1.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`c6781687c`](https://github.com/KaririCode-PHP/websocket/commit/c6781687c6d858604f76603b59ce86aee4e330f7),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 96 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 228 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 70 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | websocket-messages: 3,428,102 opcache (-7.59%), 5,607,369 jit (-4.09%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 407 tests, 3,810 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 99.35% (611 of 615), domain 99.18% (486 of 490); branches: 94.48% (719 of 761), domain 93.69% (579 of 618) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 97%, 987 mutants, 21 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 31 tests, 1,609 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 130 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 71 run, 3 illustrative | pass |

## Reproduction

[CI run 52401145460](https://github.com/KaririCode-PHP/websocket/actions/runs/52401145460) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`c6781687c6d858604f76603b59ce86aee4e330f7`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | Two earlier reviews read the README, SECURITY.md, the changelog, ADR-004, ADR-007 and SPEC-001 against the code and measured the numbers they give; their corrections are in place. This review read every change since then, the whole README, SECURITY.md and the whole 6.1.0 section of the changelog: the version, the supported versions and the required kariricode/exception ^3.0 agree. It had the upgrade notes and the changelog name the new requirement and the versions of kariricode/http and kariricode/router that come with it, and the date of SPEC-001 corrected. |
| G3: a manual review for P0 issues | Accepted, no P0 | Earlier reviews tried broken frames and handshakes, slow and silent clients and failing handlers, and found no critical defect; the errors they found are corrected, each with a test. Since then no code under src/ has changed: in the comments of ten files the examples now build the key of the handshake, which was a literal, from its text. This review found no use of the exception classes that Exception 3.0 replaced, ran the fail-closed tests and the 85 exception tests with Exception 3.0.1, Http 6.3.0 and Router 6.0.3, and threw an exception of each of the 11 families from onOpen and from onMessage over a real socket: each answer and close code is the one in the README. On this revision it ran the complete test suite (407 tests) and the examples of the README and of the comments: all passed. |
| G4: the declared levels have evidence | Accepted | Earlier reviews checked the rows of the ASVS 5.0 level 1 map that claim most against the code and the tests they name, and had two of them corrected; neither the map nor the code has changed since. This review ran the 31 conformance tests, which check the ARFA 1.3 level 1 rules and the declarations in composer.json: all passed. |

This review did not run static analysis, mutation testing or the instruction benchmark. All measurements of slow clients were made over a loopback connection, and TLS in a loop of the application was not tried. The server has no time limit for the opening handshake or for a silent client and no limit for the number of clients, as the README says: a proxy or the application sets them. The size limits hold for each client, so choose them together with memory_limit. A handler keeps the parameter names of onClose().
