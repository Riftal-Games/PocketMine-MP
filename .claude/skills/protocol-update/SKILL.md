---
name: protocol-update
description: The core's part of a new Minecraft Bedrock version - merge upstream's release, keep our files, move the expected protocol number and prove it with a real client. Use when the core has to speak a new Bedrock version.
when_to_use: A new Bedrock version is out or announced and the core has to follow, or the parent's /bedrock-update reaches its core step.
---

# Protocol update: the core

The parent's `/bedrock-update` runs the whole job: measuring the gap, telling players, this step, shipping. Here you change only the core.

## 1. Choose the source

```bash
git fetch upstream
git log --oneline origin/riftal..upstream/stable
```

- **Upstream has released the version on `stable`:** merge it. That is how 1.26.70 came in (Nasir, 2026-12-11).
- **It has not:** ask `steward` whether to wait or to build the version in `pmmp-updater`. Nasir has not settled one route for later versions. The core reads its packages from Packagist now, so that route also needs its own plan for getting `pmmp-updater`'s packages into this build. The `deps/pmmp-updater` submodule does nothing by itself.

Name the source in the pull request.

## 2. Merge

On a branch `bedrock-<version>`, cut from `riftal`:

```bash
git merge upstream/stable
```

Merge upstream's release, not a random later commit: `src/VersionInfo.php` should name the version, with `IS_DEVELOPMENT_BUILD` false. Never rebase.

In a conflict:

- `src/`, `generated/`, `resources/`, `composer.json`, `composer.lock`, `build/php`: take upstream's side whole.
- `.github/`, `docker/`, `docs/`, `CLAUDE.md`, `.claude/`: keep ours, then read what upstream changed there. A new PHP version, extension or build step is needed.
- A workflow upstream added: check what it triggers on, and that it belongs on our runners.

Then:

1. Move `EXPECTED_PROTOCOL` in `.github/workflows/reachable-smoke.sh` to the new number.
2. Update "Where it stands" in `CLAUDE.md`.
3. Run `/diff-audit` on the branch.

## 3. Prove it

- [ ] CI is green: PHPStan, PHPUnit, codegen, image build, boot, plugin load, container replacement, and the ping with the new number.
- [ ] Every `riftal-game` plugin passes its checks against the new core, and the server reaches `Done (` with all of them and no error line.
- [ ] The image under test is the one just built. 1.26.70 was once judged on an old image that still held 1.26.60's blocks. Check the image id.
- [ ] A real client on the new version joins and walks **outdoors by day**. Compare pictures with the old version: blocks, items, lighting. Wrong block data loads without an error and looks fine in a dark cell.
- [ ] It breaks and places a block, opens a menu, leaves, and comes back after a server restart with everything in place.
- [ ] A copy of an existing world, never the original, opens without upgrade errors.

## 4. Merge the pull request

Merge it with a merge commit, after a review and green CI at that head. The parent's `devtools/ops/merge.js` sees that the branch merges upstream and uses one; every other pull request here is squashed. Never before Mojang has released the version: our players would be locked out.

Then `riftal-infra` pins the new commit in `images/core-image.sha`, and `riftal-game` moves the core version its plugins are checked against. The live update belongs to `riftal-infra`'s `/deploy-release`. It ships alone, never together with gameplay, and has no way back once players have updated.

## Rules

A protocol change that tempts you to write a vanilla mechanic goes to the design plan first.
