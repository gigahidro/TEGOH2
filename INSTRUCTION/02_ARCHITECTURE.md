# System & Code Architecture

## 1. High-Level Architecture
- **Architecture Pattern**: Hybrid Monolith with Laravel 13.
  - **Web Portal**: Monolith via Laravel + Inertia.js (Vue 3 / React) with Tailwind CSS untuk Admin, Murid, dan Tentor.
  - **Mobile Client**: Flutter (Android) consuming Laravel REST API untuk Murid dan Tentor.
  - **Real-time Engine**: Laravel Reverb (WebSocket) using Pusher protocol.
  - **Cache & Concurrency**: Redis (Session, Cache, Distributed Locks).
  - **Database**: PostgreSQL (Relational, native UUID & JSONB support).
  - **Storage**: Cloudflare R2 via Laravel Flysystem (S3-compatible driver, zero egress fee).

> **Catatan versi**: Laravel 13 (rilis 17 Maret 2026), minimum PHP 8.3, tanpa breaking changes
> dari Laravel 12 — pastikan hosting/VPS mendukung PHP 8.3+.

> **Catatan database**: Jika memilih MySQL sebagai alternatif, gunakan `CHAR(36)` untuk UUID
> (helper migration `->uuid()` Laravel portable di kedua driver), `JSON` biasa (bukan JSONB),
> dan `VARCHAR` + Enum class Laravel untuk kolom `status` yang sering bertambah pilihan.

## 2. Authentication Strategy (Laravel Sanctum Dual-Mode)
- **Web / Inertia**: Stateful Session Cookie + CSRF protection.
- **Mobile / Flutter**: Bearer Token via Laravel Sanctum Personal Access Tokens.
- **OAuth Provider**: Google Sign-In (Firebase Auth SDK di Flutter → backend verifikasi ID
  token; Socialite untuk flow redirect OAuth di web/Inertia jika diperlukan).

## 3. Object Storage Strategy (Cloudflare R2)
- Disk baru `r2` di `config/filesystems.php`, driver `s3` (R2 kompatibel S3 API).
- Database **hanya menyimpan `storage_key`** — tidak pernah URL publik permanen.
- Semua akses file lewat **signed/temporary URL**
  (`Storage::disk('r2')->temporaryUrl($key, now()->addMinutes(10))`).
- Key path convention:
  ```
  r2-bucket/
    kyc-documents/{tutor_id}/ktm.jpg        (private, admin-only)
    materials/{material_id}-{filename}.pdf  (konten milik Admin, bukan per-tentor)
  ```

## 4. Directory Structure

### Backend (Laravel 13 Hybrid Monolith)
```
backend/
├── app/
│   ├── Actions/                    # Single-Action Business Logic (Shared by Web & API)
│   │   ├── Bookings/
│   │   │   ├── CreateBookingAction.php
│   │   │   ├── ConfirmBookingAction.php
│   │   │   └── CompleteBookingAction.php
│   │   ├── Tutors/
│   │   │   ├── RegisterTutorAction.php
│   │   │   └── UpdateCoverageAreasAction.php
│   │   ├── Verification/
│   │   │   └── VerifyTutorKycAction.php
│   │   └── Materials/               # Dijalankan hanya lewat controller Admin (Web/Inertia)
│   │       ├── UploadMaterialAction.php
│   │       ├── UpdateMaterialAction.php
│   │       └── DeleteMaterialAction.php
│   ├── Events/                     # Broadcast Events (Laravel Reverb)
│   │   ├── NewChatMessageEvent.php
│   │   └── BookingStatusUpdatedEvent.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                # Endpoints for Flutter (read-only untuk materials)
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── BookingController.php
│   │   │   │   ├── ChatController.php
│   │   │   │   ├── MaterialController.php   # index/show/download saja
│   │   │   │   └── DistrictController.php
│   │   │   └── Web/                # Controllers for Inertia.js (Admin & Landing)
│   │   │       ├── AdminDashboardController.php
│   │   │       ├── TutorVerificationController.php
│   │   │       └── Admin/MaterialManagementController.php  # CRUD penuh, admin-only
│   │   ├── Requests/               # Validations (Reused across API & Web)
│   │   └── Resources/              # JsonResources for Flutter API responses
│   ├── Models/
│   │   ├── User.php
│   │   ├── TutorProfile.php
│   │   ├── CoverageDistrict.php
│   │   ├── AvailabilitySlot.php
│   │   ├── Booking.php
│   │   ├── Material.php            # tidak lagi punya tutor_id
│   │   └── Transaction.php
│   ├── Policies/
│   │   └── MaterialPolicy.php      # hanya role ADMIN yang boleh create/update/delete
│   └── Services/
│       ├── Payment/
│       │   └── MidtransPaymentService.php
│       └── Locking/
│           └── BookingLockService.php
├── routes/
│   ├── api.php                     # Sanctum Token Authenticated Routes (Flutter)
│   ├── web.php                     # Inertia Authenticated Routes (Admin/Landing)
│   └── channels.php                # Private WebSocket Authorization Channels
└── resources/js/                   # Inertia Frontend (Vue 3 / React) — termasuk Admin CMS materi
```

### Mobile (Flutter Clean Architecture / Feature-First)
```
mobile/lib/
├── core/
│   ├── constants/                  # API URLs, Theme, Assets
│   ├── network/                    # Dio Client, Auth Interceptor (Bearer Token)
│   ├── utils/                      # Google Maps URL launcher helper, Formatters
│   └── services/                   # Laravel Reverb / Pusher client, Local Storage
├── features/
│   ├── auth/                       # Login, Register, Google Sign-In
│   ├── discovery/                  # Kecamatan Selector, Tutor Filter & Listing
│   ├── booking/                    # Slot Selection, Address & GMaps Link Form, Payment
│   ├── schedule/                   # Sesi Belajar, Status Tracker, Check-in
│   ├── chat/                       # Real-time Chat Screen & Controller
│   ├── materials/                  # Menu navbar "Materi & Bank Soal" — read-only,
│   │                               # dipakai bersama oleh dashboard Murid & Tentor
│   └── profile/                    # User Profile, Saved GMaps Addresses
└── main.dart
```

## 5. Admin Panel Note
Portal operasional admin (verifikasi KYC tentor, validasi payout, resolusi sengketa/dispute, moderasi materi/bank soal, dan monitoring transaksi/escrow) dibangun sebagai aplikasi mobile mandiri menggunakan **Dart / Flutter (`tegoh_admin_mobile`)**. 
Aplikasi Flutter Admin berkomunikasi langsung dengan backend Laravel melalui REST API terproteksi Sanctum (`routes/api.php` di bawah prefix `/api/admin/*` dengan `AdminApiMiddleware`). Web admin panel (Filament) telah dinonaktifkan dan dihapus sepenuhnya demi keamanan serta mobilitas operasional tim Admin.
