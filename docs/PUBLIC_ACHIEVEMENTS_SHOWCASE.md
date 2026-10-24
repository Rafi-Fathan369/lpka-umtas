# Public Prestasi showcase refinement

Scope: PMB's Prestasi Mahasiswa section, its existing homepage Top 3 partial, public identity projection, and the minimal identity control on Pengaturan Leaderboard. No new achievement module, route, dependency, schema, seeder, role or permission is introduced. Existing uncommitted work is preserved. No commit, push or merge is performed.

## Findings and data mapping

The hash-like public label came from `public_identity_mode = ALIAS`. It was a privacy setting, not a missing student relationship. A guarded, read-only audit of local MySQL `lpka_umtas` found one verified achievement, one linked participant, a complete account name/program, and 500 score cents (5 points). Public identity remains ALIAS. The stored academic-year name contains a repeated display prefix/semester description; its value and dates are preserved.

Registered participants retain the existing eligible-account query: active, verified, nondeleted, exclusively mahasiswa. Display identity comes from the actual account. Empty names use `Peserta Peringkat {rank}`; empty programs are labelled unavailable rather than invented. No individual publication-exception field exists in the current user/participant schema.

The public query additionally supports already verified historical participants without login accounts, using existing eligible score rows and their verified participant name/program. It groups historical totals by the internally normalized student identifier and uses the most recently stored eligible score identity for display. No account is created or implicitly linked. A matching existing account must go through the existing explicit staff-link process; unlinked matches, inactive, deleted and mixed-role accounts cannot reappear through the historical branch. Private identifiers used in SQL never enter the public projection.

Account totals continue to use the same shared SQL as the internal leaderboard. Public ranks also consider eligible historical participants; internal account ranks are deliberately unchanged. Thus a public rank can differ when historical participants are present, while a registered student's points remain identical for the same period. Both use the existing `RANK()` tie behavior. Scores, weights, verification, period assignment, soft delete/recovery and evidence authorization are unchanged.

## Public presentation

- Compact achievement heading with a restrained trophy motif, four database-driven statistics and no second large PMB hero.
- Shared navy/gold showcase: one full-width proportional spotlight, two balanced cards, or three ranked cards. Logical reading order is preserved on desktop and mobile; silver/bronze styles follow actual rank, including ties.
- The complete paginated ranking appears only when there are more than three participants. Names wrap; mobile table rows become compact stacked entries.
- `PublicAchievementDisplay` formats long academic labels as `2026/2027` without writing to the database. Integer cents render as `5`, `300`, `12,5` or `12,51`, with no calculation or rounding change. The label remains Poin Internal LPKA, explicitly not an official SIMKATMAWA score.
- Anonymous public labels read `Peserta Peringkat 1`; anonymous projections include no program. Unapproved/not-yet-effective policies show `Pemeringkatan belum tersedia.` Empty periods show a distinct honest empty state.
- Year changes and pagination use the existing validated server-side GET route. A small progressive enhancement replaces only the achievement section, updates the URL, avoids cached responses, handles stale requests and falls back to native navigation on failure. Without JavaScript, the form and pagination still work.
- Hover/reveal/filter feedback is subtle. Reduced-motion preferences suppress optional animation. No images, avatars, names, achievements or statistics are fabricated.

## Enabling public identity

Open **Prestasi → Pengaturan Leaderboard**, select the intended academic year, enable **Tampilkan di Website Publik** and **Tampilkan Nama dan Program Studi**, then confirm that publication of the participants' identities has institutional approval or another applicable institutional basis. Save once.

The consent requirement is enforced server-side before any change is saved. Publication to authenticated students is separate from public-name approval. Ordinary later saves do not repeatedly ask for consent. Unchecking the identity option immediately restores aliases without removing scores or changing internal publication. Existing period revision checks, transactional history and administrative audit remain in use. Live identity publication was not enabled by this implementation.

The current consent is per academic year and includes eligible historical participants. Since individual exception records do not exist, an institution with individual opt-outs should retain ALIAS until a separate, explicitly authorized exception mechanism is available. No consent is inferred from merely verifying an achievement.

## Verification

Final verification on 24 October 2026 used Herd PHP 8.4. Tests used SQLite `:memory:` and the separately guarded MySQL `lpka_umtas_testing`; no test reset targeted the working database. Database suites ran sequentially, and the frontend build ran after them.

| Check | Final result |
| --- | --- |
| Focused SQLite feature tests: public Prestasi, simple settings, internal points | PASS: 70 tests, 485 assertions, 84.802 seconds. |
| Guarded isolated MySQL regression | PASS: 405 tests, 3,662 assertions, 471.313 seconds. Includes all Achievements/PublicWebsite/Dashboards cases plus dashboard/mobile/homepage design, account workspace and backup foundation. |
| All existing frontend JavaScript tests | PASS: 83 tests, zero failed/skipped. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors; no ignores or baseline added. |
| `npm.cmd run build` | PASS: 36 modules, 7.05 seconds. Existing build notices are non-blocking. |
| Public PMB HTTP check on Herd | HTTP 200; one-card spotlight, human-readable alias, exact 5-point display, no duplicate academic-year prefix/hash label; `Cache-Control: no-store, private`. |
| Existing achievement routes | Listed successfully; 14 routes retained, no new route introduced. |
| Working-data preservation | All 17 audited tables match before/after row counts and SHA-256 hashes. One participant remains linked, with no missing account name/program. Public identity remains ALIAS. |
| `git diff --check` and scoped source hygiene | PASS; 16 task files checked for BOM/trailing whitespace. Existing dirty-tree changes/deletions are preserved; nothing staged. |

The SQLite and MySQL counts overlap; they are not a combined count of distinct tests. The entire Laravel suite was not rerun for this scoped public presentation change. Existing rule/formula/recovery tests and the broader related MySQL regression passed.

## Manual review and limitations

Browser inventory returned no available apps or browsers in this session. An explicit preview attempt also returned `Browser is not available: iab`. Interactive desktop/mobile visual QA is pending; feature response checks and JavaScript interaction tests are not a substitute.

Review PMB and the homepage at 360/390/768/1280 px; one/two/three/many participants; long names; keyboard focus; year filter and pagination; disabled JavaScript; reduced motion; name consent and withdrawal; and missing identity fallbacks. Use isolated controlled fixtures for these checks, not fabricated live public participants.

Historical identity comes from verified records, not an authoritative external university directory. Conflicting historical spellings should be corrected through existing authorized record correction and reverification. A participant whose NIM matches an account but lacks an explicit link remains excluded from ranking until staff confirms the relationship. This does not grant anyone access to historical private documents.

No database writes, identity publication, upload changes or historical approvals are required for this visual refinement. The next step is institutional review of identity publication and manual visual QA.

## Files in this task

Created:

- `app/Services/Achievements/PublicAchievementDisplay.php`
- `resources/js/public-achievements.js`
- `tests/Frontend/PublicAchievementsTest.mjs`
- `docs/PUBLIC_ACHIEVEMENTS_SHOWCASE.md`

Updated existing working-tree files:

- `app/Services/Achievements/AchievementLeaderboard.php`
- `app/Services/Achievements/LeaderboardSettings.php`
- `resources/views/achievements/settings.blade.php`
- `resources/views/public/achievements/leaderboard.blade.php`
- `resources/views/public/achievements/podium.blade.php`
- `resources/views/public/home/achievements.blade.php`
- `resources/css/public-achievements.css`
- `resources/js/leaderboard-settings.js`
- `resources/js/app.js`
- `tests/Feature/PublicWebsite/PublicAchievementsTest.php`
- `tests/Feature/Achievements/LeaderboardSettingsTest.php`
- `tests/Frontend/LeaderboardSettingsTest.mjs`

Nine feature cases and six JavaScript cases were added. Earlier public display assertions were updated for the requested labels/number format; private-data, eligibility, pagination, tie and query-bound assertions remain. No test was skipped or disabled. Migrations, seeders and permissions added: none.
