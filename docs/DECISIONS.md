# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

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

## 2026-12-01: `Assets` file type and size settings validate through core's asset-aware rules (#125)

**Decision.** The `Assets` file type and size settings validate a selection through Statamic's asset-aware rules (`MimetypesRule`, `MimesRule`, `MaxRule`, `MinRule`). The `assets_by_file_type` scope class is added. `getAcceptAttribute()` is wired into the `files` partial. The `min_width` and `min_height` instructions say the dimensions come from stored asset metadata. `attach_to_email` stays as it is until a research ticket reports its intent.

**Why.** A selection is asset references rather than uploads, so the string rules `getValidationRules()` builds never ran against it, and core already ships the asset-aware equivalents. The scope handle is advertised by `preload()` with no class behind it, and `getAcceptAttribute()` had no caller. `attach_to_email` has no consumer in this repository, and the form plugins this add-on stands in for may define what it was meant to do.

**Rejected.** Removing or relabeling the file type and size settings: the settings promise validation, and a supported path exists. Dropping the `assets_by_file_type` handle: the Control Panel already advertises it. Removing `attach_to_email` now: its intent has not been researched, so removal could drop an intended feature.

**Companion.** `UAMS-Web/aether-fieldtypes#125`; follow-ups `#167`, `#168`, `#169`, `#170` and `#171`.

## 2026-12-01: `Date` gets a latest offset, `PartialDate` defaults follow the code, and `max` is exposed (#126)

**Decision.** `Date` gains a `latest_date_today_offset` field. The `PartialDate` Control Panel defaults for the three `required_parts_*` keys become the values the code falls back to (`year_month`, `year_month_day`, `month_day`). The `Input` trait stops flagging `max` as `internal`, after a browser pass over `Month`, `Week`, `Integer` and `Floatval`.

**Why.** The boundary engine already reads `latest_date_today_offset`, so the field completes the pair with the earliest offset. What the Control Panel shows must be what applies, and the code fallbacks are what a blueprint that never saved the key gets today. A maximum is a meaningful bound for the four fieldtypes.

**Rejected.** Making the engine stop reading `latest_date_today_offset`: it would silently drop a saved key. Aligning the code fallbacks to the Control Panel defaults: it would change the effective requirement for blueprints that never saved the keys. Flagging `min` as `internal` alongside `max`, or leaving the flags as they are: neither exposes the bound.

**Companion.** `UAMS-Web/aether-fieldtypes#126`; follow-ups `#172`, `#173` and `#174`.

## 2026-12-01: `pattern` is a server rule, numbers are cast, and four value-handling defects are fixed (#127)

**Decision.** The `pattern` option on `Password`, `Username` and `Phone` becomes a server-side full-match rule built as `^(?:...)$`. `Integer` and `Floatval` restore number casting. `Currency` reads `calculation_query === true` and `calculation_type === 'math'` for `calculation_decimals`. The `Hidden` default option type is `text`. The `va_station_id` input mask is anchored with `$`.

**Why.** A client-only `pattern` is bypassed by a direct POST on fields that validate credentials and phone numbers. Stored numbers should be numbers. The `Currency` condition compared a formula code string to `true`, so the branch could never run. A hidden field carries arbitrary values. An unanchored mask accepts a run of digits followed by anything.

**Rejected.** Documenting `pattern` as client-only: it leaves a bypass. Keeping the `Input` `process()` override that leaves numbers as strings. Keeping `calculation_formula` as a boolean toggle: the config defines a query and a type. Keeping the integer-typed `Hidden` default.

**Companion.** `UAMS-Web/aether-fieldtypes#127`; follow-ups `#175`, `#176`, `#177`, `#178` and `#179`.

## 2026-12-01: The form-settings package is a suggested dependency behind a `class_exists` guard, and two partial concerns are not defects (#128)

**Decision.** The package that provides `ConditionalLogicEvaluator` and `Country` is listed in `suggest`, and each use is guarded with `class_exists`. The `html` partial's unescaped output stays trusted, because its content is authored in the blueprint. The bare `required` attribute in the `files` partial is not a defect.

**Why.** A hard requirement would couple installation to a package this add-on does not own, while an unguarded use is a fatal error when the package is absent. Statamic's `attribute` modifier returns a bare ` required` for a boolean `true`, which is what every partial using the modifier emits, so `files.antlers.html` renders the same output by a hand-written conditional.

**Rejected.** Requiring the package: it forces the dependency on every install. Moving the two namespaces into this repository: it duplicates code another package owns. Sanitizing the `html` partial: the content is not submitted by form respondents. An idiom cleanup of the `files` partial: the rendered output is identical, so there is nothing to fix.

**Companion.** `UAMS-Web/aether-fieldtypes#128`; follow-up `#180`.

## 2026-12-03: `Assets` drops the `attach_to_email` setting (#171, #228)

**Decision.** The `attach_to_email` toggle is removed from the `Assets` fieldtype, along with its docs and wiki lines. Whether a form email attaches uploads stays with the email's own `attachments` setting, which applies to every `assets` and `files` field. This settles the open point the #125 entry left for research. `FormBlueprintContext`, which only `Assets` used and only for this toggle, is removed with it; `uams-web/aether-form-settings` keeps its own copy.

**Why.** Nothing reads the setting. Statamic's form email (`statamic/cms` `v6.43.2`, `src/Forms/Email.php`, `addAttachments()`) attaches every `assets` and `files` field when `attachments` is on and never reads a per-field setting. So the toggle claims to choose which uploads are attached and has no effect. #171 traced it to the port, where it mirrored Formidable Forms' per-file-field attach flag.

**Rejected.** Wiring it as a per-field filter: that would replace core's `addAttachments()`, and no consumer has asked for it. Relabeling it: a relabeled toggle still does nothing.

**Companion.** `UAMS-Web/aether-fieldtypes#228` (the removal); research in `#171`; the importer stops writing the key in `UAMS-Web/aether-wordpress-importer#658`.

## 2026-12-14: The weekly full mutation pass covers all of `src` (#296)

**Decision.** The weekly sharded pass mutates every file under `src`. This updates the #159 entry, which said the pass left out the classes excluded while they were hardened: `mutate-paths` is `src`, and no exclusion is left.

**Why.** The #159 entry described the path list at that time; the list in `ci.yml` is now `src` alone, so its sentence about excluded classes no longer describes the pass. The entry's other reasons hold: the six shards took between 11 and 90 minutes in the run read for #291, against a limit of 180.

**Rejected.** Editing the #159 entry in place: the log records decisions as they were made, and a later entry is how one changes.

**Companion.** `UAMS-Web/aether-fieldtypes#296`; the audit in `#291`.

## 2026-12-14: The `Pest` job runs on Windows as well as Linux, and on no macOS runner (#298, #301)

**Decision.** `ci.yml` passes `windows-jobs: 'pest'` to the shared chain, so the `Pest` job runs on Ubuntu and Windows. No other job gets a Windows leg, and no job a macOS one.

**Why.** `src/Ownership/OwnerMap.php` strips and compares paths with `DIRECTORY_SEPARATOR` and `realpath`, so a hard-coded `/` there would pass every Linux run. Windows is the only supported platform whose separator differs. No code in `src/` was found that only macOS would exercise. The job takes under a minute on Linux, and runner minutes are free in a public repository.

**Rejected.** Linux only: the separator handling goes untested where it differs. Windows and macOS (`all-platform-jobs: 'pest'`): a second extra job per run for a platform that behaves like Linux in every path this repository handles.

**Companion.** `UAMS-Web/aether-fieldtypes#298` (decided by the repository owner); built in `#301`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#302)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`. The README and the wiki's walkthrough state the same minimum.

**Why.** Decided by the repository owner for every repository. The locked `statamic/cms` is `v6.43.2` and is held on the 6.43 line, so only the `Compatibility (lowest statamic/cms)` job ran the older releases the old constraint allowed (it tested `v6.35.0`). With the floor at the locked version, that job now tests `v6.43.2` with its dependencies lowered.

**Rejected.** Keeping `^6.35`: it promises releases nothing tests.

**Companion.** `UAMS-Web/aether-fieldtypes#302`.

## 2026-12-30: A link to a section of a page is an entry with the fragment beside it (#400)

**Decision.** A Link field that points at an entry can also hold a fragment, a query or both, stored as `entry::<id>` followed by what was typed. The add-on's `Link` extends core's and keeps its handle, and replaces core's `entry` link type through `Link::extend()`.

**Why.** The link follows the page when its address changes, and needs no redirect. Keeping the `entry` handle leaves one entry option and the stored prefix other code reads.

**Rejected.** A full address: it does not follow the page and can point at another site. A path on the site: it breaks when the page's address changes. A separate link type: editors would see two entry options and a second stored prefix.

**Companion.** `UAMS-Web/aether-fieldtypes#400`.
