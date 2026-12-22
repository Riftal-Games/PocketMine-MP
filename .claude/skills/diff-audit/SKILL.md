---
name: diff-audit
description: Compare this fork with upstream and flag anything that is not protocol, build or CI. Use after merging upstream, before riftal-infra pins a new core commit, and whenever the fork seems to have drifted.
when_to_use: An upstream merge is ready, a new core commit is about to be pinned for a release, or a merge produced more conflicts than expected.
---

# Diff audit

A small difference merges in minutes, and lets us leave `axolotl-pm` for another base if it stalls. A large one traps us.

## Run

```bash
git fetch upstream
git diff --stat upstream/stable...origin/riftal
git diff upstream/stable...origin/riftal -- src generated resources composer.json composer.lock
```

Three dots, so upstream's newer commits do not show up as ours. For a branch not merged yet, use it in place of `origin/riftal`. For the drift since the last original release, `git fetch pmmp` and compare with `pmmp/stable`.

## Expect

- **`src/`**: only `VersionInfo.php`, unless a protocol fix was ruled on.
- **`generated/`, `resources/`, `composer.json`, `composer.lock`**: nothing.
- **Everything else**: `.github/`, `docker/`, `docs/`, `tests/travis.sh`, the two submodule entries, `.gitignore`, `.gitattributes`, `CLAUDE.md` and `.claude/`. Most of the roughly 90 files are workflows and their self-tests, so the file count alone says nothing.

## Judge

Read the changed lines, not only the names. Game logic can hide in a config file.

| Kind | Verdict |
|---|---|
| Protocol: packets, block and item data, `WorldDataVersions.php` | Keep, if upstream does not have it yet. Once it does, take theirs |
| Build, image, CI and their tests | Keep |
| A fix for a boot or a join | Keep, and name the failure |
| Documents and instructions | Keep |
| Game logic, or anything that creates or changes items | Remove. It belongs in a `riftal-game` plugin |
| Refactors, renames, style, vanilla features no mechanic needs | Remove |

If you cannot say in one line why a file differs, it goes.

## Report

```
Upstream: <commit>  Ours: <commit>  Drift: <n> files, +<a>/-<b>
src, generated, resources, composer: <files, or none>
Flagged: <file>  <why>  <what to do>
```

Something flagged under `src/`, or game logic anywhere, blocks the release. Say which plugin it belongs in, and do not move it from here. If a plugin truly cannot do it, the core gets the smallest event or hook, after `steward` agrees.
