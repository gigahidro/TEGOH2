# Progress & Handoff (Status: Awal September 2026)

Dokumen ini berisi rangkuman pekerjaan yang telah diselesaikan dan fitur-fitur yang masih tertunda dalam pengembangan aplikasi TEGOH. Ini berfungsi sebagai pedoman bagi AI Agent selanjutnya untuk melanjutkan pekerjaan dari titik terakhir.

## 1. Lingkungan & Keputusan Teknis Terbaru
- **Tech Stack Backend:** Laravel 11/13, MySQL, Redis, Laravel Reverb (WebSockets).
- **Tech Stack Web Frontend:** Vue 3 + Inertia.js, Tailwind CSS (Menggunakan tema terang/Light Theme berdasar logo baru: Steel Blue `#6981A4` & Pale Yellow `#E5DB91`).
- **Tech Stack Mobile:** Rencana menggunakan Flutter (API belum dirakit).
- **Admin Platform:** Menggunakan aplikasi mandiri **Dart / Flutter (`tegoh_admin_mobile`)** yang terhubung via REST API terotentikasi Sanctum (`/api/admin/*`). Web Filament telah dinonaktifkan dan dihapus sepenuhnya.
- **Database PK:** Menggunakan `UUID` untuk seluruh primary key tabel, bukan Auto-Increment.
- **Server/Hosting:** Rencana akan menggunakan Oracle Cloud Free Tier (AMD 1GB RAM atau ARM 24GB RAM).

## 2. Fitur yang Sudah Diselesaikan

### A. Autentikasi & Database
- Modifikasi tabel bawaan Laravel Breeze (`users`) menggunakan UUID. Menambahkan kolom `role`, `status`, `phone`, `avatar_url`.
- Relasi tabel lengkap (11 tabel utama: `tutor_profiles`, `coverage_districts`, `materials`, `bookings`, `transactions`, `chat_messages`, `reviews`, `payouts`, `availability_slots`).
- Seeder lengkap (`DatabaseSeeder.php`) membuat 1 Admin (`admin@tegoh.id`), 1 Murid (`budi@student.com`), dan 1 Tentor (`andi@tutor.com`), lengkap dengan data pemesanan (booking) dummy.

### B. UI/UX Web Dashboard (Inertia + Vue 3)
- **Tema & Warna:** Refaktor penuh dari Dark Mode ke Light Theme dengan palet Steel Blue dan Pale Yellow.
- **Navigasi Mobile (Bottom Navbar):** Untuk tampilan layar kecil (Mobile Web), *Top Navbar* diganti menjadi *App-like Bottom Navigation Bar* (Beranda, Cari, Jadwal, Profil, Chat).
- **Dashboard Murid (`/dashboard`):** Menampilkan sapaan, bilah pencarian besar (Search Bar), ringkasan sesi mendatang, dan rekomendasi tentor.
- **Dashboard Tentor (`/dashboard`):** Menampilkan estimasi pendapatan, status verifikasi, dan permintaan sesi terbaru (dengan tombol Chat & Konfirmasi).
- **Pencarian Tentor (`/search`):** Halaman hasil pencarian interaktif untuk menemukan tentor berdasarkan nama atau jurusan.
- **Profil Tentor Publik (`/tutor/{id}`):** Halaman mendetail berisi biodata, tarif, dan tombol "Pesan Sesi Sekarang".

### C. Real-Time Chat (Laravel Reverb)
- Peladen WebSocket (Reverb) sukses dikonfigurasi.
- **Model & Event:** `ChatMessage`, `MessageSent` event, *private channels* `chat.{bookingId}` terotentikasi.
- **Inbox (`/chats`):** Halaman daftar obrolan berjalan.
- **Chat Room (`/chat/{booking_id}`):** Halaman obrolan *real-time* gaya WhatsApp, dengan *auto-scroll* dan *optimistic UI update*. 

## 3. Fitur yang Belum Dikerjakan (Next Steps)

1. **Alur Pemesanan (Booking Flow):**
   - Murid mengklik "Pesan Sesi Sekarang" di profil tentor.
   - Form pemesanan: Pilih jadwal, pilih durasi/jam, tulis alamat/link maps, lalu "Checkout".
   
2. **Integrasi Payment Gateway (Midtrans):**
   - Mendapatkan Snap Token saat Murid checkout.
   - Mengatur Webhook (`/api/payment/notification`) untuk mengotomatisasi perubahan status `PENDING` -> `PAID/CONFIRMED`.

3. **Materi & Bank Soal (Cloudflare R2):**
   - **(Selesai Sebagian):** Instalasi *driver* `league/flysystem-aws-s3-v3` dan konfigurasi *disk* `r2` di `config/filesystems.php` serta `.env` sudah dilakukan.
   - **(Belum Selesai):** Pembuatan UI/Halaman untuk Admin mengunggah PDF, dan UI untuk Murid/Tentor membaca/mengunduh materi.

4. **REST API untuk Flutter:**
   - Membuat *controllers* terpisah di dalam `routes/api.php` menggunakan Sanctum untuk melayani aplikasi *mobile*.
   
5. **Deploy ke VPS Oracle Cloud:**
   - Setup Nginx, PHP-FPM, MySQL, Redis, dan Reverb Daemon di peladen produksi.

## 4. Catatan Penting
- Karena Reverb digunakan untuk real-time chat, peladen artisan lokal (`php artisan serve` atau `npm run build`) harus dijalankan/dibangun ulang setiap kali ada perubahan lingkungan `.env` atau *views*.
- Jangan pernah mengubah Primary Key kembali ke Auto-Increment ID karena kode seluruh aplikasi bergantung pada UUID.
