# Public profile pages — content and editorial redesign

Implemented on `qa/v1`, 22 October 2026. Scope is the three public profile pages and their existing CMS. No submission, Proposal/LPJ, correspondence, account, authentication, role, permission, or institutional workflow rule changes. No commit, push, or merge.

## Public pages and content

The shared desktop/mobile Profil dropdown now contains exactly Tentang LPKA, Struktur Organisasi, and Tugas & Fungsi. The old `/profil/visi-misi` URL redirects permanently to Tentang LPKA. Its database row and any historical content are retained. No vision or mission has been invented.

Tentang LPKA presents the supplied three introductory paragraphs, five goals, role description, actual database divisions, and eight activities. Its editorial hero uses the official logo and a CMS banner with a navy overlay. The local site's existing configured home photograph is reused as the initial banner without copying bytes. Subsequent banner edits are independent of the home page. Where no valid photo exists, the official identity is shown without a fictional image.

The interactive structure is always primary, including when an official chart image exists. Kepala LPKA is the root; PMB, KWI and KAL use the existing division IDs beneath it. Native disclosures support keyboard/touch access to descriptions, with mouse hover enhancement. Mobile uses a vertical hierarchy. The optional official chart is supplementary and retains original-ratio/full-size access. No Wakil Rektor III node is introduced. The supplied reference to reporting to Wakil Rektor III remains in the head's program, distinct from internal chart ownership.

Tugas & Fungsi shows the supplied five functions and all ten programs in native accessible disclosures. All administered text is escaped plain text. No invented statistics, achievement, management portrait, news, event or ORMAWA is inserted.

## CMS and initial local content population

Use Website Publik → Halaman institusi to edit the existing three pages. The about page exposes introduction, goals, roles, activities and banner. The duties page exposes functions/programs. One line represents one list item; blank lines separate paragraphs. Fields belonging to another page are rejected by request validation and excluded by the save action.

Use Data struktur (referensi) to edit the four public management references, descriptions, parent/division relationships and portraits. This does not edit account records. Banner/portrait upload, replacement, removal, saved preview and pre-save composition preview reuse the existing CMS, image validation, authenticated preview and public-media disk. Horizontal/vertical controls set the focal point using percentages. Crop is visual: original bytes are not rewritten. Old uploads are retained. Allowed images remain JPG/PNG/WebP up to 4 MB, with extension/MIME/dimension checks. Public asset requests recheck publication/active state and validate the media namespace.

An explicit, repeatable import is available:

```powershell
php artisan lpka:profile-content --actor=1
```

This is a deliberate content import from the owner's supplied brief, not an automatic startup or seeder reset. It overwrites those supplied text fields if explicitly rerun after later administrator edits. It leaves photos, focal positions and all unrelated records alone, except initial reuse of a valid home photograph when the about banner is empty. Missing/ambiguous references fail the transaction. Mutations use the existing CMS authorization and audit mechanism. An old WR III reference, if present and without dependent children after reparenting, is deactivated rather than deleted. No university-wide structure is changed.

The local environment and actual MySQL connection were checked before applying the additive migration and content. Target: `local`, loopback MySQL database `lpka_umtas`. Original row hashes matched immediately after the migration. Content then updated the existing three page IDs and four management IDs; it did not create duplicate management rows. The initial operation recorded eight changes (seven content records plus reuse of the banner); the repeat recorded zero changes and no extra audit rows.

Preservation checks: **58 unrelated tables / 249 rows unchanged**, all earlier audit rows unchanged, and all **8 existing public-media files** unchanged by SHA-256. The original 61-table / 452-row inventory was preserved by the migration before the requested CMS text updates. Existing Head/PMB portraits remain attached; KWI/KAL use initials until authentic portraits are supplied. No file was copied or removed. The guarded before/after CMS/hash report is outside Git:

`C:/Users/lenovo/AppData/Local/Temp/lpka-profile-preservation-20261022-001706.json`

Migration `2026_10_22_000003_extend_public_profile_content.php` succeeded in development batch **28** and adds nullable page content/banner columns and bounded UI focal positions, plus organization descriptions/positions. It does not drop or rewrite existing columns. New page banner references join the existing backup reference audit conditionally, so older generations without this optional column remain supported. The existing public seeder's division references are matched by parent/division rather than abbreviated display position, preventing duplicates after official full titles are applied. It preserves edited content.

## Management spelling differences for confirmation

The supplied names and credentials are used exactly. Previous CMS references differed as follows:

| Reference | Previous local text | Supplied text applied |
| --- | --- | --- |
| Head | Ir. Muhammad Taufiq M.Kom | Ir. Muhammad Taufiq, M.Kom |
| PMB | Indra Gunawan, MSN., Ph.D. | Indra Gunawan, MSN., Ph.D |
| Division titles | Kepala Bagian PMB/KWI/KAL | Full titles supplied by the owner |
| KWI / KAL names | Empty | Endah Nurmahmudah, S.Si., MM / Neni Sholihat, M.Psi |

These are differences from local CMS data, not a claim that current official appointments have independently been verified. Institutional review should confirm spelling/titles before external release. Accounts, division master names, roles and grants were not changed to match CMS titles.

## Verification

New coverage: **15 feature cases** and **4 JavaScript cases** for exact content, idempotent import, preservation, ambiguous-reference rollback, navigation/legacy redirect, chart hierarchy, complete escaped text, banner/portrait upload/position/removal, publication boundaries, invalid media/coordinates, role/guest denial, command guards, audit failure rollback, crop preview, object URL cleanup, pointer/keyboard behavior and reduced motion.

Existing route/navigation and static-chart expectations were updated to the requested three-page navigation and always-present interactive chart. Publication, privacy, original-file retention, division and authorization assertions are retained. The first focused run exposed missing shared navigation data on the new view; registering it with the existing public view composer fixed the root cause. No tests were skipped or disabled.

| Check | Final result |
| --- | --- |
| Focused new Profile/CMS SQLite cases | PASS: 15 tests, 214 assertions, 10.309 s. |
| Full Laravel SQLite regression | PASS: 1,326 tests, zero failed, 9,588 assertions, 629.763 s. SQLite remains unchanged. |
| JavaScript | PASS: 63 tests, zero failed/skipped, 4.689 s. |
| Pint | PASS. |
| PHPStan | PASS, zero errors; no new baseline or ignore. |
| Local HTTP routes/media | Three profile URLs HTTP 200; configured banner and both existing management portraits HTTP 200. Production CSS HTTP 200 and contains the profile/intro-photo styles. |
| Isolated MySQL profile/CMS regressions | PASS: 60 tests, zero failed, 542 assertions, 68.879 s. Configured and actual database guarded as `lpka_umtas_testing`. |
| Development migration | PASS, batch 28; existing rows unchanged before content import. |
| Final preservation check | PASS: 58 unrelated tables and 8 media files unchanged; one active Super Admin, three published profile pages and four active management references. |
| Production frontend build (`npm.cmd run build`) | PASS, 42 modules, 8.85 s. Existing plugin timing notice is non-blocking. |
| `git diff --check` | PASS after the final documentation update. |
| Git safety | `qa/v1`, zero staged files; existing dirty tree preserved. No commit/push/merge. |

Tests ran sequentially across SQLite and isolated MySQL to avoid shared fake-storage conflicts. Build ran after both suites. Laravel runs used PHP 8.4 and a 512 MB memory limit; `npm.cmd` invokes the normal build script under the existing PowerShell restriction.

## Manual visual checklist and limitations

The browser automation inventory returned `apps: []`, `browsers: []`; an explicit tab attempt returned `Browser is not available: iab`. Interactive desktop/mobile visual QA is pending; rendered feature responses do not replace it.

- Review the three pages at 360/390/768/1440 px: wrapping, chart connectors, portrait crop, hero contrast and no horizontal overflow.
- Open the three-item Profil dropdown with pointer, keyboard and touch; follow cross-page links and the old Visi & Misi URL.
- Check exact management names/titles, current authentic photographs and official banner provenance.
- In CMS, preview a new banner/portrait, change both focal controls, save, replace and remove. Confirm originals are retained and a missing photo produces initials.
- Inspect all five goals, eight activities, five functions and ten complete programs, including the reporting duty to WR III.
- Check reduced-motion mode, chart disclosures, keyboard focus and the existing floating WhatsApp/mobile navigation interaction.

KWI/KAL photos remain to be supplied. No online image search, generated portrait, photo provenance claim, destructive migration, production readiness claim or unrelated module redesign is included.

## File inventory

Created:

- `app/Actions/PublicWebsite/PopulatePublicProfileAction.php`
- `app/Console/Commands/PopulatePublicProfileCommand.php`
- `app/Services/PublicWebsite/PublicProfileContent.php`
- `database/migrations/2026_10_22_000003_extend_public_profile_content.php`
- `resources/css/public-profile.css`
- `resources/js/public-profile.js`
- `resources/views/public/profile.blade.php`
- `resources/views/public/profile-tree.blade.php`
- `resources/views/public-content/profile-preview.blade.php`
- `tests/Feature/PublicWebsite/PublicProfileTest.php`
- `tests/Frontend/PublicProfileTest.mjs`
- `docs/PUBLIC_PROFILE_REDESIGN.md`

Modified for this task (all pre-existing workspace work retained):

- `app/Actions/PublicWebsite/SavePublicContentAction.php`
- `app/Http/Controllers/PublicWebsite/PublicAssetController.php`
- `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php`
- `app/Http/Requests/PublicWebsite/SavePublicContentRequest.php`
- `app/Models/Page.php`
- `app/Models/OrganizationMember.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/PublicWebsite/PublicContentRegistry.php`
- `app/Services/Backup/BackupFileReferences.php`
- `database/seeders/PublicWebsiteSeeder.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/components/public-division-icon.blade.php`
- `resources/views/public/navigation.blade.php`
- `resources/views/public-content/form.blade.php`
- `routes/public-website.php`
- `tests/Feature/Design/PublicPagesDesignTest.php`
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`
- `tests/Feature/RevisionV1/PublicContentTest.php`

One additive migration; no new seeder, permission, role or dependency. Recommended next action is institution/content review and the manual visual checklist, then a separately authorized release decision.