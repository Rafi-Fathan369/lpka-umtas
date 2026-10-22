# Homepage — focused editorial revision

22 October 2026, branch `qa/v1`. The homepage now contains exactly four content sections: hero, Kepala LPKA greeting, three latest news previews, and upcoming agenda/mini calendar, followed by the existing footer.

The previous overview/service panel, division cards and ORMAWA previews are no longer rendered, and their section-specific homepage queries are removed. Shared navigation still reads active divisions for its existing menu. Their CMS records, inner pages, routes and public division navigation remain intact. No database data, schema, role, permission, account, service, Proposal/LPJ, workflow or archive changes are made.

## Presentation and destinations

- Hero retains the real CMS photograph, navy overlay, short description and two existing calls to action. The description is capped at 180 characters on this introductory page; stored content is unchanged.
- Greeting uses a warm highlight panel, the configured real portrait, name/position and a maximum 200-character excerpt, visually limited to four lines. Its complete text is no longer hidden inside a homepage disclosure. “Selengkapnya” opens `/sambutan-kepala-lpka` (`public.greeting`), reading the same existing CMS fields. This inner destination checks `hasPublishedGreeting()` and returns 404 for missing/inactive/incomplete greetings. Text is escaped; the photo uses the existing publication-checked media route. No extra Profil menu item is added.
- News uses three portrait-independent thumbnail cards with title, WIB publication date, short excerpt and the full-news link. Missing excerpts derive a short plain-text preview from the body. Published/future/deleted restrictions remain; equal publication times are ordered by descending ID for deterministic results.
- Agenda combines a navy mini calendar and up to four upcoming/ongoing public agenda cards. The first chronological item receives a truthful “Terdekat” or “Sedang berlangsung” badge. There is no invented priority field or “important event” claim. Locations appear only when configured.
- The mini calendar is a presentation of the same four agenda records beside it, not a claim to show every event in the database. Its legend explicitly states that scope. It starts with the current WIB month, or the first upcoming event month if all upcoming events are later. It supports Monday-first weeks, leap months, WIB day boundaries and exclusive duration endpoints. The full public calendar remains the authoritative complete monthly view.
- Every date opens the existing validated public calendar filtered to that date, and “Buka kalender lengkap” opens the complete month. These are real navigation links, available without JavaScript. There is no duplicate calendar engine, new AJAX endpoint, dependency or automatic event creation. `HomepageCalendar` computes only the bounded presentation grid in memory and makes no database queries.
- Spacing, restrained borders, warm/white sections, stronger typography and responsive grid changes are scoped to `.home-focused`. The full greeting page has its own small layout. Existing public header/footer, mobile navigation behavior and configured WhatsApp contact remain.

## Verification

Five new feature cases cover the four-section limit and retained inner destinations, abbreviated/full greeting and publication denial, three deterministic published news cards with escaped excerpts, leap-month/WIB/exclusive-end calendar markers, next-event month and private/inactive/deleted event exclusion. Earlier homepage expectations are updated to the newly requested ordering and removed previews; inner-route, publication, storage, privacy and bounded-result assertions remain.

| Check | Result |
| --- | --- |
| Relevant SQLite feature suite | PASS: 239 tests, zero failed, 2,066 assertions, 225.619 s. |
| Isolated MySQL | PASS: 59 tests, zero failed, 545 assertions, 135.217 s. Configured/actual target guarded as `lpka_umtas_testing`. |
| JavaScript regressions | PASS: 63 tests, zero failed/skipped, 4.137 s. No calendar JS dependency needed. |
| PHPStan | PASS, zero errors. |
| Pint | PASS. |
| Local HTTP | Homepage and full greeting HTTP 200; mini calendar present and old service/division panels absent. |
| Production frontend build | PASS: 42 modules, 18.81 s (`npm.cmd run build`). Existing plugin timing notice is non-blocking. |
| Served production assets | Stylesheet HTTP 200, with focused homepage and calendar styles. |
| `git diff --check` | PASS after final documentation update. |
| Git | `qa/v1`, zero staged files; no commit/push/merge. |

This is focused verification, not a new full-suite run. No tests are skipped or disabled, and verification uses isolated databases rather than working data. Database suites run sequentially; the build follows them. A pre-existing Agenda accessor PHPDoc incorrectly declared its readable dates as `never`; these two annotations now match the actual immutable datetime casts (nullable for the end). This fixes Larastan's unreachable-code inference without changing an accessor, cast, stored timestamp, or runtime behavior. No ignore/baseline is introduced.

## Manual visual QA

Browser automation inventory returned `apps: []`, `browsers: []`. Interactive viewport/device QA remains pending. HTTP/feature checks do not substitute for screenshots or a real browser review.

- Review 320/360/390/768/1440 px widths, hero crop/contrast, heading wrapping, whitespace and absence of overflow.
- Confirm greeting is concise with the actual portrait and that Selengkapnya opens complete readable text; toggle publication only with controlled QA data.
- Check three news images/titles/dates/excerpts and all detail destinations.
- Check calendar month, today marker, highlighted event dates, WIB schedules and date-filter navigation. The marker legend describes the limited preview scope.
- Test keyboard focus, touch date links, reduced motion, mobile menu and WhatsApp placement.
- The CMS must contain authentic greeting/news/event photographs. Missing photos/content retain truthful fallbacks; no fictional portrait, event or news item is inserted.

## Files

Created: `app/Services/PublicWebsite/HomepageCalendar.php`, `resources/css/home-focused.css`, `resources/views/public/greeting.blade.php`, `tests/Feature/PublicWebsite/FocusedHomepageTest.php`, `docs/HOMEPAGE_FOCUSED.md`.

Modified: `app/Services/PublicWebsite/PublicSiteQuery.php`, `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`, `app/Models/Agenda.php` (date PHPDoc only), `app/Providers/AppServiceProvider.php`, `routes/public-website.php`, `resources/css/app.css`, `resources/views/public/navigation.blade.php`, `resources/views/public/home.blade.php`, the existing homepage `hero`, `greeting`, `news` and `agenda` partials, and related `PublicWebsiteTest`, `PublicVisualRefinementTest`, `HomepageDesignTest`, `PublicContentTest` assertions.

No migration, seeder, role, permission or dependency added. Earlier partial files remain in the repository; detaching them from the homepage does not delete features or content. No commit, push or merge. Next step: manual desktop/mobile visual review of the implemented homepage.
