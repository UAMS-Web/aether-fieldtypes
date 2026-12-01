# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-10-14: Started from the add-on template (repository setup)

**Decision.** This repository started from `UAMS-Web/statamic-addon-template`. It carries no synced files (`.agents/`, `.claude/`, `.cursor/`) and no `LICENSE`, and `composer.json` has no `license` field.

**Why.** The shared rules and skills reach a repository by onboarding it to the sync in `UAMS-Web/uams-claude-skills`, not by copying a snapshot that goes stale. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Snapshotting the synced files into the template: every new add-on would begin with a stale copy that conflicts with its first sync pull request. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/uams-statamic#261`.

## 2026-11-23: The add-on ships the GPS address-search endpoint, and the egress guard is a host-bound seam (#49)

**Decision.** The add-on provides the `gps/nominatim-search` Control Panel route, its controller and the `maps.nominatim` settings. The controller fetches through a contract resolved from the container; a host binds its own egress guard, and a host that binds nothing gets a conservative default that allows only `http` and `https` to the one configured endpoint host and refuses loopback, private and link-local addresses.

**Why.** The endpoint serves only the add-on's own fieldtype, so a host should not have to rebuild it. The guard is security code shared by nine site classes and must keep one owner. Editor input only reaches the query string, so the guard defends against a misconfigured endpoint setting, which a narrow default and a host-bound guard cover. A later shared guard package drops in behind the same contract.

**Rejected.** Documenting the endpoint as a host contract: the address-search box fails silently on a host that enables it and every host rebuilds the controller. Shipping the controller with a copy of the 800-line site guard: two copies of a security class drift apart.

**Companion.** `UAMS-Web/aether-fieldtypes#49`.

## 2026-12-01: The weekly full mutation pass is sharded over the files `mutate-paths` selects (#159)

**Decision.** The scheduled full mutation pass runs as six shards (`mutate-shards: 6`). The chain's shard plan lists files through `mutate-paths`, so the pass covers the classes already held to 100% and leaves out the ones excluded while they are hardened. Each excluded class joins the pass when its hardening ticket deletes its line.

**Why.** As one job, the pass could not finish: run 46373924699 created 10063 mutants and was cancelled at 180 minutes with 6973 run. The weekly pass exists to catch decay in code a pull request already holds to 100%, and a survivor in an excluded class is already the subject of its hardening ticket.

**Rejected.** A separate full-pass path list in `UAMS-Web/uams-ci-workflows`, so the shards cover all of `src`: it puts a chain change and a pin move in front of a pass that cannot run today, and it mixes known survivors with regressions. One job with `mutate-full-timeout-minutes: 360`: the pass was 69% done at 172 minutes with its slowest file unfinished, so it may only move the cancellation. The shared coverage run chosen in `UAMS-Web/uams-statamic#1255`: each shard here spends about 7 minutes before mutating, against the 9,755-second suite run it was built to avoid.

**Companion.** `UAMS-Web/aether-fieldtypes#159`.
