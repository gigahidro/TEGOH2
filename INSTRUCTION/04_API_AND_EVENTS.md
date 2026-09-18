# API Endpoints & Real-time Event Specs

## 1. Authentication (Sanctum)
- `POST /api/v1/auth/google`: Login/Register via Google Identity Token.
  - Payload: `{ "id_token": "string", "role": "STUDENT" | "TUTOR" }`
  - Response: `{ "token": "sanctum_plain_token", "user": { ... } }`
- `POST /api/v1/auth/logout`: Revoke active token.

## 2. Master & Zonasi
- `GET /api/v1/districts?city=Surakarta`: Daftar kecamatan aktif untuk dropdown filter.
- `GET /api/v1/tutors?district_id=10&subject=Matematika&sort=rating_desc`: Pencarian tentor.
- `GET /api/v1/tutors/{id}`: Profil lengkap, area kecamatan ajar, dan slot jadwal.

## 3. Booking Engine & Lock
- `POST /api/v1/bookings`: Pemesanan sesi baru & inisialisasi pembayaran.
  - Pre-condition: Redis Lock `lock:tutor:{id}:{date}:{time}` via `BookingLockService`.
  - Response: `{ "booking": { ... }, "snap_token": "midtrans_token", "redirect_url": "..." }`
- `POST /api/v1/bookings/{id}/checkin`: Tentor generate/konfirmasi PIN kehadiran.
  - Response: `{ "checkin_pin": "483920", "checked_in_at": "ISO" }`
- `POST /api/v1/bookings/{id}/confirm`: Murid/tentor konfirmasi selesai sesi (input PIN pihak lain).
  - Payload: `{ "pin": "483920" }`
  - Behavior: begitu `student_confirmed_at` & `tutor_confirmed_at` terisi keduanya, status
    -> `COMPLETED`, escrow dilepas ke `wallet_balance` tentor.

## 4. Payment Webhook
- `POST /api/v1/webhooks/payment/midtrans`:
  - Validasi Signature Key Midtrans.
  - Update `transactions.payment_status` -> `SETTLED`, `bookings.status` -> `PAID`.
  - Release Redis Lock dan broadcast `BookingStatusUpdatedEvent`.

## 5. Materi & Bank Soal (read-only untuk Murid & Tentor, tulis khusus Admin)

**Untuk Murid & Tentor (mobile, Sanctum token, role STUDENT|TUTOR):**
```
GET /api/v1/materials?category=BANK_SOAL&subject=Matematika&level=SMA
GET /api/v1/materials/{id}/download
  Response: { "download_url": "signed-url", "expires_in": 600 }
```
Kedua endpoint ini **read-only** — tidak ada endpoint create/update/delete di namespace `/api/v1`
untuk role selain Admin.

**Untuk Admin (web/Inertia, session auth, role ADMIN):**
```
POST   /admin/materials         (multipart/form-data: file, title, subject_name, category,
                                  education_level, description)
PUT    /admin/materials/{id}
DELETE /admin/materials/{id}
GET    /admin/materials         (list + filter untuk CMS)
```
Route Admin ini ada di `routes/web.php` (Inertia), bukan `routes/api.php`, karena dikelola
lewat portal admin, bukan dikonsumsi langsung oleh Flutter.

## 6. Reviews
- `POST /api/v1/bookings/{id}/review` (role STUDENT, hanya jika status `COMPLETED`)
  - Payload: `{ "rating": 5, "comment": "Pengajarannya jelas" }`
- `GET /api/v1/tutors/{id}/reviews`

## 7. Payouts
- `POST /api/v1/payouts` (role TUTOR)
  - Payload: `{ "amount": 250000, "bank_name": "BCA", "bank_account_number": "...", "bank_account_name": "..." }`
  - Pre-condition: `amount <= tutor_profiles.wallet_balance`.
- `GET /api/v1/payouts`: Riwayat pengajuan payout milik tentor.
- `POST /admin/payouts/{id}/process` (role ADMIN, web/Inertia): Approve/reject.

## 8. Disputes
- `POST /api/v1/bookings/{id}/dispute` (role STUDENT | TUTOR)
  - Payload: `{ "reason": "Tentor tidak hadir sesuai jadwal" }`
  - Behavior: status booking -> `DISPUTED`, escrow tetap `HELD`.
- `POST /admin/disputes/{id}/resolve` (role ADMIN, web/Inertia)
  - Payload: `{ "resolution": "RESOLVED_REFUND" | "RESOLVED_RELEASE", "note": "..." }`

## 9. Real-time Events (Laravel Reverb)
- **Channel**: `private-booking.{bookingId}`
- **Event**: `NewChatMessageEvent`
  - Payload: `{ "message_id": "uuid", "sender_id": "uuid", "message": "string", "timestamp": "ISO" }`
- **Channel**: `private-user.{userId}`
  - Event: `BookingStatusUpdatedEvent`
  - Payload: `{ "booking_id": "uuid", "new_status": "PAID" | "CONFIRMED_BY_TUTOR" | "COMPLETED" | "DISPUTED" }`
