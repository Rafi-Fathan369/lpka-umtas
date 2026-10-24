# Prestasi Mahasiswa — internal points & academic-year leaderboard

> Lanjutan 23 Oktober 2026: [perbaikan poin dan soft delete/pemulihan](PRESTASI_SCORING_RECOVERY.md) menambahkan diagnosis konfigurasi nyata, backfill awal setelah konfirmasi, hak hapus Admin/PMB serta pengaturan tiga langkah. Ekspektasi hitung ulang manual untuk penerapan kebijakan pertama di bawah adalah catatan baseline historis.

> The later [PMB/homepage public leaderboard extension](PUBLIC_ACHIEVEMENTS_LEADERBOARD.md) adds a sanitized guest projection on existing public routes and a distinct public-identity approval. Internal student publication alone still does not authorize named public disclosure. Earlier internal-only statements and command results below describe that implementation's baseline.

This continues the existing register on `qa/v1`. The starting tree already contained the uncommitted Proposal/LPJ retirement: 147 tracked changes and two new files. Those changes are preserved. No commit, push, merge, dependency, role, permission, user, external service or unrelated business workflow is changed.

This document supersedes the PMB-only verification, owner-only team reads, calendar-only staff analytics and absence of scoring/periods described in the historical `PRESTASI_MANDIRI.md`. Its private evidence storage and four-stage form are reused.

## Audit and corrections

Already correct: student/admin entry, unregistered historical participants, certificate file-or-HTTPS-URL requirement, advisers, private MIME/signature/size-checked evidence, immutable versions and SHA-256 downloads, histories, normalized NIMs, entry-token retries, grouped statistics and safe streamed XLSX.

Corrected gaps:

- Admin was denied verification. Either authorized Super Admin **or** active PMB now verifies once. No second approval or head ACC is required. KWI/KAL, mixed, inactive and unverified actors remain denied.
- Correction notes had no searchable marker. `correction_required` represents Perlu Perbaikan within compatible PENDING status. Notes advance the revision; a stale retry cannot duplicate them. Saving corrected content clears the marker and retains the before-edit snapshot.
- Admin/PMB can reopen verified content with a reason. Earlier decisions remain immutable; eligible points disappear immediately until reverified. Archive/restore remains administrative and retains bytes/history.
- Team access now uses an explicit staff-confirmed account link and matching NIM. A NIM match alone never grants access. Linked teammates can read; only the owner/Admin can edit pending content. Historical participants without accounts remain valid without fake users.
- `award_subtype` preserves actual appreciation awards, including Juara Umum, separately from the shared scoring category. Old null values remain readable; new/edited appreciation entries require the actual award.
- Verification rechecks mandatory certificate availability and safe URLs, including legacy records.
- Validation and a database unique constraint prevent duplicate credit to one account within an event, including after NIM correction.
- Table edit visibility no longer repeats role queries per row; server mutation authorization remains unchanged. A query-growth regression compares one and twenty records.
- Date comparisons explicitly handle SQLite datetime strings and MySQL DATE values. Inclusive academic-year boundaries, date filtering, recalculation and duplicate detection are tested.
- Empty academic-year charts safely render without calling `max(1)` with an empty value spread.

## Additive schema

Migration: `2026_10_22_000005_extend_achievement_periods_and_points.php`. Existing migrations are untouched.

| Table | Purpose |
| --- | --- |
| `achievement_point_policies` | Immutable activated versions; draft revisions, effective date, explicit group method and creator/activation attribution. |
| `achievement_point_rules` | Unique configurable level/rank cells: 8 ranks × 4 levels. |
| `achievement_academic_years` | Institution-defined dates, active/closed flags, privacy/publication, policy reference, score generation and updater. |
| `achievement_scores` | Immutable per-member identity/program and score snapshots, content revision, year/policy/generation, integer hundredths of a point. |
| `achievement_setting_histories` | Immutable actor, event, reason, time and full configuration/rule snapshot. |

`achievements` gains nullable academic year, actual award, correction flag and updater. `achievement_participants` gains a nullable account link and unique `(achievement_id, user_id)`; multiple unlinked participants remain supported. Restrictive foreign keys retain records. A nullable generated unique key permits only one active year on MySQL/SQLite.

The migration activates no policy, inserts no period dates, assigns no identities and backfills no scores. Ordinary Eloquent updates/deletes of configuration/history/score rows are guarded; authorized settings actions use internal writes. Privileged SQL can bypass these guards.

All achievement/settings mutations serialize through a locked stable option identity, including overlap checks with no year rows yet. Actions reauthorize fresh locked actors/records. Transactions couple status, score snapshots, histories and safe audit; failures roll back together. Existing evidence cleanup/version retention is reused. No queue worker is required.

## Configuring internal points

As Super Admin, open **Prestasi → Poin & Tahun Ajaran**:

1. Review the matrix, enter a name/effective date and save a draft with an explanation.
2. Explicitly choose FULL (full points for each member) or SPLIT (equal share among all participants). No institutional group rule is chosen silently.
3. Activate only after institutional approval. All 32 cells, group choice, non-future date, reason and confirmation are required. Active versions cannot be overwritten; copy to a new draft for changes.
4. Assign an activated version to an actual academic year. Activation alone never recalculates historical scores.

The proposed values supplied by the user are **internal LPKA points, not official SIMKATMAWA scores**:

| Capaian | Kota | Provinsi | Nasional | Internasional |
| --- | ---: | ---: | ---: | ---: |
| Juara I | 100 | 200 | 300 | 400 |
| Juara II | 80 | 160 | 240 | 320 |
| Juara III | 60 | 120 | 180 | 240 |
| Harapan I | 40 | 80 | 120 | 160 |
| Harapan II | 30 | 60 | 90 | 120 |
| Harapan III | 20 | 40 | 60 | 80 |
| Apresiasi / Penghargaan Tambahan / Juara Umum | 10 | 20 | 30 | 40 |
| Peserta | 5 | 10 | 15 | 20 |

Stable option codes keep Harapan I/II/III distinct. Actual award text is retained in details and exports. SPLIT uses every declared participant, including those without accounts; each share is rounded half-up to two decimals using integer arithmetic. 100/3 gives 33.33 each; 5/8 gives 0.63. Rounded totals can differ slightly from the base; there is no hidden remainder bonus. Real-event FULL/SPLIT previews are bounded to twenty rows and perform no writes.

`AchievementScoring::current()` is the shared source for eligible list/detail/export/leaderboard points: VERIFIED, nonarchived, no correction, matching content revision, assigned year, current policy/generation, and effective active policy. Reopened, archived or stale-generation snapshots never contribute. Snapshots remain retained.

## Academic years and historical scores

Enter the institution's actual name/start/end dates; the application assumes no August/January boundary and seeds no demonstration period. Inclusive ranges cannot overlap. Only one year is active; both semesters in that year form one leaderboard.

Assignment uses **activity date first, certificate date second**, never verification time or a year-only guess. Missing date/period records remain readable and show **Perlu tanggal / konfigurasi periode**, without eligible points. An assigned historical date range cannot silently move.

Closed periods do not receive new score snapshots through ordinary verification. **Preview & hitung ulang** explicitly applies a selected active policy to one period, including historical records whose dates qualify, with reason, confirmation and optimistic revision. It advances the generation while retaining old score rows and decisions. Changing policy after scores exist must use this action.

Creating a period after old verification does not backfill. Review historical dates/identity links, then explicitly recalculate. An unlinked verified participant must be reopened, explicitly linked and verified again before account ranking. This is not an automatic historical ownership migration.

## Authorization and privacy

| Actor | Input / edit | Verification | Points settings | Board / recap |
| --- | --- | --- | --- | --- |
| Mahasiswa | Own pending record; linked teams readable | No | No | Private own points/rank; general board only if published |
| Super Admin | Existing management, including historical input | Verify/correct/reopen with reason | Yes | All authorized periods; export |
| Kepala Bagian PMB | Reads; confirmed pending member linking | Same single verification/correction/reopen | No | All periods; recap/export |
| KWI/KAL | Denied | Denied | No | Denied |
| Kepala LPKA | Monitoring | No | No | Monitoring board/recap; export/report mutation remains Admin/PMB |

Existing capabilities, active verified accounts and single-role checks remain. PMB is resolved through its active division record and actual `division_id`. No new grant/seeder is needed.

Student publication is **off by default**. An Admin explicitly allows each year and chooses pseudonymous aliases (default) or institution-approved names. An unpublished board still permits a student's private own score/rank. Student board HTML/JSON contains only approved identity/alias, rank, event count and points: no NIM, contact, account ID, proof, private path or detail link. No unauthenticated leaderboard route exists.

Ranking includes only explicitly linked active verified single-role student accounts. Unregistered participants remain in event/unique-NIM statistics and retained score snapshots, without fake accounts. Disabled/deleted/mixed-role accounts are excluded. SQL `RANK()` sorts integer totals descending; equal totals have the same rank (1, 2, 2, 4). Stable display ordering adds no points. Pages contain twenty rows. Staff can filter year/program; program-filtered ranks describe that scope, while private personal rank remains overall for the selected year. No fictional rank movement is shown.

## Dashboard, form, statistics and export

- **Ringkasan Prestasi Saya** provides five personal metrics: event count, pending, verified, active-year points and rank, plus own history/charts. Advanced filters collapse. Other students' records stay out of the query.
- Admin's hero becomes **Kelola Prestasi Mahasiswa** with real counts, correction status, five pending entries and five board previews. PMB receives verification access; the head monitors. Existing unrelated service/administrative sections remain. Retired Proposal/LPJ functionality is not revived.
- Existing workspace tabs provide data, statistics, leaderboard, authorized recap, masters and Admin-only configuration. No main sidebar menu is added.
- Existing native SVG/CSS/JS charts show level/category/rank/program, verification and trends with tooltips/text values and reduced-motion support. Staff trends use academic years; students retain personal calendar-year history.
- One SQL source feeds list/statistics/export filters. A team counts once as an event; distinct normalized NIMs count participants. An event spanning programs counts once per participating program, so those groups may sum above the institution event count.
- New filters: academic year, correction and inclusive effective dates. Existing year/level/category/rank/status/program/participation/search/archive filters remain. Server pagination and eager loading remain.
- Advisory duplicate checks compare normalized competition, effective date, level/rank and overlapping NIMs. Students see only already-authorized matches. No automatic deletion, merge or rejection occurs; reviewers inspect warnings before verification.
- Four-stage forms retain input, confirmation summaries use actual field text nodes, server errors have accessible inline JS feedback plus aggregate server-rendered fallback. Mandatory certificate alternatives and private versions remain.
- The real XLSX export retains all filtered rows beyond page one, literal strings/leading-zero NIMs and formula protection. It adds certificate date, actual award, academic year and labelled internal points per member. Private links remain authorized detail routes. This prepares SIMKATMAWA data; it neither calls the ministry API nor certifies official scores/template acceptance.

## Safe development deployment

Verified pre-migration R6 generation outside Git:

`C:/Users/lenovo/.codex/backups/lpka-achievement-points-20261022/lpka-20261022T152205Z-b25ef2356d31`

It contains **72 tables / six physical upload domains**. SQL: **176,275 bytes**, SHA-256 `e6248cc630e829b0b8936a880f9884da391b58f0ec6f89abcdea70d2a4256fc6`. No active queue/scheduler writer was observed; R6 maintenance mode and before/after DB/file comparisons verified consistency. No dump, private upload or credential enters Git.

The development guard confirmed `local`, loopback MySQL and actual database **lpka_umtas** before applying exactly this one pending migration. It ran successfully in **batch 30**; all **45 migrations** are Ran. Tables increased from **72 to 77**. No working-database reset, rollback or destructive migration was run.

Final preservation compared original-column raw row hashes and schemas against the backup: **67 historical/master tables retain their original data**, with only the two intended achievement table schemas extended. The audit prefix and old migration prefix are unchanged; exactly one migration row was added. All **27 physical files** retain the same inventory, size and SHA-256. The eight users, one active verified Super Admin, six services, eight requirements, twelve workflow steps, four roles and eighteen permissions remain. All five new tables and the existing achievement table are empty in development: no policy, dates, publication choice, test achievement or fake account was inserted.

Recovery follows Revision V1's existing R6 workflow. Configure the operator-owned `BACKUP_DESTINATION` to the parent backup directory and the existing absolute MySQL client paths, then use `php artisan lpka:backup-restore-check lpka-20261022T152205Z-b25ef2356d31 --database=lpka_restore_NEW_UNIQUE_NAME --quiesced`. This verifies the generation and restores into a **new isolated database**, comparing schema/data/files before any later additive migration rehearsal. Pause/drain writers before acknowledging `--quiesced`. Do not overwrite/reset the working DB for a rehearsal. This task verified the backup during creation and again before migration; it does not claim a new restore rehearsal.

## Verification

Initial focused run: **107 tests / 1,043 assertions, all passed**. Initial broad guarded MySQL regression: **521 tests / 3,596 assertions, all passed** on `lpka_umtas_testing`. Additional account uniqueness, mandatory certificate, closed-year, publication/pagination and query-growth checks were added before final runs.

Final checks on 22 October 2026, Herd PHP 8.4 with a 512 MB child-test limit:

| Check | Final result |
| --- | --- |
| `php artisan test --compact -d memory_limit=512M` (unchanged default SQLite `:memory:`) | **PASS: 1,333 tests, 9,613 assertions, zero failures, 344.618 s.** Includes all remaining earlier-module regressions and the new identity/evidence/query-growth cases. |
| Guarded broad MySQL regression | **PASS: 521 tests, 3,596 assertions, 398.622 s.** |
| Guarded final MySQL achievement/dashboard/design suite after the final constraint/security changes | **PASS: 112 tests, 1,063 assertions, zero failures, 106.343 s.** |
| JavaScript `node --test` on all `tests/Frontend/*.mjs` files | **PASS: 67 tests**, zero failed/skipped; **13** achievement interaction cases. |
| `php vendor/bin/pint --test` | **PASS**. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | **PASS, zero errors**, no ignore/baseline additions. |
| `npm.cmd run build` | **PASS: native exit 0, 34 modules, 9.89 s.** Existing optional Fontaine/font timing notices are non-blocking. |
| `php artisan route:list --json` | **PASS: 252 routes, no duplicate names**, 13 achievement routes. Auth/verified/private headers, settings write throttling and export limiter confirmed. |
| Development `php artisan migrate:status` | **PASS: 45 Ran, zero Pending**; new migration in batch 30. |
| `git diff --check` and final status review | **PASS**. Branch `qa/v1`; no staged changes, commit, push or merge. |
| Old-column/audit/migration prefix and upload preservation | **PASS**, as detailed above. |

Laravel/MySQL tests ran sequentially to avoid fake-storage contention. Both configured and actual MySQL test targets were checked as **lpka_umtas_testing before RefreshDatabase**; no testing reset targeted the working DB. SQLite tests used a separate compiled-view directory. Build ran after the tests.

The first redirected PowerShell build log marked the existing font warning as a `NativeCommandError` even though assets were emitted. An explicit native-exit rerun confirmed **BUILD_EXIT_CODE=0**; no dependency/configuration change was made to suppress the notice. Early implementation failures were corrected and are not presented as final successful verification.

## Manual acceptance and remaining configuration

Browser inventory returned no connected apps/browsers. **Interactive desktop/mobile QA remains pending.** Rendered responses and JS tests do not replace visual acceptance.

- Institution: approve matrix/effective date/FULL or SPLIT; enter actual academic dates and active year; approve whether aliases/names may be published.
- Student: individual/team stages, confirmation/errors, certificate alternatives, corrections, verified lock, private old versions and five personal metrics on mobile.
- Admin/PMB: account search (name/NIM/program), historical unregistered identity, evidence, original award, single verification, reopen/reverify, safe member linking and duplicate review.
- Admin: edit/copy/activate policy, non-overlapping years, FULL/SPLIT preview, controlled recalculation, old snapshots and publication switch.
- Head: monitoring charts/board/recap without verification/settings/report mutation.
- Privacy: foreign record/file/settings/export denial; no NIM/contact/proof in published board HTML/JSON; test aliases and explicitly approved names.
- Layout/accessibility: long text, table/matrix scroll, graph labels/tooltips, keyboard focus, filters, pagination, member search and reduced motion.

Limitations: no official SIMKATMAWA certification/API, malware scan or external certificate URL availability check. Duplicate warnings are advisory. No automatic identity matching, fake users, live sample achievements, concurrent load/stress test or browser acceptance claim. Filesystem crash/orphan recovery retains the existing limitation. Institutional publication/group/date decisions require configuration rather than invented defaults.

## Task file inventory

Created (17):

- `app/Http/Requests/Achievements/AchievementSettingsRequest.php`.
- `app/Models/AchievementAcademicYear.php`, `AchievementPointPolicy.php`, `AchievementPointRule.php`, `AchievementScore.php`, `AchievementSettingHistory.php`.
- `app/Services/Achievements/AchievementScoring.php`, `AchievementSettings.php`, `AchievementLeaderboard.php`.
- `database/migrations/2026_10_22_000005_extend_achievement_periods_and_points.php`.
- `resources/views/achievements/dashboard.blade.php`, `leaderboard.blade.php`, `points.blade.php`, `settings.blade.php`, `settings-confirmation.blade.php`.
- `tests/Feature/Achievements/AchievementPointsTest.php` and this document.

Modified (27):

- `app/Actions/Achievements/SaveAchievementAction.php`, `TransitionAchievementAction.php`.
- `app/Http/Controllers/Achievements/AchievementController.php`, `app/Http/Controllers/DashboardController.php`.
- `app/Http/Requests/Achievements/AchievementIndexRequest.php`, `AchievementTransitionRequest.php`.
- `app/Models/Achievement.php`, `AchievementParticipant.php`; `app/Policies/AchievementPolicy.php`.
- `app/Services/Achievements/AchievementInput.php`, `AchievementQuery.php`, `AchievementExcel.php`; `app/Services/Users/UserRetention.php`.
- `routes/achievements.php`; `resources/css/achievements.css`; `resources/js/achievements.js`.
- `resources/views/achievements/index.blade.php`, `results.blade.php`, `analytics.blade.php`, `form.blade.php`, `show.blade.php`.
- `resources/views/dashboard.blade.php`, `resources/views/dashboards/premium.blade.php`, preserving previous retirement edits.
- `tests/Feature/Achievements/AchievementRegisterTest.php`, `tests/Feature/Design/DashboardDesignTest.php`, `tests/Frontend/AchievementsTest.mjs`.
- `docs/PRESTASI_MANDIRI.md` links this superseding document; earlier verification remains historical.

No seeder or existing file is deleted by this enhancement. The broader working tree still includes prior retirement deletions; do not attribute those to this enhancement.
