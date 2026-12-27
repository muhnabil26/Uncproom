# Authorization Stage 2 — Read-Access Correction Report

**Date:** 6 December 2026
**Basis:** `C:\Users\MSI GAMING\.opencode\plan\authorization-stage-2-read-access-audit.md` (Option B)
**Scope:** Reopen read access for Gedung (Building) and Fasilitas (Facility) to every authenticated user. Mutations remain global-admin only. No other module changed. Stage 3 not started.

## 1. Result

| Actor | Buildings index/show | Facilities index | Buildings CRUD | Facilities CRUD |
|---|---|---|---|---|
| Global admin | 200 | 200 | Allowed | Allowed |
| Lab officer (admin + lab assignment) | 200, no mutation controls | 200, no mutation controls | 403 | 403 |
| Dosen | 200, no mutation controls | 200, no mutation controls | 403 | 403 |
| Mahasiswa | 200, no mutation controls | 200, no mutation controls | 403 | 403 |
| Guest | Redirect to login (401 for JSON) | Redirect to login | Redirect to login | Redirect to login |

## 2. Changes

### 2.1 Routes (`routes/web.php`)

Buildings and Facilities now follow the same split pattern already used by Rooms/Schedules:

- Read routes stay in the outer authenticated group (`auth`, `ensure.student.verified`, `must.change.password`) with no role middleware:
  - `buildings.index` (`GET /buildings`)
  - `buildings.show` (`GET /buildings/{building}`)
  - `facilities.index` (`GET /facilities`)
- Mutation routes keep `['role:admin', 'global.admin']`:
  - Buildings: `create`, `store`, `edit`, `update`, `destroy`
  - Facilities: `create`, `store`, `edit`, `update`, `destroy`
- Registration order matters: `buildings.create` is registered before `buildings/{building}` so the literal `create` segment is never captured by model binding. The first implementation attempt placed `show` before the mutation subgroup and produced 404s for `buildings.create`/`buildings.edit`; this was caught by the new test and fixed by following the Rooms pattern (index → create/store subgroup → show → edit/update/destroy subgroup).

`facilities.show` does not exist in this application and was not added. Only `facilities.index` is the read endpoint.

### 2.2 Policies (`BuildingPolicy`, `FacilityPolicy`)

- `viewAny` and `view` now return `true` for any authenticated user (policy methods are only invoked with an authenticated `User`).
- `create`, `update`, `delete` still return `$user->isGlobalAdmin()`.

### 2.3 Controllers (`BuildingController`, `FacilityController`)

- Removed the `abort_unless(... isGlobalAdmin(), 403)` guards from `BuildingController::index`, `BuildingController::show`, and `FacilityController::index`.
- Mutation actions keep their existing `can('create'|'update'|'delete', ...)` checks. Combined with the route middleware and the FormRequests below, mutations have three independent global-admin gates.

### 2.4 FormRequests (unchanged, verified)

`StoreBuildingRequest`, `UpdateBuildingRequest`, `StoreFacilityRequest`, `UpdateFacilityRequest` already authorize with `isGlobalAdmin()` from Stage 2. No change needed.

### 2.5 Views (unchanged mutation gates, layout menu filter adjusted)

- All mutation controls in `buildings/index`, `buildings/show`, and `facilities/index` were already wrapped in `@can('create'|'update'|'delete', ...)`. Non-global users now see read-only pages with no Tambah/Edit/Hapus controls. Verified by test assertions on the rendered HTML.
- `layouts/app.blade.php` and `layouts/dashboard.blade.php`: removed `buildings.index` and `facilities.index` from the `$globalOnlyRoutes` filter list. Effect:
  - Lab officers (admin role) now see the Gedung/Fasilitas menu entries again, pointing at the read-only pages.
  - Dosen/mahasiswa menus never contained these entries and are unchanged.
  - `maintenance-categories.index`, `admin.master-mahasiswa.index`, and `admin.student-verifications.index` remain hidden from non-global users.

### 2.6 Tests

- New: `tests/Feature/AuthorizationStage2ReadAccessTest.php` (6 tests, 155 assertions)
  - Global admin can read and fully manage buildings/facilities, including persisted create/update.
  - Lab officer, dosen, and mahasiswa can read index/show pages (200, correct views, no mutation controls/links), and receive 403 on every mutation endpoint (GET create/edit, POST store, PUT update, DELETE destroy), including a JSON store attempt. Database unchanged after all attempts.
  - Guest is redirected to login on read endpoints (401 JSON).
  - Policy matrix: all four actor types pass `viewAny`/`view`; only global admin passes `create`/`update`/`delete`.
  - Missing building model binding returns 404 for an authenticated mahasiswa reader.
  - Direct URLs `/buildings` and `facilities.index` work for dosen and mahasiswa.
- Updated: `tests/Feature/AuthorizationStage2GlobalOnlyTest.php` to match the corrected contract:
  - Route-middleware test now asserts mutation routes carry `global.admin`, while `buildings.index`, `buildings.show`, and `facilities.index` carry `auth` and explicitly do **not** carry `global.admin` or `role:admin`.
  - Forbidden-matrix test renamed to `test_lab_officer_dosen_and_mahasiswa_are_forbidden_from_stage2_mutations_and_remaining_modules`; read routes now asserted 200 for lab officer/dosen/mahasiswa, all mutations and the other three modules remain 403 with database-unchanged assertions.
  - Fake-lab-assignment test: buildings index now 200, facilities store still 403, `can('create', Building/Facility)` still false.
  - AJAX test: `getJson(buildings.index)` now 200 for lab officer; JSON mutations still 403.
  - Policy test renamed to `test_building_and_facility_policies_allow_authenticated_read_but_require_global_admin_for_mutations`.
  - Navigation test: lab officer dashboard now sees `/buildings` and `/facilities` (read) but not the three remaining global-only menus.

## 3. Verification

| Check | Result |
|---|---|
| `AuthorizationStage2ReadAccessTest` | 6 tests, 155 assertions — passed |
| `AuthorizationStage2GlobalOnlyTest` (updated) | 8 tests, 201 assertions — passed |
| `AuthorizationFoundationTest` (Stage 1) | 11 tests, 42 assertions — passed |
| `BuildingTest` + `FacilityTest` | 28 tests, 67 assertions — passed |
| Full suite `php -d memory_limit=512M vendor/bin/phpunit` | **524 tests, 2625 assertions — passed** |
| `vendor/bin/pint --dirty --format agent` | Passed |
| `git diff --check` | Clean |

Note: `php artisan test <path>` rejects file paths in this project setup; tests were run with `vendor/bin/phpunit` directly.

## 4. Boundaries respected

- No database, migration, seeder, account, or `lab_assignments` data changed.
- No other module's access changed: Maintenance Categories, Master Mahasiswa, and Verifikasi Mahasiswa remain fully global-admin only (routes, policies, navigation).
- Stage 3 not started. No commit/push. No reset/checkout/clean/restore. All pre-existing staged/uncommitted work preserved (`Laporan_UNCP_Room_Terbaru.docx` deletion untouched).

## 5. Residual notes

- Read pages keep their management-oriented headings/copy ("Kelola data gedung kampus") for non-admin readers. Cosmetic only; changing copy per role was out of scope for this correction.
- `BuildingPolicy::viewAny/view` returning `true` relies on authentication happening before policy evaluation (authenticated route group). This matches the audit recommendation and is locked by the guest tests.
- Pre-existing Stage 2 residual still applies: seeded `petugaslab@uncok.ac.id` has no lab assignment yet, so it remains a global admin until Stage 5.
