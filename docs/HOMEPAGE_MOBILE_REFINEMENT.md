# Homepage — responsive profile and concise achievement link

Scope: public homepage refinement on `qa/v1`, continuing the existing application at `2ff57d5`. The 25 uncommitted dashboard files already present at task start are retained; their SHA-256 baseline is recorded outside Git in `%TEMP%/lpka-home-mobile-initial-worktree.json`. This task adds no dependency, schema, migration, seeder, role or permission, and does not edit working-database records, uploaded photographs, service workflows or scoring rules.

## Findings and changes

The old mobile greeting had overlapping stylesheet generations. In particular, a legacy rule below 399 px assigned the portrait a width of 140 px, while the later homepage grid assigned it a 94 px column below 420 px without resetting its width. Earlier grid-column rules also complicated placement of the heading and quote. The result could put photograph and text into incompatible widths.

The existing greeting component now places the published photograph first and groups heading, original CMS name/position, excerpt and the full-message link inside one content wrapper. Desktop/tablet use two proportional columns; at 640 px and below the photograph and content stack vertically. The portrait has an explicit responsive width reset, natural height, a 4:5 aspect ratio and `object-fit: cover`; its mobile width is capped at 160 px. Grid children can shrink and long text wraps. No fabricated leadership information or photograph is introduced. Missing/unpublished photographs use the existing text-only state.

The homepage greeting excerpt is capped at 180 characters and three visual lines, with a height fallback. **Baca Selengkapnya** opens the existing publication-checked `public.greeting` route. The full message is not inserted into a hidden homepage panel; inactive content and missing media remain protected by existing behavior.

The existing homepage achievement partial now contains one heading, a short description and **Lihat Prestasi Mahasiswa**, linking to the active PMB page's `#division-achievements` anchor. No podium, name, points, academic-year/semester filter or ranking statistics appear on the homepage. Its query now reads only active-year publication visibility rather than retrieving ranked participant projections. Existing publication visibility and active-PMB checks are retained. The dedicated page's ranking, selected year, verified-only score eligibility, identity publication rules, statistics, pagination and verification remain unchanged.

Following the owner's 25 October 2026 correction, homepage order is: unchanged header/navigation → existing CMS hero → published greeting → three published news previews → existing public agenda/calendar → concise achievement link → unchanged footer. The separate quick-access strip for Ajukan Layanan, Panduan & FAQ and Kontak LPKA is removed, along with its unused CSS. The hero actions and existing navigation/destination pages remain available. The calendar is retained as the compact activities area. No service catalogue, ORMAWA gallery, division catalogue or administrative statistics are duplicated on the homepage.

The existing homepage stylesheet is updated rather than adding another override file. News/greeting/link spacing is aligned, narrow section headings stack, agenda actions receive a separate mobile grid row, and cards/images retain flexible dimensions. The homepage's mobile WhatsApp link becomes a compact 46 px icon with its original accessible label, target and message. Existing bottom safe-area spacing and hiding while navigation/dialogs are open remain. Focused links reserve scrolling space above the floating control. Other public pages keep their current WhatsApp appearance.

## Initial verification — 24 October 2026

| Check | Result |
| --- | --- |
| Public website, homepage/design, CMS and WhatsApp feature regressions, isolated SQLite | PASS: 267 tests, zero failed, 2,339 assertions, 47.363 seconds. |
| JavaScript regression | PASS: 93 tests, zero failed. No JavaScript behavior was changed. |
| Pint | PASS: `php vendor/bin/pint --test`. |
| PHPStan | PASS, zero errors: `php -d opcache.enable_cli=0 -d memory_limit=512M vendor/bin/phpstan analyse --no-progress --debug`. No baseline or ignore added. |
| Production frontend build | PASS: `npm.cmd run build`, 43 modules transformed, 10.85 seconds. Existing optional Fontaine notice and plugin timing notice are non-blocking. |
| Local homepage HTTP smoke after build | PASS: `http://localhost:8000/` returned 200; quick access, greeting body and achievement link present; homepage podium absent. This does not verify visual layout. |
| Diff/encoding/previous worktree preservation | PASS: `git diff --check`; all 35 changed/untracked files are valid UTF-8 without BOM, encoding markers or trailing whitespace; all 25 initial dirty files retain their original SHA-256 hashes. |

Two feature cases are added to the existing homepage test file: published greeting without a usable image retains escaped CMS identity and original model attributes; the achievement teaser never queries rank/score/participant data. Existing tests additionally assert section order, separate photo/body structure, original media routes, shortened versus complete greeting and unchanged dedicated ranking/security behavior. Earlier homepage-podium assertions are changed to assert absence on the homepage while keeping the full dedicated-page expectations. The follow-up updates those section-order assertions and checks that the quick-access strip is absent while its destination pages remain accessible. No tests are skipped or disabled.

After the final query syntax correction identified by PHPStan, the focused homepage and public-achievement tests were rerun: **28 tests, zero failed, 285 assertions, 14.742 seconds**. Pint and PHPStan passed on that final code. Test commands explicitly used SQLite `:memory:`, `APP_ENV=testing` and an isolated compiled-view directory under `%TEMP%`; the working database was not reset or seeded.

## Follow-up — 25 October 2026

Only homepage section placement, removal of unused quick-access CSS, existing test expectations and this document are changed. No backend, CMS records, routes, schema, migration, seeder, permission or dependency changes are needed. No new files or test cases are added.

- Relevant feature tests: PASS, 61 tests, zero failed, 579 assertions, 62.400 seconds, using SQLite `:memory:` and an isolated compiled-view directory. Existing tests cover section order, absence of the strip, hero actions, CMS greeting, media and public content.
- Pint on the three affected feature-test files: PASS.
- `npm.cmd run build`: PASS, 43 modules, 8.38 seconds; existing optional Fontaine notice is non-blocking.
- Local homepage HTTP smoke: 200, greeting before news, quick-access strip absent, hero retained. This is not visual browser QA.
- `git diff --check`: PASS; repeated after the final documentation update.

Interactive mobile/desktop visual QA remains pending. The responsive greeting styles from the initial refinement are unchanged.

## Visual QA limitation and handoff

CSS breakpoint review covers 320, 375, 390, 430, 768/1024 and desktop widths, including inherited portrait sizing, shrinkable text/grid tracks, wrapping links, calendar columns and mobile agenda actions. This is a code review, not rendered viewport evidence.

Interactive browser verification remains **pending**. CUA reported no available apps/browsers; opening the local homepage in the in-app browser failed with `Browser is not available: iab`. No screenshots or measured overflow/overlap results are claimed. The requested widths must still be checked in a browser before approving the visual result.

Manual checks at 320/375/390/430 px, tablet and desktop:

- Published greeting with the real photograph, a long name/job title, no photograph, and inactive publication. Confirm no overlap, proportionate cropping, maximum three-line excerpt and the complete-message link.
- Horizontal overflow, news thumbnails/headings, mini-calendar dates, long event locations and agenda detail actions.
- Achievement link opens the existing public ranking, including selected academic year and anonymity/publication rules; no ranking identity/points are present on the homepage.
- Hero actions, greeting placement directly below the hero, absence of the quick-access strip, keyboard focus, footer and mobile navigation. Confirm the compact WhatsApp button does not obstruct an important control, is hidden while navigation is open, and opens the configured manual message.
- Reduced motion and both empty and populated CMS content. No production test data is inserted for this review.

Files modified: `app/Services/PublicWebsite/PublicSiteQuery.php`; `resources/views/public/home.blade.php`; `resources/views/public/home/greeting.blade.php`; `resources/views/public/home/achievements.blade.php`; `resources/css/home-focused.css`; `tests/Feature/PublicWebsite/FocusedHomepageTest.php`; `tests/Feature/PublicWebsite/PublicAchievementsTest.php`; `tests/Feature/Design/HomepageDesignTest.php`; `tests/Feature/RevisionV1/PublicContentTest.php` (section-order expectation only). This document is the only new file in this task. No controller, route, model, public ranking implementation, existing dashboard file or secret is changed. No commit, push or merge is performed.
