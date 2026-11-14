# Agent Instructions & Implementation Guidelines

You are an expert full-stack engineer implementing this tutoring marketplace. You MUST follow
these strict technical rules:

## 1. Backend Architecture Rules (Laravel 13)
- **Single Responsibility Actions**: business logic goes in `app/Actions/{Domain}/{ActionName}.php`,
  invoked by both Inertia controllers and API controllers.
- **PHP version**: Target PHP 8.3+ (Laravel 13 requirement).
- **URL Validation**: Every Google Maps input MUST be validated with:
  `^https?:\/\/(www\.)?(google\.com\/maps|maps\.google\.com|maps\.app\.goo\.gl|goo\.gl\/maps)\/.+$`
- **Concurrency & Locking**: wrap booking slot verification in a Redis lock
  (`Cache::lock("booking:tutor:{$id}:{$date}:{$slot}", 900)->get(...)`) or
  `DB::transaction` with `lockForUpdate()`.
- **Resource Standardization**: always use `JsonResource` for API responses. NEVER expose
  `storage_key` raw — only via signed URLs generated on-demand.
- **Status enum flexibility**: on MySQL, implement `status` as `VARCHAR` backed by a PHP Enum
  class rather than native DB `ENUM`.
- **Primary Keys**: Use `UUID` (string) for ALL primary keys across ALL tables, not auto-increment integers.
  Models must use the `HasUuids` trait.

## 2. Materials & Question Bank — Admin-Only Write, Everyone-Else Read-Only
- **This is a strict authorization rule, not just a UI convention.** Enforce it at the
  Policy/Gate level, not only by hiding buttons in the UI:
  - `MaterialPolicy::create/update/delete` -> `true` ONLY if `$user->role === 'ADMIN'`.
  - `MaterialPolicy::viewAny/view` -> `true` for `STUDENT`, `TUTOR`, and `ADMIN`.
- The `materials` table has NO `tutor_id` — do not build any tutor-facing upload UI or API
  route for materials/bank soal. Tutor and Student both consume the SAME read-only
  `GET /api/v1/materials` and `GET /api/v1/materials/{id}/download` endpoints.
- Seluruh endpoint mutasi Admin (`POST/PUT/DELETE`) dilayani melalui REST API di `routes/api.php` di bawah prefix `/api/admin/*` menggunakan autentikasi Sanctum dan `AdminApiMiddleware`.
- `UploadMaterialAction`, `UpdateMaterialAction`, `DeleteMaterialAction` di
  `app/Actions/Materials/` dipanggil melalui `AdminMaterialController` API.

## 3. Frontend Architecture Rules (Inertia.js & Vue 3 / Dart Flutter)
- **Props Passing**: rely on Inertia server-side props; avoid client-side Axios calls to API
  routes except for debounced search.
- **Admin App**: dibangun menggunakan **Dart / Flutter (`tegoh_admin_mobile`)** — verifikasi KYC tentor, validasi payout, resolusi sengketa/dispute, moderasi bank soal/materi, dan verifikasi mutasi dompet admin dikelola langsung dari aplikasi Flutter Admin.
- **Student & Tutor Web Dashboards**: build with **Inertia.js/Vue 3**. Must support the same core 
  features as the mobile apps (booking, schedule management, check-in, material read-only view).
- **UI/UX Design Rules**: The application uses a **Light Theme** (`bg-slate-50`). Primary color is 
  Steel Blue (`#6981A4`) and secondary/accent color is Pale Yellow (`#E5DB91`). Use these exact 
  hex codes. For mobile web views (`sm:hidden`), always use an App-like Bottom Navigation Bar 
  instead of a top Hamburger menu.

## 4. Mobile Architecture Rules (Flutter)
- **Deep Linking**: no Map SDK in Flutter — use `url_launcher` with
  `LaunchMode.externalApplication` for "Buka Rute di Google Maps".
- **State Management**: BLoC or Riverpod, UI screens separated from business logic.
- **Secure Token Storage**: Sanctum Bearer token via `flutter_secure_storage`; Dio interceptor
  attaches `Authorization: Bearer <token>`.
- **WebSockets**: `pusher_channels_flutter` connecting to Laravel Reverb.
- **Materials feature (`features/materials/`)**: ONE shared screen/module used identically by
  both the Student dashboard and the Tutor dashboard — same navbar item, same API calls, purely
  a content browser/downloader (list, filter by category/subject, download via signed URL,
  in-app PDF viewer). Do NOT build any upload/edit UI here.

## 5. Object Storage Rules (Cloudflare R2)
- Dedicated `r2` disk in `config/filesystems.php`, `s3` driver.
- NEVER store a public/permanent URL — only `storage_key`, resolved to a `temporaryUrl()` on
  request.
- Enforce file type whitelist (PDF primary) and max file size in the Admin FormRequest.

## 6. Business Logic Rules — Completion, Review, Payout, Dispute
- **Session completion**: booking -> `COMPLETED` only when BOTH `student_confirmed_at` and
  `tutor_confirmed_at` are set. `CompleteBookingAction` then releases escrow into
  `tutor_profiles.wallet_balance`.
- **Reviews**: allow `POST /bookings/{id}/review` only when status is `COMPLETED` and no review
  exists yet (`reviews.booking_id` unique). Recalculate `rating_avg`/`total_reviews` atomically.
- **Payouts**: validate `amount <= wallet_balance` at request time; deduct from `wallet_balance`
  only when Admin marks the payout `COMPLETED`.
- **Disputes**: raising one moves booking to `DISPUTED` and blocks any pending escrow release
  until Admin resolves via `RESOLVED_REFUND` or `RESOLVED_RELEASE`.

## 7. Scope Note
- MVP target audience is **SMA (senior high school) students only** — `education_level` on
  `materials` defaults to `'SMA'`. Do not build SD/SMP-specific UI or filtering logic yet;
  keep the field generic enough to extend later without a schema rewrite.
