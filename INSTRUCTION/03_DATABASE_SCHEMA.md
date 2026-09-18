# Database Schema & Migrations (PostgreSQL)

> Alternatif MySQL: ganti `UUID` dengan `CHAR(36)` (helper migration `->uuid()` Laravel sudah
> portable), `JSONB` menjadi `JSON`, dan pertimbangkan `VARCHAR` + Enum class Laravel alih-alih
> native `ENUM` untuk kolom `status` yang kemungkinan sering bertambah pilihan.

## 1. Tables Overview

### users
- `id`: UUID (PK)
- `name`: VARCHAR(150)
- `email`: VARCHAR(150) (UNIQUE)
- `phone`: VARCHAR(20) (NULLABLE)
- `avatar_url`: TEXT (NULLABLE)
- `role`: ENUM('STUDENT', 'TUTOR', 'ADMIN')
- `status`: ENUM('ACTIVE', 'SUSPENDED', 'PENDING_VERIFICATION') (DEFAULT: 'ACTIVE')
- `google_id`: VARCHAR(100) (UNIQUE, NULLABLE)
- `created_at`, `updated_at`: TIMESTAMP WITH TIME ZONE

### tutor_profiles
- `id`: UUID (PK)
- `user_id`: UUID (FK -> users.id, ON DELETE CASCADE)
- `university`: VARCHAR(150)
- `major`: VARCHAR(150)
- `semester`: INTEGER
- `student_card_url`: TEXT (KTM image storage key)
- `bio`: TEXT (NULLABLE)
- `hourly_rate`: DECIMAL(12, 2)
- `verification_status`: ENUM('PENDING', 'APPROVED', 'REJECTED') (DEFAULT: 'PENDING')
- `verification_note`: TEXT (NULLABLE)
- `verified_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)
- `rating_avg`: DECIMAL(3, 2) (DEFAULT: 0.00)
- `total_reviews`: INTEGER (DEFAULT: 0)
- `wallet_balance`: DECIMAL(12, 2) (DEFAULT: 0.00)

### coverage_districts
- `id`: BIGSERIAL (PK)
- `province`: VARCHAR(100)
- `city`: VARCHAR(100)
- `district_name`: VARCHAR(100)
- `is_active`: BOOLEAN (DEFAULT: true)
- *Index*: `(city, district_name)`

### tutor_coverage_areas
- `id`: UUID (PK)
- `tutor_id`: UUID (FK -> tutor_profiles.id, ON DELETE CASCADE)
- `district_id`: BIGINT (FK -> coverage_districts.id, ON DELETE CASCADE)
- *Unique Constraint*: `(tutor_id, district_id)`

### availability_slots
- `id`: UUID (PK)
- `tutor_id`: UUID (FK -> tutor_profiles.id, ON DELETE CASCADE)
- `day_of_week`: SMALLINT (0 = Sunday, 6 = Saturday)
- `start_time`: TIME
- `end_time`: TIME
- `is_active`: BOOLEAN (DEFAULT: true)

### bookings
- `id`: UUID (PK)
- `booking_code`: VARCHAR(30) (UNIQUE)
- `student_id`: UUID (FK -> users.id)
- `tutor_id`: UUID (FK -> tutor_profiles.id)
- `district_id`: BIGINT (FK -> coverage_districts.id)
- `subject_name`: VARCHAR(100)
- `learning_address`: TEXT
- `gmaps_link`: TEXT
- `address_notes`: TEXT (NULLABLE)
- `scheduled_date`: DATE
- `start_time`: TIME
- `end_time`: TIME
- `total_hours`: DECIMAL(4, 2)
- `total_amount`: DECIMAL(12, 2)
- `platform_fee`: DECIMAL(12, 2)
- `tutor_earnings`: DECIMAL(12, 2)
- `status`: ENUM('PENDING_PAYMENT', 'PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED', 'REFUNDED', 'DISPUTED')
- `checkin_pin`: VARCHAR(6) (NULLABLE)
- `checked_in_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)
- `student_confirmed_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)
- `tutor_confirmed_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)
- `created_at`, `updated_at`: TIMESTAMP WITH TIME ZONE

### transactions
- `id`: UUID (PK)
- `booking_id`: UUID (FK -> bookings.id, ON DELETE CASCADE)
- `payment_gateway_ref`: VARCHAR(100)
- `payment_method`: VARCHAR(50) (NULLABLE)
- `amount`: DECIMAL(12, 2)
- `payment_status`: ENUM('UNPAID', 'SETTLED', 'EXPIRED', 'FAILED')
- `escrow_status`: ENUM('HELD', 'DISBURSED', 'REFUNDED') (DEFAULT: 'HELD')
- `paid_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)
- `disbursed_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)

### chat_messages
- `id`: UUID (PK)
- `booking_id`: UUID (FK -> bookings.id)
- `sender_id`: UUID (FK -> users.id)
- `message`: TEXT
- `attachment_url`: TEXT (NULLABLE)
- `is_read`: BOOLEAN (DEFAULT: false)
- `created_at`: TIMESTAMP WITH TIME ZONE

### materials
> Konten Materi & Bank Soal — dikelola **eksklusif oleh Admin**. Tidak ada `tutor_id`;
> murid dan tentor hanya punya akses baca (lihat aturan otorisasi di `05_AGENT_RULES.md`).
- `id`: UUID (PK)
- `uploaded_by`: UUID (FK -> users.id, role harus ADMIN)
- `subject_name`: VARCHAR(100)
- `title`: VARCHAR(200)
- `category`: ENUM('MATERI', 'BANK_SOAL')
- `education_level`: VARCHAR(20) (DEFAULT: 'SMA')   -- siap diperluas ke SMP/SD nanti
- `description`: TEXT (NULLABLE)
- `storage_key`: TEXT (R2 object key, bukan URL publik)
- `file_type`: ENUM('PDF', 'SLIDE', 'DOCUMENT')
- `file_size_kb`: INTEGER (NULLABLE)
- `download_count`: INTEGER (DEFAULT: 0)
- `created_at`, `updated_at`: TIMESTAMP WITH TIME ZONE
- *Index*: `(category, education_level, subject_name)`

### reviews
- `id`: UUID (PK)
- `booking_id`: UUID (FK -> bookings.id, ON DELETE CASCADE, UNIQUE)
- `student_id`: UUID (FK -> users.id)
- `tutor_id`: UUID (FK -> tutor_profiles.id)
- `rating`: SMALLINT (1-5)
- `comment`: TEXT (NULLABLE)
- `created_at`: TIMESTAMP WITH TIME ZONE

### payouts
- `id`: UUID (PK)
- `tutor_id`: UUID (FK -> tutor_profiles.id, ON DELETE CASCADE)
- `amount`: DECIMAL(12, 2)
- `bank_name`: VARCHAR(100)
- `bank_account_number`: VARCHAR(50)
- `bank_account_name`: VARCHAR(150)
- `status`: ENUM('PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED') (DEFAULT: 'PENDING')
- `rejection_note`: TEXT (NULLABLE)
- `requested_at`: TIMESTAMP WITH TIME ZONE
- `processed_at`: TIMESTAMP WITH TIME ZONE (NULLABLE)

### disputes
- `id`: UUID (PK)
- `booking_id`: UUID (FK -> bookings.id, ON DELETE CASCADE)
- `raised_by`: UUID (FK -> users.id)
- `reason`: TEXT
- `status`: ENUM('OPEN', 'UNDER_REVIEW', 'RESOLVED_REFUND', 'RESOLVED_RELEASE', 'REJECTED') (DEFAULT: 'OPEN')
- `admin_id`: UUID (FK -> users.id, NULLABLE)
- `resolution_note`: TEXT (NULLABLE)
- `created_at`, `resolved_at`: TIMESTAMP WITH TIME ZONE (resolved_at NULLABLE)
