# Public division pages and simplified university leaderboard

This refinement supersedes the public comparison filters in `PUBLIC_ACHIEVEMENT_PODIUM.md`. Scope is the public PMB/KWI/KAL presentation and PMB achievement leaderboard. Homepage content/layout, achievement scoring, verification, period assignment, internal ranking filters, authentication, service workflows and private documents are retained. No commit, push or merge is performed.

## Division presentation

Each active division retains its CMS name, description, duties, managers, services and existing section anchors. The hero now uses a full-width photo with a navy overlay, white editorial heading, gold primary CTA and compact secondary CTA. The hero prefers the division's valid CMS image; when absent or invalid, it reuses the valid institutional homepage hero through the existing public image route. If neither exists, a restrained institutional pattern is displayed rather than a fictional photo or broken image. Stored references and original files are unchanged.

Hero descriptions are shortened for display; the complete description/duties remain available in the profile section. Breadcrumbs and a raised, horizontally scrollable navigation rail lead to the existing sections. Active-anchor handling now works for PMB, KWI and KAL. Section panels, typography, borders, spacing and light shadows use the homepage's navy/gold/neutral palette. CSS is scoped to division pages; news, agenda and ORMAWA data and their own pages are unchanged. Existing reduced-motion handling is retained.

A read-only local audit found no configured division photos, but a valid homepage hero. All three live division pages therefore reuse the existing institutional image without changing any CMS configuration. A dedicated photo can still be uploaded through each division's existing CMS controls.

## Public achievement layout and query

PMB displays the requested introduction, four real verified-achievement statistics, and `Leaderboard Mahasiswa Berprestasi`. **The only public filter is Tahun Ajaran.** The public query always compares university participants. Old `ranking_scope`, `study_program` and `faculty` URL parameters are ignored by validated request projection; they cannot narrow the ranking or change personal position. Form submissions and pagination serialize the selected year only, plus the pagination parameter when needed. There is no disabled faculty selector or technical cohort notice.

Unused public-only program ranking/statistics code and toolbar styling were removed. Existing internal `ranked($period, $program)` behavior remains unchanged; no new internal faculty/program module is introduced. No point weight, group rule, eligibility rule, verification, historical approval or academic date is changed.

The original SVG dimensional podium is preserved: one centered participant, two proportional entries, or desktop order 2–1–3 with logical mobile order. Ties retain their real rank/metal/height. The table starts after the three showcased participants and preserves pagination. Posisi Saya remains restricted to the actual eligible authenticated student and now consistently reports university position for the selected year. Guests and staff receive no personal panel.

## Identity publication

Names/programs continue to follow the existing per-year public identity setting; NIM, contact details, private evidence and internal account identifiers are never added. The user did not know the institutional consent basis, so this task does not grant a new publication permission.

The initial assumption that live identity was still ALIAS was corrected by a guarded read: the active year was already in NAME mode, with a prior actor-attributed `LEADERBOARD_SAVED` history dated 24 October 2026 at 08:02:10 WIB. This existing configuration is preserved. The implementation neither enables nor withdraws it. Tests cover both named and anonymous modes; no fictional identity is generated. The institution remains responsible for the basis behind its stored publication choice.

## Verification

Verification on 24 October 2026 used Herd PHP 8.4. Database suites used isolated SQLite/MySQL configurations, ran sequentially and did not reset the working database. Three CMS photo precedence/fallback cases were added for PMB/KWI/KAL, plus one long-description preservation case. Existing comparison tests now verify fixed university ranking and rejection of obsolete cohort effects; score, privacy, soft-delete, ties, pagination and own-position assertions remain.

| Check | Final result |
| --- | --- |
| SQLite: all Achievements/PublicWebsite cases and PublicPagesDesignTest | PASS: 294 tests, 2,562 assertions, 135.857 seconds. |
| Additional SQLite case after long-description refinement | PASS: 1 test, 5 assertions, 4.888 seconds. Together the two disjoint runs cover 295 cases and 2,567 assertions. |
| Guarded MySQL `lpka_umtas_testing`: podium/showcase, division pages, points/settings/recovery | PASS: 122 tests, 1,142 assertions, 161.860 seconds. |
| All frontend JavaScript tests | PASS: 84 tests, zero failed/skipped. Obsolete public cohort interactions were replaced with year-only serialization coverage. |
| `php vendor/bin/pint --test` | PASS; the added description test also passed its final scoped check. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors, no baseline or ignores added. |
| `npm.cmd run build` | PASS: 36 modules, 10.26 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. |
| Live local PMB/KWI/KAL HTTP checks | All HTTP 200; full-width photo hero uses the valid homepage image; no public scope/program filter; no guest personal-position panel. |
| Data preservation | All 19 audited tables retain identical row counts and SHA-256 hashes, including division/CMS settings, achievements, scores, accounts, roles, services and workflows. Existing NAME mode remains unchanged. |
| `git diff --check` and scoped hygiene | PASS after final documentation; no BOM/trailing whitespace in task files. |

SQLite/MySQL totals overlap and must not be combined as distinct test counts. No test was disabled or skipped. The entire Laravel suite was not rerun for this scoped change.

## Manual review

Browser inventory returned no available apps or browsers, so interactive desktop/device visual verification remains pending. HTTP/feature checks do not replace it. Review 360/390/768/1280 px hero crops, overlay contrast, long headings, navigation rail scrolling, CTA/deep-link destinations, section spacing, podium counts/ties, table pagination, year changes, own-position isolation, keyboard navigation and reduced motion. Use approved CMS photographs and isolated fixtures for additional data; no dummy live participants were inserted.

## File inventory

Created:

- `resources/css/public-division-editorial.css`
- `docs/PUBLIC_DIVISIONS_REFINEMENT.md`

Modified existing working-tree files:

- `app/Services/Achievements/AchievementLeaderboard.php`
- `app/Http/Requests/PublicWebsite/PublicAchievementRequest.php`
- `app/Services/PublicWebsite/PublicSiteQuery.php`
- `resources/views/public/division.blade.php`
- `resources/views/public/achievements/leaderboard.blade.php`
- `resources/css/app.css`
- `resources/css/public-achievement-podium.css`
- `resources/js/public-achievements.js`
- `resources/js/public-divisions.js`
- `tests/Feature/PublicWebsite/DivisionPagesTest.php`
- `tests/Feature/PublicWebsite/PublicAchievementPodiumTest.php`
- `tests/Frontend/PublicAchievementsTest.mjs`

Migrations, seeders, permissions and dependencies added: none. Existing unrelated working-tree changes/deletions remain intact.
