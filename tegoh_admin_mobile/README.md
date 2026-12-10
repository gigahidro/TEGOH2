# Dokumen Rekognisi CPMK - TEGOH Admin Mobile Console (Flutter)

**Mata Kuliah:** Pemrograman Perangkat Bergerak  
**Projek:** TEGOH Admin Console (Executive Mobile Backoffice & Escrow Management)  
**Platform:** Android / iOS (Flutter 3.x)

---

## 📋 Ringkasan Eksekutif
**TEGOH Admin Console** adalah aplikasi mobile backoffice eksklusif yang dirancang untuk pengelola platform bimbingan belajar privat **TEGOH**. Aplikasi ini memungkinkan administrator universitas/platform untuk mengawasi sistem escrow (dana ditahan), melakukan verifikasi kredensial tentor (CV & transkrip IPK), menyetujui pencairan dana (*payout*) ke rekening bank tentor, serta memantau status sesi les privat secara real-time.

---

## 🎓 Penjelasan Keterkaitan dengan CPMK Pemrograman Perangkat Bergerak

Projek ini dikembangkan secara komprehensif untuk memenuhi seluruh Capaian Pembelajaran Mata Kuliah (CPMK) dalam kurikulum Pemrograman Perangkat Bergerak:

### 1. Desain UI/UX & Responsive Widget Layout
* **Implementasi:** Menggunakan Material Design 3 (`useMaterial3: true`), konsistensi skema warna korporat (Deep Navy `#1E3A8A` dan Blue Accent `#3B82F6`), serta tata letak widget yang responsif (`GridView`, `ListView`, `SingleChildScrollView`, `Card`, dan `Row`/`Column` flexibility).
* **Komponen Interaktif:** Tab navigasi bawah (`BottomNavigationBar`) dengan badge penghitung dinamis, kartu statistik (*Stat Cards*), dialog konfirmasi aksi, serta grafik visualisasi interaktif menggunakan pustaka `fl_chart`.

### 2. Networking & REST API Integration (Dio + Bearer Token)
* **Implementasi:** Arsitektur komunikasi HTTP berbasis pustaka **Dio**, mendukung pengiriman request dengan header otentikasi `Authorization: Bearer <token>`, penanganan timeout, interceptor token, serta penanganan respons error dari backend Laravel REST API.
* **Fitur Terhubung:** Sinkronisasi data verifikasi tentor, antrean pencairan dana (*payout*), dan pemantauan sesi les secara langsung dari server backend.

### 3. State Management (Provider & Reactive UI)
* **Implementasi:** Memanfaatkan state management **Provider** (`ChangeNotifier` & `Consumer`) untuk memisahkan logika bisnis otentikasi (`AuthProvider`) dan status aplikasi dari lapisan UI.
* **Reaktivitas:** Perubahan status autentikasi (login/logout) secara otomatis memicu pembaruan rute navigasi tanpa *memory leak*, serta pembaruan status antrean setelah verifikasi tentor atau persetujuan pencairan dana.

### 4. Data Persistence, SQLite Local Database & Secure Storage
* **Secure Storage (`flutter_secure_storage` & `shared_preferences`):** Mengenkripsi dan menyimpan token akses Sanctum/JWT serta profil sesi admin secara aman di Keychain/EncryptedSharedPreferences.
* **SQLite Local Database (`sqflite` & `path`):** Implementasi database relasional lokal (`tegoh_admin_local.db` pada `lib/core/storage/local_database.dart`) dengan tabel `cached_bookings`, `cached_dashboard_stats`, `cached_subjects`, dan `admin_audit_logs` untuk mendukung *offline-first cache fallback* serta pencatatan riwayat audit keputusan admin (`LocalAuditScreen`).

### 5. Integrasi Firebase (Auth Google, Cloud Firestore, & FCM)
* **Firebase Authentication + Google Sign-In (`firebase_auth` & `google_sign_in`):** Admin dapat masuk dengan akun Google melalui `FirebaseService.signInWithGoogleForIdToken()`, lalu diverifikasi oleh endpoint Laravel `/api/admin/auth/google` (tetap dibatasi hanya untuk akun dengan `role = ADMIN` dan `status = ACTIVE`).
* **Cloud Firestore (`cloud_firestore`):** Sinkronisasi cloud otomatis untuk koleksi `admin_audit_logs` setiap kali admin mengambil keputusan verifikasi/mediasi/payout.
* **Firebase Cloud Messaging (`firebase_messaging`):** Pendaftaran token perangkat dan langganan topik `tegoh_admin_alerts` untuk *push notification* operasional.

### 5. Error Handling & Mobile Gestures (Pull-to-refresh, Dialogs)
* **Implementasi:** Dilengkapi dengan gestur sentuh standar seluler seperti **RefreshIndicator** (tarik untuk memperbarui data pada dasbor), dialog konfirmasi penolakan dengan input alasan wajib (*reason input dialog*), konfirmasi referensi transfer bank, serta banner `SnackBar` untuk notifikasi umpan balik instan (*feedback*).

### 6. Multimedia Handling, Bandwidth Efficiency, & Offline-Tolerant Architecture
* **Handling Multimedia Assets:** Pengelolaan aset gambar profil, lampiran dokumen verifikasi, dan attachment chat dengan optimasi memori visual agar tidak menyebabkan *out-of-memory* pada perangkat seluler.
* **Efficient Network Bandwidth:** Konsumsi data jaringan diminimalkan melalui kompresi WebP dan payload JSON ramping, memastikan performa stabil pada latensi jaringan mobile.
* **Offline-Tolerant Data Architectures:** Penanganan status koneksi terputus dengan caching lokal dan fallback token aman, menjamin state aplikasi tetap stabil saat koneksi jaringan fluktuatif.

---

## 🗄️ Modul Penyimpanan Hemat Ruang & Chat Attachment (Triple-Tier Storage Architecture)

Modul ini mengimplementasikan arsitektur penyimpanan bertingkat (*Triple-Tier Storage Architecture*) yang dirancang untuk mengoptimalkan penanganan lampiran chat, dokumen tentor, dan aset multimedia lainnya dengan efisiensi tinggi serta penghematan bandwidth seluler:

### 1. Tier 1: Client/Server Smart WebP Compression
* **Reduksi Ukuran File:** Menggunakan kompresi cerdas format **WebP** dengan rasio reduksi ukuran hingga **97%** dibandingkan file asli tanpa menurunkan keterbacaan teks/dokumen secara signifikan.
* **Batasan Dimensi:** Menerapkan pembatasan resolusi maksimal hingga **1280px** (max 1280px) untuk menjaga konsumsi RAM perangkat mobile saat me-render gambar dalam daftar chat maupun pratinjau dokumen.
* **Bandwidth Optimization:** Mengurangi beban transfer data seluler (efisiensi kuota dan waktu muat) saat pengiriman dan pengunduhan attachment di jaringan seluler.

### 2. Tier 2: Storage Abstraction (Hybrid VPS & Cloudflare R2 S3-Compatible)
* **Abstraksi Penyimpanan:** Lapisan penyimpanan fleksibel yang memisahkan dependensi penyimpanan dari kode aplikasi utama.
* **Hybrid Storage:** Mendukung penyimpanan lokal VPS untuk cache berkecepatan tinggi serta integrasi **Cloudflare R2** (S3-compatible object storage) tanpa biaya transfer egress data.
* **Skalabilitas & Reliabilitas:** Menjamin aset media tetap tersedia dengan latensi rendah dan ketersediaan tinggi di seluruh perangkat pengguna mobile.

### 3. Tier 3: Auto-Purge Lifecycle
* **Kebijakan Retensi:** Menjalankan perintah retensi otomatis 30 hari (*30-day retention command*) untuk sesi chat dan lampiran yang telah selesai (*finished sessions*).
* **Pembersihan Otomatis:** Menghapus lampiran usang dari disk server dan storage bucket secara berkala untuk menjaga efisiensi ruang penyimpanan dan mematuhi regulasi tata kelola data privasi.

---

## 🛡️ Modul Baru: Mediasi Sengketa & Escrow (`Dispute Management`)
* **Model (`lib/models/dispute_item.dart`):** Menangani struktur data sengketa dengan field lengkap (`id`, `bookingId`, `bookingCode`, `raiserName`, `raiserRole`, `studentName`, `tutorName`, `subjectName`, `amount`, `reason`, `status`, `resolutionNote`, `createdAt`, `resolvedAt`) beserta pabrik `fromJson` dengan null safety yang handal.
* **Provider (`lib/providers/dispute_provider.dart`):** Mengelola state pemanggilan API `GET /disputes` dan `POST /disputes/{id}/resolve` dengan payload keputusan (`REFUND` atau `RELEASE`).
* **Screen (`lib/screens/disputes/dispute_management_screen.dart`):** Menyediakan antarmuka penyelesaian sengketa dengan filter kategori (*Semua*, *Menunggu Mediasi/OPEN*, *Selesai/RESOLVED*), kartu rincian komplain, badge status berkode warna, dan aksi cepat refund/release dana escrow.

---

## 🗺️ Modul Baru: Geolokasi & Navigasi Peta Interaktif (`Booking Monitor & GPS`)
* **Model (`lib/models/booking_item.dart`):** Menambahkan field koordinat GPS (`latitude` dan `longitude` bertipe `double?`) beserta parsing null-safe menggunakan `double.tryParse(json['latitude'].toString())` untuk memastikan pembacaan koordinat lokasi les secara akurat.
* **Screen & Dialog (`lib/screens/bookings/booking_monitor_screen.dart`):** Menampilkan titik koordinat GPS pada kartu ringkasan dan dialog detail pemesanan, lengkap dengan tombol navigasi langsung "Buka Titik Peta (Google Maps)" menggunakan pustaka `url_launcher` (`LaunchMode.externalApplication`) untuk memandu administrator atau pihak terkait menuju lokasi bimbingan secara real-time.

---

## 🔔 Modul Notifikasi & Event-Driven Architecture (`Admin Notifications`)

Modul ini mengimplementasikan alur notifikasi reaktif dan berbasis *event-driven architecture* untuk memantau aktivitas penting di platform TEGOH secara *real-time*:

### 1. Workflow Notifikasi Reaktif & Event Triggers
* **Payment Triggers (Escrow):** Menerima notifikasi instan saat pembayaran transaksi sukses diproses oleh payment gateway (Midtrans), mengamankan dana ke dalam sistem escrow, dan memicu notifikasi pembaruan status booking.
* **Tutor Acceptance & Verification:** Memberi tahu administrator ketika tentor baru mendaftar atau mengunggah dokumen kredensial (KTM/Transkrip), mempercepat proses verifikasi (*approval/rejection*).
* **Dispute Alerts:** Mengirimkan peringatan dini (*alert*) saat pengguna (Murid atau Tentor) mengajukan sengketa (*dispute*) terhadap suatu sesi les, memungkinkan tindakan mediasi secepatnya.
* **Payout Dispatches:** Notifikasi otomatis terkait pengajuan pencairan dana (*payout request*) oleh tentor beserta status persetujuan transfer bank.

### 2. Keterkaitan dengan CPMK Pemrograman Perangkat Bergerak
* **Push & In-App Notification Mechanisms:** Integrasi REST API endpoint `/api/admin/notifications` yang mengembalikan daftar 20 notifikasi sistem terbaru beserta penghitung belum dibaca (*unread count*), mendemonstrasikan penanganan payload JSON bersarang (*nested data*) dan *badge notification count*.
* **Asynchronous Event Handling:** Penanganan event sistem asinkron di backend Laravel dan konsumsi data reaktif di aplikasi Flutter.
* **Reactive State Synchronization:** Penyegaran status UI otomatis dan pembaruan antrean notifikasi tanpa *refresh* manual penuh, memastikan administrator selalu mendapatkan informasi terbaru mengenai kesehatan operasional platform.

---

## 🚀 Panduan Menjalankan Aplikasi

### Prasyarat Sistem
* Flutter SDK (Versi 3.0.0 atau lebih baru)
* Dart SDK (Versi 3.0.0 atau lebih baru)
* Android Studio / Android SDK / VS Code
* Emulator Android aktif atau Perangkat Fisik (dengan USB Debugging diaktifkan)

### Langkah-langkah Instalasi & Menjalankan

1. **Kloning / Navigasi ke Direktori Projek:**
   ```bash
   cd /var/www/TEGOH2/tegoh_admin_mobile
   ```

2. **Install Dependensi:**
   ```bash
   flutter pub get
   ```

3. **Menjalankan di Emulator / Perangkat (Development Mode):**
   ```bash
   flutter run
   ```

4. **Kredensial Login:**
   * Gunakan akun `ADMIN` yang terdaftar di server produksi TEGOH.
   * Kredensial tidak lagi di-hardcode di aplikasi maupun README demi keamanan.

5. **Membangun APK Production (Android Release):**
   ```bash
   flutter build apk --release
   ```
   * File APK hasil build akan tersedia di: `build/app/outputs/flutter-apk/app-release.apk`
