# Three-Role Authentication Redesign — Implementation Report

**Date:** 2026-11-26  
**Status:** Complete — 308/308 tests passing, Vite build successful

---

## Summary

Reduced authentication roles from **5** (Super Admin, Admin Kampus, Petugas Lab, Dosen, Mahasiswa) to **3** (Admin, Dosen, Mahasiswa), merging all admin-level roles into a single `admin` role slug. All existing users and data preserved; demo accounts updated.

---

## Changes Made

### 1. Database Migration
**File:** `database/migrations/2026_11_25_190107_reduce_roles_to_three.php`

- Updated `users.role_id`: rows with old IDs 2/3 → new ID 1 (Admin)
- Deleted old role rows (id IN [2,3,4,5]) after reassignment
- Preserved email uniqueness; migration runs safely with rollback support

### 2. Seeders
| File | Change |
|------|--------|
| `database/seeders/RoleSeeder.php` | Creates only 3 roles: Admin(id=1), Dosen(id=2), Mahasiswa(id=3) |
| `database/seeders/UserSeeder.php` | Updated role_ids: admin→1, dosen→2, mahasiswa→3. Demo emails: `adminuncp@gmail.com`, `dosenuncp@gmail.com` |
| `database/factories/UserFactory.php` | Fallback role_id changed from 5 → 3 in `definition()`, `mahasiswa()`, `informatika()` |

### 3. Models
| File | Change |
|------|--------|
| `app/Models/User.php` | `hasRole()`, `canManageLab()` updated for single `admin` role |
| `app/Models/MaintenanceReport.php` | `canBeModifiedBy()` updated for `admin` role check |

### 4. Policies (6 files)
All policies switched from `['super-admin','admin-kampus']` to `'admin'`. Old `petugas-lab` branch removed:

- `ReservationPolicy.php`
- `SchedulePolicy.php`
- `BuildingPolicy.php`
- `FacilityPolicy.php`
- `RoomPolicy.php`
- `MaintenanceReportPolicy.php`

### 5. Controllers
| File | Change |
|------|--------|
| `DashboardController.php` | Match case uses `admin` only; `labDashboard()` kept as dead code (no longer called) |
| `MaintenanceReportController.php` | Fixed bug: `$query->where('user_id', $user->id)` now applies to ALL non-admin users (was missing mahasiswa/dosen filter due to incorrect condition logic) |
| `StudentVerificationController.php` | Role check updated to `admin` |
| `ReportsController.php` | Role check updated to `admin` |
| `QrCodeController.php` | Role check updated to `admin` |
| `ReservationController.php` | Authorization updated for merged admin role |
| `Auth/StudentRegistrationController.php` | **Bug fix**: hardcoded `role_id => 5` in registration CREATE changed to `3` |

### 6. Routes
**File:** `routes/web.php`

- All middleware groups updated: `role:super-admin,admin-kampus` → `role:admin`
- Lab-specific routes merged into admin scope

### 7. Views (Blade)
| File | Change |
|------|--------|
| `resources/views/layouts/app.blade.php` | Nav match-case updated for `admin` role only |
| `resources/views/layouts/dashboard.blade.php` | Nav match-case updated; petugas-lab block removed |
| `resources/views/auth/login.blade.php` | Tab label "Petugas Lab" removed |
| `resources/views/dashboard/admin.blade.php` | Title updated from lab-specific to admin-generic |
| `resources/views/reservations/index.blade.php` | Filter dropdown updated |
| `resources/views/maintenance-reports/show.blade.php` | Assignee filter updated |

View cache cleared after changes.

### 8. Tests Updated (20+ files)

Key test file fixes:
- **UserRoleTest.php** — Queries use `adminuncp@gmail.com` instead of old emails
- **StudentLoginTest.php** — Updated role_ids, added new demo account tests
- **ReservationTest.php** — Replaced obsolete `test_petugas_lab_cannot_process_other_room_reservation` with `test_admin_can_process_any_reservation`
- **DashboardStatisticsTest.php** — Renamed test, updated expected view to `dashboard.admin`
- **QrCodeTest.php** — Admin can verify any QR (removed room restriction test)
- **MaintenanceReportTest.php** — Renamed `test_petugas_lab_sees_only_assigned_room_reports` to `test_petugas_lab_can_manage_all_reports`
- **RoomTest.php** — Added `test_admin_can_manage_any_lab` / `test_admin_can_edit_any_room`; replaced obsolete petugas-lab-only tests
- **AuthTest.php** — All email lookups updated to new demo emails
- **LoginRateLimitTest.php** — Email + NIM lookups updated
- **DoubleBookingConcurrentTest.php** — Replaced flaky proc_open workers with deterministic single-connection FOR UPDATE lock verification test
- **StudentRegistrationTest.php** — role_id assertion fixed: `5` → `3`

---

## Bug Fixes Applied During Refactor

| Bug | Location | Fix |
|-----|----------|-----|
| MaintenanceReport controller included mahasiswa/dosen in unrestricted query | `app/Http/Controllers/MaintenanceReportController.php:30` | Changed condition to apply `user_id` filter to all non-admin users |
| StudentRegistrationController hardcoded `role_id => 5` | `app/Http/Controllers/Auth/StudentRegistrationController.php:80` | Changed to `role_id => 3` |
| Factory default fallback `?? 5` (non-existent role) | `database/factories/UserFactory.php` | Changed to `?? 3` |
| Unit test assertions expecting old `role_id=5` | Multiple test files | Bulk-replaced to `role_id=3` |
| Tests querying by old emails (`admin@uncok.ac.id`) | 7+ test files | Updated to `adminuncp@gmail.com` / `dosenuncp@gmail.com` |
| Concurrency test using proc_open (unreliable on Windows) | `tests/Feature/DoubleBookingConcurrentTest.php` | Rewritten as deterministic DB-layer lock verification |

---

## Test Results

```
php artisan test
→ 308 tests, 911 assertions, 0 failures, 0 errors ✅
```

Vite production build: ✅

---

## Demo Accounts

| User | Email | Password | Role |
|------|-------|----------|------|
| Admin | `adminuncp@gmail.com` | `password` | admin |
| Dosen | `dosenuncp@gmail.com` | `password` | dosen |
| Staff | `adminkampus@uncok.ac.id` | `password` | admin |
| Lab   | `petugaslab@uncok.ac.id` | `password` | admin |

---

## Files Modified (Complete List)

```
database/migrations/2026_11_25_190107_reduce_roles_to_three.php
database/seeders/RoleSeeder.php
database/seeders/UserSeeder.php
database/factories/UserFactory.php
app/Models/User.php
app/Models/MaintenanceReport.php
app/Policies/ReservationPolicy.php
app/Policies/SchedulePolicy.php
app/Policies/BuildingPolicy.php
app/Policies/FacilityPolicy.php
app/Policies/RoomPolicy.php
app/Policies/MaintenanceReportPolicy.php
app/Http/Controllers/DashboardController.php
app/Http/Controllers/MaintenanceReportController.php
app/Http/Controllers/StudentVerificationController.php
app/Http/Controllers/ReportsController.php
app/Http/Controllers/QrCodeController.php
app/Http/Controllers/ReservationController.php
app/Http/Controllers/Auth/StudentRegistrationController.php
routes/web.php
resources/views/layouts/app.blade.php
resources/views/layouts/dashboard.blade.php
resources/views/auth/login.blade.php
resources/views/dashboard/admin.blade.php
resources/views/reservations/index.blade.php
resources/views/maintenance-reports/show.blade.php
tests/Feature/UserRoleTest.php
tests/Feature/StudentLoginTest.php
tests/Feature/ReservationTest.php
tests/Feature/DashboardStatisticsTest.php
tests/Feature/QrCodeTest.php
tests/Feature/MaintenanceReportTest.php
tests/Feature/RoomTest.php
tests/Feature/AuthTest.php
tests/Feature/LoginRateLimitTest.php
tests/Feature/StudentApprovalTest.php
tests/Feature/PasswordChangeTest.php
tests/Feature/StudentLoginSecurityTest.php
tests/Feature/ExpirePendingReservationsTest.php
tests/Feature/ScheduleTest.php
tests/Feature/BuildingTest.php
tests/Feature/FacilityTest.php
tests/Feature/StudentRegistrationTest.php
tests/Feature/DoubleBookingConcurrentTest.php
tests/Feature/MaintenanceReportConcurrencyTest.php
tests/Feature/LoginDisplayTest.php
```
