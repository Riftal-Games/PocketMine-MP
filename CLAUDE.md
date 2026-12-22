# pmmp-core

The RiftalGames server fork of PocketMine-MP. It exists for one reason: to speak the current Minecraft Bedrock protocol. LGPL-3.0.

The parent workspace's [CLAUDE.md](../CLAUDE.md) holds what every repository shares: the hard rules, who decides, git, comments, this PC, how to talk to Nasir. This file adds what is specific here.

**This repository is public**, as `Riftal-Games/PocketMine-MP` on GitHub. No addresses, local paths, account names, player details or secrets in any file, commit or pull request. CI runs on our own machine, so never approve a workflow run for an outsider's pull request: it would run their code there.

## The only rule that matters

**No game logic, ever.** Ranks, mines, riots, economy, gangs and plots live in plugins, in `riftal-game`. If you are about to write a feature here, you are in the wrong repository. Once the core carries gameplay, an upstream update that should take hours takes weeks.

The server also never creates items. Nothing here may change what a block drops or add a way to get an item.

## Keep the difference small

Every change must help ship the next protocol version, or fix a boot or a join. No tidy-ups, refactors, style fixes, or vanilla features that no design mechanic needs.

Today the only file under `src/` that differs from upstream is `VersionInfo.php`. The rest of our difference is CI, the Docker image, three documents and these instructions. Run `/diff-audit` before `riftal-infra` pins a new core commit.

- `src/`, `generated/` and `resources/` change by merging upstream, not by hand. In a session opened in the parent workspace, deny rules on the Edit tool in its `.claude/settings.json` refuse a hand edit to all three. Nothing refuses it in a session opened here, so keep the rule yourself. A protocol fix that cannot wait for upstream needs `steward` first.
- `generated/` is the output of `composer update-codegen`. Never write it by hand; CI regenerates it and compares.
- If a plugin truly cannot do something, the answer is the smallest possible event or hook here, never the feature. Ask `steward`.

## Where it stands

- Our version: **PocketMine 5.53.0, Bedrock 1.26.70, protocol 2259.** One protocol version at a time, no compatibility layer.
- The Bedrock libraries (`axolotl-pm/bedrock-protocol` 65.0.0 and its siblings) come from Packagist, exactly as upstream's `composer.json` and `composer.lock` resolve them.
- `deps/pmmp-updater` is still recorded as a submodule. No build or test reads it.
- To confirm the number, read `CURRENT_PROTOCOL` in `vendor/axolotl-pm/bedrock-protocol/src/ProtocolInfo.php` after `composer install`. CI pins it in `.github/workflows/reachable-smoke.sh` as `EXPECTED_PROTOCOL`, so it never changes unnoticed.
- The same protocol number does not mean the same blocks and items. Those come from `bedrock-data` and the upgrade schemas, which move with it.

## Remotes and branches

| Remote | Points at | Use |
|---|---|---|
| `origin` | `Riftal-Games/PocketMine-MP` | Our fork |
| `upstream` | `axolotl-pm/PocketMine-MP` | The living continuation of PMMP. New versions come from its `stable` |
| `pmmp` | `pmmp/PocketMine-MP` (archived) | The last original release, 5.44.3 |

A new clone has only `origin`; add the other two for an update or an audit.

| Branch | Role |
|---|---|
| `riftal` | Our mainline, and the pull request base |
| `bedrock-<version>` | A protocol update, cut from `riftal` |
| `core/<issue>-<slug>` | Everything else |

An upstream update is **merged with a merge commit**, never rebased or squashed: squashing loses the shared history, and the next update then conflicts with itself. Our own changes are squashed like everywhere else.

## Build and test

Everything runs in containers. Nothing is installed on Windows.

- `git submodule update --init build/php` first. A fresh clone leaves it empty and the image build then fails at once. It points at `axolotl-pm/PHP-Binaries`; leave the pin where upstream has it.
- `docker/Dockerfile` has three stages: compile PHP with the extensions the server needs, build the phar, slim runtime. Do not merge them: the PHP stage takes 20 to 40 minutes and is reused only while it stands alone. System PHP lacks the extensions and never works.
- The build needs `GIT_HASH`. The full command is in `riftal-infra`'s `/dev-stack`.
- Every stage starts from `ubuntu:24.04` pinned by digest, and CI checks that. `tini` is process 1 because a crashed PHP as process 1 never exits.
- `vendor/bin/phpstan analyze` and `vendor/bin/phpunit tests/phpunit` run in CI on every supported PHP version. In a local container, use the image's own PHP.
- CI also builds the image, boots it, loads a plugin, replaces the container and pings it. Its scripts each have a `*.selftest.sh` that shows they can fail: change both together.
- `docs/**` links are checked, and a line number into another document fails.
- Clients join over NetherNet, which needs the `webrtc` extension. Without it the server still starts and answers pings on RakNet, so a check guards it (`check-nethernet-available.sh`).
- Before a version ships, a real client on that version joins, walks outdoors by day, and breaks and places a block. A ping proves none of that.

`git config core.filemode false` stops Windows from showing shell scripts as changed. A new script then needs `git update-index --chmod=+x <file>`.

## Skills

- `/protocol-update` for this repository's part of a new Bedrock version. The parent's `/bedrock-update` runs the whole job.
- `/diff-audit` to check that only protocol, build and CI differ from upstream
