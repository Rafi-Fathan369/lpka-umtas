# LPKA UMTAS — Design V1

## Design Objective

Implement the approved institutional homepage with real public CMS content and functioning Laravel routes. Work began on clean branch `design/v1` at `e7daea5` (`fix: complete revision v2 functional improvements`). Phase 1–10, Revision V1 and Revision V2 behavior is retained. The visual follow-up resumed on the same branch with the previous uncommitted implementation and newly user-supplied logo; those existing changes were preserved.

The scope is the shared public utility bar, header/navigation/footer and homepage presentation. This task does not redesign detailed pages, intake forms, authentication screens or dashboards. It adds no database schema, migration, seeder, permission, dependency, route or business operation. No working-database migration, seeding, service setup or public-content write was performed. No commit, push or merge was performed.

## Approved Visual Reference

Both inline references were inspected: the official square navy/gold LPKA logo and the approved academic homepage mockup. The actual message placed the logo first and the homepage mockup second.

The implementation follows the mockup's proportions and hierarchy: slim navy utility strip, white institutional header, full-width hero, white Sambutan/Agenda editorial band, pale-blue Berita/ORMAWA band, and navy footer. It uses semantic Blade/HTML rather than embedding the screenshot. The fictional campus, students, head portrait, names, news, organization logos and agenda examples were not copied.

The user subsequently reviewed the initial homepage in a browser and requested logo/hero corrections. Agent screenshot comparison of the refined page remains unavailable because both browser automation runtimes failed to initialize; post-refinement visual resemblance is not claimed as verified.

## Official Brand Identity

The shared `x-public-brand` component now uses the original user-provided file at `public/images/branding/lpka-logo.png`. The previous path mismatch has been corrected in both the brand component and footer tagline guard. The asset was inspected directly and matches the supplied official logo: full Muhammadiyah emblem, academic symbolism, LPKA lettering and “Achieving a Brighter Future”.

The original PNG is 1,881 × 1,881 pixels. Its bytes are unchanged (SHA-256 `8D65E838C25717429B737FCA29B86CA18B37BE517D51D68CF9A96949F9054A97`). It is displayed with square intrinsic dimensions, automatic height, a 1:1 aspect ratio and `object-fit: contain`; no crop, redraw, recolor or generated replacement is used.

The header renders the full logo at 96 px on desktop/tablet and 80 px below 768 px. The footer uses 88 px. The logo's original white canvas and internal whitespace are preserved. Header padding is reduced to 8 px to accommodate the larger logo without excessive surrounding space. The institution identity accompanies it where space permits; narrow mobile headers retain the full university utility text and accessible home label.

The separate LPKA wordmark and footer tagline are omitted when the full official image is available, avoiding duplicate text. The text fallback remains only for a missing deployment asset. “Achieving a Brighter Future” remains as restrained hero typography.

## Color Palette

Public styles are scoped under `.public-site`; authenticated application styles are retained.

| Token | Value | Use |
| --- | --- | --- |
| `--lpka-navy` | `#0B2D59` | Institutional headings, hero fallback, footer |
| `--lpka-navy-dark` | `#082647` | Utility strip, overlay, footer bottom |
| `--lpka-blue` | `#164E80` | Links and focus |
| `--lpka-gold` | `#DDAF32` | Primary/account CTA, active navigation |
| `--lpka-gold-light` | `#E9BE55` | Gold on navy, hover/focus |
| `--lpka-gold-ink` | `#85640E` | Readable gold eyebrow/quotation accent on white |
| `--lpka-white` | `#FFFFFF` | Header/content |
| `--lpka-bg-soft` | `#F4F7FB` | Highlights band/date blocks |
| `--lpka-text` | `#303846` | Body text |
| `--lpka-muted` | `#647184` | Supporting text |
| `--lpka-border` | `#DFE5ED` | Thin dividers |

The darker gold text variant improves contrast on white. The only gradient is the functional navy overlay on an actual configured hero photograph. No decorative gradients, blobs, glass, fake metrics or charts are added.

## Typography

Georgia is the editorial serif for hero/section/news/organization headings and the greeting excerpt. The existing locally built Instrument Sans resources remain the body/navigation/button font. Font fallback stacks remain available. No font or UI dependency was installed.

Heading size uses responsive clamps; text wraps naturally, including unusually long CMS strings. Supporting text remains secondary to headings without substituting fictional content.

## Layout Grid

The common container is at most 1,280 px, with 20–40 px responsive side gutters. Header, hero copy, editorial headings and footer align to the same grid. On desktop, Sambutan/Agenda use a 3:2 split and Berita/ORMAWA use a 1:1 split, with restrained borders and spacing.

Exact order:

1. Utility bar.
2. Main navigation header.
3. Welcome hero.
4. Sambutan beside Agenda Terdekat.
5. Berita terbaru beside Organisasi Mahasiswa.
6. Institutional footer.

The four rejected Proposal/LPJ/SK/Kirim Surat shortcut cards are absent. There was no such row in the audited baseline; none was introduced. Service routes/catalogue remain available through Ajukan Layanan and the Layanan menu.

## Header and Navigation

The utility strip links to the existing Portal and Kontak routes. It has no fabricated search, journal destination or external university URL.

The white header places institutional identity beside desktop navigation at widths of at least 1,280 px. Smaller widths use a native mobile Menu disclosure. Navigation retains Beranda, Profil, Bagian, Layanan, ORMAWA, Agenda and Berita. Informasi groups Kuesioner, Portal, Unduhan and Kontak. Profil retains the four established profile links; Bagian comes from active division master data and ORMAWA retains category filters.

Layanan retains Ajukan Layanan, Cek Status, Panduan and FAQ. Guest account links say Login; authenticated links say Dashboard. Active pages use `aria-current` and a restrained gold indicator.

Native `details/summary` provide keyboard, pointer and touch operation without JavaScript. A small enhancement closes sibling dropdowns, dismisses outside clicks, and returns focus to the appropriate summary on Escape. Abortable listeners prevent stale handlers after header replacement or revisit. No hover-only menu, ARIA application-menu role or heavy UI framework is added.

## Hero Design

The visual refinement addresses the user's manual review: the original 420 px minimum made the photo-free navy hero unnecessarily tall and left an empty photographic column. The fallback now has no forced minimum height, 32 px desktop/28 px mobile vertical padding and a full-width copy area bounded at 820 px. Heading and description measures are bounded at 760/660 px. Height follows actual CMS content rather than a placeholder for a missing photograph.

Editorial heading sizes are refined to 32–44 px on desktop and 30–40 px on mobile, with readable white text and balanced wrapping. Description, CTA and tagline spacing are tighter. No fixed maximum height, clipping or content truncation is imposed; unusually long CMS content can still expand the hero.

A valid configured CMS photograph retains the full-width photographic mode with a 380 px desktop minimum and 36 px padding. The existing navy overlay protects left-aligned white copy while leaving the right portion photographic. The real image is prioritized, has intrinsic dimensions and uses the existing authorized public image route. On mobile, its shallow photo strip remains separate from the copy to avoid text over faces.

The CMS `hero_title`, `short_description` and `hero_image` controls are unchanged. Blank text retains the existing factual fallback. Gold Ajukan Layanan and outlined Tentang LPKA retain their valid routes; Cek Status remains in Layanan and the footer. No fictional photograph, campus, student, background graphic or decorative filler is added.

## Sambutan Design

Published, complete existing greeting data supplies the name, position, portrait and statement. The editorial group contains an introduction, optional official portrait with caption and an excerpt of up to 240 characters. “Sambutan selengkapnya” is a native disclosure of the original complete greeting; no fabricated full-greeting route is created. All content remains escaped.

The existing `hasPublishedGreeting()` publication gate is preserved. Disabled/incomplete content and its dormant names/photos are not disclosed. A missing portrait leaves a text composition; an unpublished greeting shows a factual empty state. The existing Super Admin CMS editing and media delivery remain unchanged.

## Agenda Design

The existing bounded query supplies at most four chronological upcoming or ongoing PUBLIC, active, nondeleted agendas. INTERNAL, inactive, ended and deleted entries remain excluded. Each row has a compact date block, real title, WIB schedule, optional configured location and working detail link. Lihat Semua opens the existing agenda module.

The date block and schedule both use Asia/Jakarta; UTC timestamps crossing a WIB date boundary are covered by tests. No calendar or publication permission was changed.

## Berita Design

The existing query returns at most three currently eligible PUBLISHED articles, with category eager loading. Draft, future, undated and soft-deleted content remains excluded. Preview thumbnails reuse `x-public-media` and existing public image routes, followed by actual publication dates, titles, category and article links.

The grid adapts for one/two/three articles and stacks on narrow mobile screens. Empty news and missing thumbnails have truthful existing fallbacks. The separate article/list templates and upload/security architecture are unchanged.

## ORMAWA Design

At most six active ordered ORMAWA records appear in compact, centered logo tiles. Names, categories and available abbreviations are actual stored values. Valid logos use the existing public media component; missing logos do not become generated organization marks. Each tile and Lihat Semua open existing public routes.

Category filtering, description, Instagram validation/links and the existing full detail pages remain intact. No carousel dependency or organization data write was introduced.

## Footer Design

The navy footer contains identity, Menu Cepat, Kontak and Ikuti Kami, followed by copyright and the existing contact link. Configured address, email, phone and office hours appear only when supplied. No fake contact, legal policy or social destination is added.

A read-only navigation query provides the first six active ordered portal links consistently across public pages. The Portal UMTAS disclosure preserves these bounded external highlights without adding a separate homepage band. Social links reuse records in that bounded set only when their exact host matches Instagram, Facebook, YouTube, LinkedIn, X/Twitter or TikTok (with optional `www.`). Missing social configuration falls back to the real Portal destination. More links remain available in the full portal page. External links retain `target="_blank"` and `rel="noopener noreferrer external"`.

## Responsive Rules

- At 1,280 px and above: desktop navigation; editorial two-column sections.
- At 1,024 px: mobile navigation, with desktop editorial columns retained.
- Below 1,024 px: Sambutan/Agenda and Berita/ORMAWA stack; footer uses two columns.
- Below 768 px: separate hero photo/copy; greeting adapts; news and ORMAWA use two columns.
- Below 480 px: stacked CTAs, greeting/news/footer in one column; ORMAWA remains two columns. Compact header identity avoids crowding while the complete institution identity remains in the utility strip/footer.
- The original header logo is 96 px on desktop/tablet and 80 px below 768 px; the footer logo is 88 px, with a preserved square ratio. The photo-free hero uses content height and tighter mobile spacing.
- Grids use `minmax(0, …)`, intrinsic image dimensions and long-text wrapping. Key menu/CTA controls and agenda detail controls have at least 44 px targets.
- Color transitions apply only when reduced motion is not requested.

The requested 320, 375, 768, 1,024, 1,440 and 1,920 px widths are implemented through these rules, but actual viewport/device inspection remains pending.

## Accessibility

The page retains the skip link and focusable main target, one H1, labeled sections/navigation and visible focus. Active links, native disclosures, Escape focus return, real alt text, lazy below-fold imagery and eager/prioritized hero loading improve operation and performance. Darker gold is used for text on white, and gold focus is used on navy.

Automated tests cover semantic structure, routes, account destinations, disclosure enhancement behavior and alt/loading attributes. They do not constitute a browser accessibility audit, screen-reader audit or proof of no overflow on every device.

## Existing Components Reused

- Public layout and navigation entry points; existing routes and view composer.
- `PublicSiteQuery` and existing publication/active scopes.
- `AgendaCalendarQuery::homepage()` and `agendas.schedule`.
- `PublicMedia`, `x-public-media` and policy-aware public asset delivery.
- Existing public-site settings, Super Admin CMS controls, Post/ORMAWA/QuickLink models.
- Existing Tailwind/Vite and Instrument Sans resources.
- Established public CSS extracted unchanged into `public-base.css`; homepage styles are separate and scoped. Detailed page templates and dashboard CSS are retained.

## Files Modified

This follow-up edits only five already-present implementation files: `resources/views/components/public-brand.blade.php`, `resources/views/public/footer.blade.php`, `resources/css/public-home.css`, `tests/Feature/Design/HomepageDesignTest.php` and this document. The provided logo file is consumed unchanged. No query, controller, route, model, permission, workflow or service configuration was changed during refinement.

Cumulative Design V1 inventory from Git:

Nine existing tracked files modified:

| File | Change |
| --- | --- |
| `app/Services/PublicWebsite/PublicSiteQuery.php` | Read-only bounded shared portal/social data; move homepage portal read to navigation. |
| `resources/css/app.css` | Import existing public base and new scoped homepage styles. |
| `resources/js/app.js` | Initialize the public navigation enhancement alongside upload guards. |
| `resources/views/public/layout.blade.php` | Compose shared header/footer and retain metadata/skip/main/assets. |
| `resources/views/public/navigation.blade.php` | Desktop/mobile native dropdowns, grouping and active states. |
| `resources/views/public/home.blade.php` | Compose the approved section order. |
| `tests/Feature/PublicWebsite/PublicWebsiteTest.php` | Check the approved navy missing-photo fallback instead of the retired placeholder wording. |
| `tests/Feature/RevisionV1/PublicContentTest.php` | Update presentation order/default-heading assertions for the explicitly approved design. |
| `tests/Feature/RevisionV1/AgendaTest.php` | Update presentation order and accessible “Lihat Semua Agenda” markup expectations. |

Fifteen untracked files (including the original logo provided by the user):

- `public/images/branding/lpka-logo.png` (user-provided original, unchanged).
- `resources/css/public-base.css`.
- `resources/css/public-home.css`.
- `resources/js/public-navigation.js`.
- `resources/views/components/public-brand.blade.php`.
- `resources/views/public/header.blade.php`.
- `resources/views/public/footer.blade.php`.
- `resources/views/public/home/hero.blade.php`.
- `resources/views/public/home/greeting.blade.php`.
- `resources/views/public/home/agenda.blade.php`.
- `resources/views/public/home/news.blade.php`.
- `resources/views/public/home/organizations.blade.php`.
- `tests/Feature/Design/HomepageDesignTest.php`.
- `tests/Frontend/PublicNavigationTest.mjs`.
- `docs/DESIGN_V1.md`.

No existing file deleted. No model, controller, action, policy, database, route, configuration or dependency file changed. The sole application PHP change is a public read-only query. Existing upload-guard behavior is preserved.

## Tests and Verification

Verification on 9 October 2026 used Herd PHP 8.4 and the unchanged default SQLite in-memory test environment. Tests seeded isolated fixtures only; none were inserted into working MySQL. Test suites ran sequentially.

| Check after visual refinement | Result |
| --- | --- |
| Focused Design + public website + R2 public content + R4 agenda + V2 service/media suite | PASS: 207 tests, zero failures/errors, 1,435 assertions, 44.530 seconds. |
| `node --test tests/Frontend/PublicNavigationTest.mjs` | PASS: 7 tests, zero failed/skipped, 272.233 ms. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | PASS: zero errors. |
| `npm.cmd run build` | PASS: 24 modules, 6.77 seconds. |
| `git diff --check` | PASS after the final documentation update. |
| Working homepage, original logo and built stylesheet HTTP requests | PASS: HTTP 200 for all; header and footer reference the official PNG. Served PNG SHA-256 matches the original file. |
| Scope and asset preservation review | PASS: only the five refinement files changed versus the captured follow-up baseline; the original PNG and prior unrelated implementation files are unchanged. |
| Browser/device visual QA of refinement | REQUIRES MANUAL QA; automation runtime unavailable. |

The initial implementation's full `php artisan test --compact -d memory_limit=512M` run passed **905 tests, 5,627 assertions, 189.047 seconds**. That is historical evidence before this refinement, not a claimed full-suite rerun. The current follow-up reran all affected public/CMS/agenda/service-media cases and navigation enhancement tests.

The Design feature file now contains 15 cases. Its new logo regression verifies the actual asset URL in both header/footer, alt and intrinsic dimensions, absence of duplicate wordmark/tagline and preservation of original bytes. Existing cases continue to verify the approved section order, four-role Dashboard destinations, desktop/mobile routes, CMS editing and valid image delivery, missing/blank media, dormant greeting confidentiality, PUBLIC-only WIB agenda, eligible news/ORMAWA and read-only preservation of services/workflows/content/users/roles/files. The seven Node cases use controlled DOM doubles and do not claim native browser testing.

The initial focused run's retired placeholder-text expectation and incomplete division-head fixture were corrected in the original implementation. This refinement's focused run passed on its first run. No security/publication/ownership assertion was removed or weakened, and no test was disabled, skipped or moved away from SQLite.

The production build retains the existing optional Fontaine notice; it is nonblocking. `npm.cmd` executes the normal build script despite the PowerShell npm.ps1 restriction. Git remains on `design/v1` at the initial commit; changes are unstaged.

## Known Visual Limitations

The official logo is now available and served from the correct path, with its original bytes intact. Its complete square composition includes substantial white canvas; that whitespace is deliberately preserved rather than cropped.

The working homepage HTTP response still has one eligible news preview and one active ORMAWA preview, no usable configured hero photo and no published greeting. The refined content-sized navy hero and truthful empty states therefore remain visible. CMS values were not overwritten to imitate a populated mockup.

The actual desktop/mobile logo readability, hero/photo crop, menu positioning, long-content wrapping, whitespace and responsive appearance require browser inspection after this refinement. Full-width hero cropping affects display only; no stored image bytes are modified. HTML/asset checks and rendered feature responses do not replace visual inspection.

## Missing Official Assets

The original production LPKA logo is **RESOLVED**: the user supplied `public/images/branding/lpka-logo.png`, and the shared header/footer now use it without altering the file.

Remaining content slots:

- Approved configured hero photograph: absent in the current public response; the existing CMS slot and refined navy fallback remain.
- Published complete head greeting/official portrait: absent in the current public response; existing CMS controls remain available when approved material is supplied.
- Additional news/ORMAWA content is optional. Existing one-record previews are legitimate; no filler or fake logos are required.

No public content was overwritten or seeded to fill these slots.

## Pending Manual QA

**Manual browser visual QA still required for the refinement.**

The user manually reviewed the initial implementation and reported the missing logo and overly tall/empty navy hero. This follow-up implements those corrections. The agent inspected the original PNG directly, but cannot claim a rendered-browser review of the revised page.

Both the renewed `cua.getState()` and computer-use `@oai/sky` initialization attempts failed with: `failed to write kernel assets: The system cannot find the path specified. (os error 3)`. HTTP/asset and DOM checks succeeded; no interactive post-refinement screenshots or device comparison were produced.

At http://lpka-umtas.test, review:

- 320, 375, 768, 1,024, 1,440 and 1,920 px: full official logo, compact header, gutters, no horizontal scrolling and responsive section stacking.
- Navy hero without a photo: content-sized height, wider copy, heading wrapping and compact CTA spacing.
- Hero after an approved real CMS photo is configured: navy overlay, readable white copy, face placement and mobile strip crop.
- Desktop/mobile dropdowns: Tab/Enter/Space/Escape, focus return, touch, outside click and Login/Dashboard.
- CMS greeting/portrait and full statement; PUBLIC agenda dates/times/detail links; actual news/ORMAWA imagery/detail links; configured footer contact/portal/social destinations.
- Screen-reader headings/disclosures and reduced-motion behavior.

Use institution-approved content. Any CMS publication/change is a separate authorized content operation, not a design seed. User review/approval of this revised homepage remains pending.

## Future Design Work

Detailed service/intake/news/ORMAWA/agenda pages, authentication screens and dashboards are later design packages. User visual approval of this homepage precedes them. No later package, commit, release, merge or push is authorized by this task.

Proposed commit after review: `feat: implement institutional Design V1 homepage`.

## Status

- **IMPLEMENTED:** original official logo in shared public branding, refined responsive hero proportions and existing homepage sections.
- **AUTOMATICALLY VERIFIED:** 207 relevant Laravel tests, 7 navigation tests, Pint, PHPStan, production build, HTTP delivery, logo byte integrity and clean diff formatting. The earlier 905-test full-suite result is historical and is not presented as a follow-up rerun.
- **MANUALLY VERIFIED:** original PNG inspected directly; user reviewed the initial page and supplied refinement feedback. No agent-rendered browser verification of the revised page is claimed.
- **MISSING OFFICIAL ASSETS:** the logo is resolved; approved hero/greeting material remains unconfigured as described above.
- **REQUIRES MANUAL QA:** post-refinement viewport/browser/accessibility inspection and user visual approval.

Work stops at the homepage. Other page designs and dashboards remain outside this package. No commit, push or merge was performed.

