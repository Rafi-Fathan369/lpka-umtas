# Public achievement leaderboard — PMB & homepage

> [Pengaturan Leaderboard terpadu](LEADERBOARD_SETTINGS_SIMPLE.md) menambahkan switch publikasi publik tersendiri dan memperbaiki readiness tanggal WIB. Perilaku publikasi otomatis yang dijelaskan di bawah adalah baseline sebelum switch tersebut tersedia; perlindungan identitas tetap berlaku.

> Lanjutan: [perbaikan poin dan pemulihan Prestasi](PRESTASI_SCORING_RECOVERY.md) memastikan data terhapus langsung dikecualikan dari skor/statistik publik, menampilkan alasan kebijakan tertunda dan mempertahankan batas privasi proyeksi ini.

Implemented on `qa/v1`, continuing the existing dirty tree (Proposal/LPJ retirement and the internal achievement enhancement). Existing edits are preserved. Scope: a Prestasi Mahasiswa section in PMB, a Top 3 homepage highlight, and the minimum public-identity approval needed for that projection. No new achievement module, point formula, role, permission, dependency, navbar menu or production example data is introduced.

## Existing architecture and decisions

- Existing PMB navigation uses section anchors, not hidden JavaScript tab panels. The new **Prestasi Mahasiswa** link follows Layanan and targets `#division-achievements`. Other sections remain available without JavaScript. Hash navigation selects the correct active link on click and direct entry. PMB's navy/gold hero, profile/managers, services, organizations, news and agendas retain their existing markup/content.
- The current homepage has hero, greeting, news and calendar, with no Layanan Utama section. Top 3 is inserted **after the greeting and before news**, without restoring an unrelated service section or redesigning the page. The shared podium partial renders both locations.
- `AchievementLeaderboard::ranked()` and `AchievementScoring::current()` already implement eligibility, policy generations and SQL ranks. Both public views reuse them. Only the safe public statistics/projection and bounded presentation are added to the existing service.
- The existing `student_publication` and `identity_mode` authorize disclosure to authenticated students. They are **not** treated as consent to disclose names to the entire internet. A separate per-year public identity mode defaults to ALIAS.

## Routes and navigation

No new route/controller is created:

| Route | Public behavior |
| --- | --- |
| `GET /` (`home`) | Active-year Top 3, with year label and CTA to PMB. |
| `GET /bagian/{slug}` (`public.division`) for the active PMB division | Existing page plus statistics, podium, full leaderboard, year filter and explanation. |
| `/bagian/{actual-pmb-slug}#division-achievements` | Direct homepage destination with the achievement navigation item active after initialization. |
| `?academic_year_id={id}#division-achievements` | Select an actual database-defined academic year. |
| `?academic_year_id={id}&prestasi_page={page}#division-achievements` | Twenty-row server pagination, independent of the existing news `page` parameter. |

PMB is resolved by its existing division code and actual slug, never a fixed numeric ID or hardcoded slug. Other divisions do not display the section. If PMB is inactive/absent, its page stays unavailable and the homepage highlight is omitted to avoid a dead CTA. Private achievement/file/export/settings routes keep authentication, verified-email and policies; they are not opened to guests.

## Public data and ranking

`AchievementLeaderboard::forPublic()` returns only a safe period name/ID, year options, preparation state, publication state, aggregate statistics, podium rows and an optional sanitized paginator. Student rows contain exactly:

- Approved name or HMAC-derived pseudonym.
- Program, only when public identity disclosure is approved.
- Rank, integer point cents and count of verified achievements.

No user ID, NIM, email, phone, evidence URL, file path, filename, certificate, internal note, history payload or record-detail link is rendered. The public projection is identical for guests and logged-in staff. Public permission never changes internal points.

The ranking uses the existing current-score source: VERIFIED, nonarchived, no correction marker, current content revision/year/policy/generation, effective active policy, and explicitly linked active verified single-role student accounts. Admin **or** PMB verification is sufficient. Disabled/deleted/mixed-role/unlinked accounts do not enter ranking. Pending/reopened/archived records and stale snapshots do not contribute. No score is recalculated on a public GET.

The approved policy's configured values and FULL/SPLIT decision are reused. There is no public copy of the proposed scoring matrix. Appreciation/Juara Umum use their existing shared category. Poin internal LPKA is explicitly distinguished from official SIMKATMAWA scoring.

One configured academic year combines both semesters. Assignment already follows activity date, then certificate date, and never verification date. No period dates or example year names are hardcoded into public views. Homepage uses the configured active year; the full board can select historical years. Missing year/effective policy displays **Pemeringkatan sedang disiapkan.** An active policy without eligible scores displays a real empty state, with no fictional podium entries.

SQL `RANK()` preserves ties. The podium shows the first three rows under the same stable ordering as the full board, with their **actual** ranks. A tie can show two or three rank-1 entries; no fake rank 2/3 or bonus is invented. This is explained below the table.

Public statistics cover **verified, nonarchived, noncorrection records assigned to the selected year**. Teams count once as events; distinct normalized NIMs count participants. National/international totals use stable level codes. They may include unregistered participants while ranking requires explicit eligible account links. Missing selected year displays dashes rather than claiming a false zero. Verified statistics remain meaningful even if a point policy has not yet been activated.

## Public identity approval

Additive migration: `2026_10_23_000001_add_public_identity_mode_to_achievement_years.php` adds one `public_identity_mode` string to `achievement_academic_years`, default **ALIAS**. It does not modify historical scores, period dates, student publication, users or approvals.

As an authorized Super Admin, open **Prestasi → Poin & Tahun Ajaran → Edit periode**:

1. Keep **Alias · nama dan prodi disamarkan** until the institution has approved public identity disclosure.
2. To display names/programs, select the public NAME option and explicitly attest that the institution has approved the basis for publication. Supply the existing reason and authorized-change confirmation.
3. The action reauthorizes the fresh locked actor, checks optimistic revision and validation, and records the setting snapshot/actor/reason in the existing immutable configuration history and safe administrative audit.
4. Selecting ALIAS again withdraws named public display immediately without changing scores. Older clients omitting the new field preserve the current setting rather than silently resetting it.

This is an administrator attestation, not automatic proof of individual consent. LPKA remains responsible for approving its actual publication policy. ALIAS mode also withholds program to reduce reidentification; the column displays a dash. Existing internal student-name permission alone cannot enable public names. No public-name approval is activated in development by this task.

## UI, accessibility and performance

- Existing typography, navy and restrained gold remain; actual ranks 1/2/3 receive gold/silver/bronze accents. No fictional student photos, organizations, news, awards or statistics are added.
- Podium columns stack on mobile, long names wrap, PMB section links scroll horizontally, and the full table has a labelled keyboard-focusable horizontal region. Overflow stays within the table, not the whole page.
- Hover effects use 180–200 ms transitions only when reduced motion is not requested. The existing 240 ms division reveal includes the new section and retains its live reduced-motion cancellation behavior. Content never requires animation/JavaScript to become visible.
- The year filter is an ordinary GET form with a working submit button and direct fragment destination. It does not depend on a client-side data store or a new endpoint.
- Full ranking rows paginate in SQL. Page one reuses its first three rows for the podium; later pages query the global first three separately. Homepage runs one aggregate ranking query with `LIMIT 3`, without fetching the full board, all participants or any documents.
- No cache is introduced. Reopening, verification, archival, identity withdrawal and policy recalculation are reflected on the next request. Homepage/PMB responses use `Cache-Control: no-store` to avoid retained browser/shared page snapshots. Other public page behavior is preserved.

## Tests and verification

New feature coverage includes PMB anchors/hero/other sections, other-division isolation, guest access, correct homepage Top 3/CTA, verified statistics, both verifier roles, public privacy despite internal NAME permission, separate explicit public approval/withdrawal, FULL/SPLIT group scores, unique participant/event counts, both semesters and inclusive boundaries, certificate fallback/late verification, historical year filter, unapproved-policy empty state, live score changes/recalculation, ties, full server pagination/global podium, `LIMIT 3`, escaped long names/programs, ignored private filters, invalid period/page, inactive PMB, bounded query growth and no-store headers.

The existing homepage test now expects five sections in the requested order, retaining its catalogue/organization exclusions and inner-destination assertions. No test is skipped or deleted. Two JS cases cover direct hash activation, hash changes, default profile selection/cleanup and horizontal mobile tab scrolling without replacing the section's vertical deep-link position. Existing reduced-motion tests remain.

Final checks on 23 October 2026, using Herd PHP 8.4 and a 512 MB child test limit:

| Check | Result |
| --- | --- |
| Full `php artisan test --compact -d memory_limit=512M`, unchanged SQLite `:memory:` | **PASS: 1,346 tests, 9,741 assertions, zero failed, 315.244 s.** Includes the new public feature cases and all existing regressions. |
| Guarded isolated MySQL public/achievement/homepage suite | **PASS: 214 tests, 1,740 assertions, zero failed, 140.995 s.** Configured and actual database were checked as `lpka_umtas_testing` before RefreshDatabase. |
| All frontend `node --test tests/Frontend/*.mjs` files | **PASS: 69 tests**, zero failed/skipped; public division module has five cases. |
| `php vendor/bin/pint --test` | **PASS**. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | **PASS, zero errors**, no ignore/baseline additions. |
| `npm.cmd run build` | **PASS: native exit 0, 34 modules, 8.46 s.** Existing optional Fontaine and plugin timing notices are non-blocking. |
| `php artisan route:list --json` | **PASS: 252 routes, zero duplicate names; no route added or opened.** |
| Development `php artisan migrate:status` | **PASS: 46 Ran, zero Pending**; privacy migration in batch 31. |
| Actual Herd public HTTP smoke requests | **PASS: homepage and PMB return 200**, new section IDs are present, actual homepage CTA reaches PMB, and both responses contain `no-store`. This is server-response verification, not browser visual QA. |
| `git diff --check` / status and preservation | **PASS**; prior dirty files preserved, `qa/v1` remains at `1a2ffbe`, no staging/commit/push/merge. |

Laravel/MySQL tests ran sequentially with separate compiled-view directories, followed by frontend build. No test reset targeted working development. The initial focused run passed 111/112; its sole error was an overlong test-fixture participant name exceeding the existing 160-character input limit, corrected without weakening validation. Final successful results above supersede that initial run.

## Safe deployment and manual acceptance

Verified R6 pre-migration backup, outside Git:

`C:/Users/lenovo/.codex/backups/lpka-public-leaderboard-20261023/lpka-20261022T230051Z-7176dc587c4e`

It contains **77 tables / six upload domains**, SQL **187,183 bytes**, SHA-256 `626f8370c5789210d447a131c991ea859958523ef999c576e8b048f3a5372746`. No active queue/scheduler writer was observed; managed maintenance and before/after consistency checks completed and verified the generation. No private backup bytes enter Git. Restore uses the existing R6 guarded `lpka:backup-restore-check` into a new isolated database, with the operator setting the backup parent path and MySQL client paths; never reset the working database for a rehearsal.

Before migration, the guard confirmed `local`, loopback MySQL, configured and actual **lpka_umtas**, a valid verified generation and exactly one pending authorized migration. The additive column migrated in **batch 31**. Old-column raw hashes for **72 historical/master tables** remain identical; only `achievement_academic_years` has its intended schema extension. The old audit and migration prefixes match, exactly one migration row was appended, and all **27 uploaded files** retain their original inventories/size/SHA-256. Table count stays 77.

Existing data, including **one achievement, one academic year and its existing setting history**, were retained. Eight users, one active verified Admin, six services, eight requirements, twelve workflow steps, four roles and eighteen permissions remain. The existing year receives the default ALIAS mode; no public-name approval, scoring policy, fixture, achievement or fake account is inserted by this task. No destructive working migration/reset, point recalculation or new restore rehearsal is claimed.

Browser inventory returned no connected apps or browsers. **Manual desktop/mobile browser QA remains pending.** No screenshot/visual acceptance is claimed from feature responses alone.

Manual checklist:

- PMB hero unchanged; profile/service/achievement/organization links visible in the right order, direct fragment active, mobile nav scroll and keyboard focus usable.
- Year form, page-two links and global podium, long names and mobile table scroll; approved-name versus alias display.
- Homepage Top 3/year and correct CTA between greeting/news; no extra full ranking, photos or fictional placeholders.
- Institution approves academic dates, active point policy/group method and any public identity disclosure before named publication. Development currently has no activated point policy; the preparation state is intentional, despite the retained achievement/year.
- Reopen/reverify/archive/recalculate or withdraw public names, then reload both views. Inspect reduced-motion and hover/reveal behavior.

No official SIMKATMAWA score certification, new external reporting/API, per-student consent registry or concurrent load test is implemented. The existing institutional attestation is recorded; it does not establish legal consent by itself. No automatic commit/push/merge is performed.

## File inventory

Created:

- `app/Http/Requests/PublicWebsite/PublicAchievementRequest.php`.
- `database/migrations/2026_10_23_000001_add_public_identity_mode_to_achievement_years.php`.
- `resources/css/public-achievements.css`.
- `resources/views/public/achievements/podium.blade.php`, `leaderboard.blade.php`.
- `resources/views/public/home/achievements.blade.php`.
- `tests/Feature/PublicWebsite/PublicAchievementsTest.php` and this document.

Modified:

- `app/Services/Achievements/AchievementLeaderboard.php`, `AchievementSettings.php`; `app/Models/AchievementAcademicYear.php`.
- `app/Services/PublicWebsite/PublicSiteQuery.php`; `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`.
- `resources/views/achievements/settings.blade.php`, `resources/views/public/division.blade.php`, `resources/views/public/home.blade.php`.
- `resources/css/app.css`; `resources/js/app.js`, `resources/js/public-divisions.js`.
- `tests/Feature/PublicWebsite/FocusedHomepageTest.php`; `tests/Frontend/PublicDivisionsTest.mjs`.
- `docs/PRESTASI_POINTS_LEADERBOARD.md` links this public extension; prior internal-only verification remains historical.

No seeder, permission, role or existing route is added/deleted. Prior retirement/internal-achievement changes remain in the broader uncommitted diff and are not attributed to this public-only enhancement.
