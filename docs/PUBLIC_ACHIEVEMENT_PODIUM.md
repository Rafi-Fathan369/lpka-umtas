# Public leaderboard podium and comparison scopes

This follow-up supersedes the PMB card/table presentation described in `PUBLIC_ACHIEVEMENTS_SHOWCASE.md`. It changes only the public PMB leaderboard, related queries/request validation, progressive filtering and tests. The homepage's compact Top 3 partial and styling are retained. No score formula, point rule, verification, input form, policy activation, academic-year assignment, internal dashboard, authentication or delete/recovery behavior is changed. No commit, push or merge is performed.

## Implemented presentation

The PMB section now uses a dimensional podium with original inline SVG trophy artwork and CSS pedestal depth. Desktop order is second/first/third, while document reading order remains first/second/third. The central winner has the tallest pedestal for distinct ranks. Tied participants keep the same actual rank, metal and pedestal height; no fictional second or third place is assigned. One participant is centered in one proportional podium; two receive a balanced two-podium layout. Mobile shows logical rank order with trophy, readable identity/points and compact pedestal. Names wrap; no artificial names, scores, avatars or mascot artwork are added.

Filters precede the podium. Four real statistics carry a selected-scope label. The table contains participants after the first three showcase entries, without repeating them. Its 20-row pagination counts only these remaining entries, preserves the academic year and comparison scope, and retains global ranks, including ties. An empty later page has an honest empty state. The title is `Leaderboard Mahasiswa`; the existing display formatter keeps year labels and point numbers concise.

Program/year selection replaces only the public leaderboard section through the existing GET route. The native GET form remains usable without JavaScript. Program selection is required when that scope is selected; changing academic year resets the previous program scope to university so a stale cohort cannot be silently reused. Failed enhanced requests fall back to native navigation; stale responses cannot replace a newer selection. Keyboard focus, no-store fetching and reduced-motion handling remain. No additional frontend dependency is installed.

## Academic data audit and safe fallback

A guarded read-only audit of local `lpka_umtas` found:

- No faculty/program master tables and zero faculty/program foreign keys.
- `users.study_program` and `users.faculty` are free-text profile fields; one local account currently has both populated.
- Historical verified participants and score records contain program text, but no faculty relation.

**Faculty ranking is unavailable.** Its option is disabled with a short explanation, and direct faculty-filter requests fail validation. A profile's faculty string is not treated as an authoritative university master, and no faculty is inferred from a program name. A separately approved master and authoritative student/program/faculty mapping are required before faculty ranking can be implemented safely. No schema, master or fictional mapping is created in this task.

**Program ranking uses actual existing program values** from eligible published participant totals. Registered participants use their current account program; historical participants use the verified identity already selected by the existing public query. Filtering happens after each person's full point total is accumulated and before `RANK()` is calculated. Moving programs does not discard awards earned under an earlier score-program label. The selected cohort's event statistics count distinct eligible verified events once, including group events, and its student statistic counts compared participants. University statistics retain the earlier definition of verified events and unique participants within the year.

Program filter choices and requests are available only when public name/program publication is authorized for the selected period. Otherwise, displaying cohort membership could reveal the program of an anonymous participant, especially with only one student. The anonymous university ranking remains available. NIM, phone, email, evidence URLs, private files, user IDs and raw historical identifiers never enter the public row projection. Public identity settings themselves are unchanged and were not enabled on live data.

Free-text program labels are not an official normalized program registry. Naming variants require authorized data correction or a future approved master, not guessed consolidation in this filter.

## Posisi Saya

Only an active, verified, exclusively mahasiswa account with existing achievement access receives the personal panel. The viewer comes from the authenticated request, is reloaded before authorization and cannot be replaced by a query-string user ID. Staff and guests receive no panel. The selected public cohort is ranked first, then the viewer's row is selected, preserving the correct cohort rank and score for the requested year. The projection contains only the viewer's rank and score; a student without a matching eligible row gets a neutral no-points message.

Hidden public years do not expose personal data. PMB responses remain private/no-store, and the homepage remains impersonal. Internal own-account ranking and publication settings are unchanged.

## Verification

Final verification on 24 October 2026 used Herd PHP 8.4. Database tests used isolated SQLite/MySQL configurations and ran sequentially; no reset targeted working data. The new feature file adds eight cases, including both group-point policies; two JavaScript interaction cases were added.

| Check | Final result |
| --- | --- |
| SQLite: all Achievements/PublicWebsite tests and PublicPagesDesignTest | PASS: 291 tests, 2,503 assertions, 54.804 seconds. |
| Guarded MySQL `lpka_umtas_testing`: public podium/showcase, points, simple settings and recovery | PASS: 101 tests, 926 assertions, 108.807 seconds. |
| All frontend JavaScript tests | PASS: 85 tests, zero failed/skipped. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors; no ignores or baseline added. |
| `npm.cmd run build` | PASS: 36 modules, 4.68 seconds. Existing optional Fontaine/plugin timing notices are non-blocking. |
| PMB live local HTTP response | HTTP 200; one actual participant receives a dimensional podium and original trophy; guest receives no personal panel; faculty option is disabled; response is private/no-store. |
| Working-data preservation | All 17 audited achievement/account/role/service/workflow tables match their before/after row counts and SHA-256 hashes. Public identity remains ALIAS; no record or policy value changed. |
| `git diff --check` and source hygiene | PASS after documentation completion. Existing unrelated dirty-tree changes/deletions are preserved. |

The first SQLite run passed 287/291; four older recovery assertions accessed the first public table row, which is now intentionally displayed in the podium. Those assertions now read the same score from the podium. Deletion regressions additionally assert an empty podium and zero compared participants. The final rerun passed; no business assertion was removed or test skipped.

The two database totals overlap and are not a count of distinct tests. The full Laravel suite was not rerun for this scoped public leaderboard change. The related Laravel regressions and all JavaScript tests passed.

## Remaining manual checks

The request refers to a leaderboard screenshot, but no screenshot was attached to this message. Composition follows the supplied written specification. No external mascot or artwork was copied. Browser inventory returned no available apps/browsers, so desktop/device visual QA remains pending.

Review 360/390/768/1280 px layouts, long names, one/two/three participants, ties, anonymous/named publication, year and program selection, table pagination, keyboard focus, JavaScript-disabled forms, reduced motion, and own-rank panel isolation using controlled test data. Confirm the original university reference artwork if exact visual matching is required.

## File inventory

Created:

- `resources/views/public/achievements/podium-stage.blade.php`
- `resources/views/public/achievements/trophy.blade.php`
- `resources/css/public-achievement-podium.css`
- `tests/Feature/PublicWebsite/PublicAchievementPodiumTest.php`
- `docs/PUBLIC_ACHIEVEMENT_PODIUM.md`

Modified existing working-tree files:

- `app/Services/Achievements/AchievementLeaderboard.php`
- `app/Services/PublicWebsite/PublicSiteQuery.php`
- `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`
- `app/Http/Requests/PublicWebsite/PublicAchievementRequest.php`
- `resources/views/public/achievements/leaderboard.blade.php`
- `resources/css/app.css`
- `resources/js/public-achievements.js`
- `tests/Feature/PublicWebsite/PublicAchievementsTest.php`
- `tests/Feature/Achievements/LeaderboardSettingsTest.php`
- `tests/Feature/Achievements/AchievementRecoveryTest.php`
- `tests/Frontend/PublicAchievementsTest.mjs`

Existing pagination assertions were adjusted to verify that the table starts after the showcased three, including pages beyond the first; identity/privacy assertions are retained. Migrations, seeders, permissions, dependencies and live-data updates added: none.
