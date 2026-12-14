# Public visual refinement — homepage, profiles and supporting staff

Implemented on `qa/v1`, 22 October 2026, following the owner's public UI/UX refinement brief. The existing dirty working tree is preserved. Scope is the public homepage, three profile pages, shared public mobile navigation presentation, and one editable public staff reference. No commit, push or merge.

## Visual changes

- The homepage keeps its CMS photograph, greeting, agenda, news and ORMAWA. A two-panel introduction/service overview and database-driven division panels give the content a clearer reading rhythm. The homepage previews at most three active public services in deterministic name/ID order; the catalogue remains the full destination. Links open existing service detail pages and do not create a new intake path or alter readiness/workflow rules.
- The mobile home hero uses one photo composition under a navy overlay, readable white copy and the existing Ajukan Layanan / Tentang LPKA actions. It no longer splits an unshaded image strip from the headline. No fictional photo or activity content is added.
- Large repeated logos were removed from all three profile heroes. The official header/footer logo files remain untouched and retain their proportions. Profile heroes focus on title, photograph and breadcrumb.
- About content uses an introduction panel, five numbered/icon goal panels, a contrasting division panel and bounded activity blocks. All previously supplied text remains in the database and is still CMS editable.
- The organization chart uses bordered portrait panels, hierarchy connectors and a separate supporting-staff row after the three division heads. Descriptions retain native keyboard/touch disclosures and fine-pointer hover enhancement. Mobile stacks cards vertically.
- Functions use five grouped panels; all ten head programs remain available in native disclosures with clear open/focus states. No reporting obligation is rewritten.
- The mobile header keeps a compact official logo and institution identity. Its native menu panel opens beneath the header without moving the entire header into another row. It has bounded scrolling, adequate touch targets and existing one-category/open, outside-click, link-click and Escape dismissal behavior. It remains a non-modal menu, usable without JavaScript.
- The existing WhatsApp button keeps its configured contact/message behavior, reserved page spacing, safe-area positioning and hiding while the mobile menu is open. Its mobile presentation is slightly smaller and quieter. There is no WhatsApp/API/backend change.
- Panels use navy, warm neutral backgrounds, thin borders and restrained 8–10 px corners. No fabricated statistics, excessive animation, new UI library or generated imagery is used. Mobile rules cover narrow viewports; reduced-motion rules suppress menu animation and optional transitions.

## Staff is public content, not a new account role

`EnsurePublicStaffAction` reuses `OrganizationMember`, existing parent/division relationships, CMS authorization, transactional saves and safe audit logging. It creates a neutral **Staf LPKA** position with no invented person or photograph. The initial name is null, and the visual fallback uses the position and initials. Existing matching supporting content is retained, including administrator edits and inactive state; repeating initialization adds no row or audit event.

Presentation assumption: a child reference with a division is a division branch; a child reference without a division is a supporting position under its recorded parent. Supporting cards are placed after division branches. The visible caption explicitly states the actual parent's coordination, avoiding an assertion that the three division heads jointly supervise staff. This reuses the existing hierarchy without a new schema field or account-role inference.

Use Website Publik → Data struktur (referensi) → Staf LPKA → Edit. Set the actual name, position, description, portrait/focal position and active state. Choose Kepala LPKA as parent and leave Bagian empty for institutional supporting staff. A short form hint explains that placement. Do not create an authentication role for this public reference.

## Local data preservation

A guarded local application call initialized the staff row after checking environment `local`, loopback MySQL and actual `SELECT DATABASE() = lpka_umtas`. It used the existing verified, active authorized Super Admin as the audit actor.

Result: new organization reference **ID 6**, parent **ID 2** (existing Kepala LPKA), division null. Four old organization records, all **59 other tables / 254 rows**, historical audit prefix and all **8 media files** remained identical. Exactly one administrative audit row was appended. A repeat returned the same record and appended no event. No account was created or edited.

Before/after hashes and old CMS references were retained outside Git:

`C:/Users/lenovo/AppData/Local/Temp/lpka-visual-refinement-preservation-20261022-005806.json`

No migration, seeder, role, permission or dependency is added. Existing CMS page text, institution settings, service master, requirements, workflows, submission/Proposal/LPJ records, correspondence, tasks and archives are unchanged. Public homepage queries read only the same published scopes used elsewhere.

## Tests and verification

New feature coverage: **9 cases** for staff idempotence/editing/photo/placement/deactivation, preservation of existing references/accounts/pages/roles, nonadministrator denial, audit failure rollback, bounded published homepage sources, inactive/private-service/division suppression, complete profile headings/disclosures and absence of repeated hero logos.

The first focused run found two fixture/expectation mismatches: a new test inadvertently created extra active division fixtures, and the old homepage test prohibited any service preview. Fixtures now explicitly use the intended master division. The old test now verifies the requested three-service bound and exclusion of the fourth, while retaining publication, private-data, chronology and complete-catalogue assertions. No assertion is disabled or test skipped.

| Check | Result |
| --- | --- |
| Relevant SQLite feature regressions | PASS: 234 tests, zero failed, 2,011 assertions, 43.167 s. |
| Isolated MySQL | PASS: 39 tests, zero failed, 473 assertions, 65.158 s. Configured and actual target guarded as `lpka_umtas_testing`. |
| JavaScript | PASS: 63 tests, zero failed/skipped, 2.614 s. Existing public navigation behavior is included. |
| Pint | PASS. |
| PHPStan | PASS, zero errors. No new ignore/baseline. |
| Local HTTP | Homepage and all three profiles HTTP 200. No repeated main-content logo; staff visible in structure. |
| Production frontend build | PASS: 42 modules, 9.30 s (`npm.cmd run build`). Existing plugin timing notice is non-blocking. |
| `git diff --check` | PASS after final documentation update. |
| Git safety | Branch `qa/v1`, zero staged files; no commit/push/merge. |

This is a focused regression run for this revision; the full suite was not rerun and its earlier results are not presented as verification of this revision. Database suites ran sequentially to avoid shared fake-storage conflicts. The production build followed both suites. PHP verification used PHP 8.4 and a 512 MB test/static-analysis memory limit. The served production stylesheet responds HTTP 200 and includes the home-panel, supporting-row and mobile-menu styles.

## Manual QA remaining

The browser inventory returned `apps: []`, `browsers: []`. Interactive desktop/mobile visual QA is pending. HTTP and rendered feature checks do not replace viewport screenshots or actual device inspection.

- Review homepage and all three profiles at 320, 360, 390, 768 and 1440 px. Check hero photo crop, text contrast, panel rhythm and horizontal overflow.
- Open mobile navigation, scroll its long contents, switch categories, follow nested links and dismiss with outside click/Escape. Confirm header placement and WhatsApp overlap behavior.
- Check all five goals, eight activities, five functions and ten full programs remain readable; test disclosures with keyboard and touch and with reduced motion enabled.
- Verify Head → PMB/KWI/KAL → supporting staff visual order and the explicit coordination caption. Staff name/photo are intentionally not invented.
- Edit the staff reference in CMS with an approved real name/photo, preview both crop axes, save, deactivate and restore active state. Existing publication and upload validation still apply.
- Existing KWI/KAL portrait availability and institutional spelling/title confirmation from `PUBLIC_PROFILE_REDESIGN.md` remain pending.

## File inventory

Created:

- `app/Actions/PublicWebsite/EnsurePublicStaffAction.php`
- `resources/views/public/home/overview.blade.php`
- `resources/views/public/home/divisions.blade.php`
- `resources/css/public-refinement.css`
- `tests/Feature/PublicWebsite/PublicVisualRefinementTest.php`
- `docs/PUBLIC_VISUAL_REFINEMENT.md`

Modified:

- `app/Services/PublicWebsite/PublicSiteQuery.php`: bounded public homepage overview queries.
- `resources/css/app.css`: scoped refinement stylesheet import.
- `resources/views/public/home.blade.php`: overview/division panels among existing sections.
- `resources/views/public/profile.blade.php`: remove repeated hero logo and identify content panels.
- `resources/views/public/profile-tree.blade.php`: supporting row and position/initial fallback.
- `resources/views/public-content/form.blade.php`: brief staff-placement help.
- `tests/Feature/PublicWebsite/PublicWebsiteTest.php`: requested public service-preview expectation.
- `tests/Feature/PublicWebsite/PublicProfileTest.php`: header-only logo expectation after hero-logo removal.
- `tests/Feature/RevisionV1/PublicContentTest.php`: bounded previews and retained catalogue/privacy assertions.

Recommended next step: review the implemented pages on real desktop/mobile browsers, then supply the actual staff identity/photo through CMS. Core operational module work is outside this revision.
