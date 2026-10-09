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

### 4. Data Persistence & Secure Storage
* **Implementasi:** Penggunaan pustaka `flutter_secure_storage` untuk mengenkripsi dan menyimpan token akses JWT serta kredensial sesi admin secara aman di dalam penyimpanan perangkat lokal (Keychain di iOS / EncryptedSharedPreferences di Android).

### 5. Error Handling & Mobile Gestures (Pull-to-refresh, Dialogs)
* **Implementasi:** Dilengkapi dengan gestur sentuh standar seluler seperti **RefreshIndicator** (tarik untuk memperbarui data pada dasbor), dialog konfirmasi penolakan dengan input alasan wajib (*reason input dialog*), konfirmasi referensi transfer bank, serta banner `SnackBar` untuk notifikasi umpan balik instan (*feedback*).

---

## 🛡️ Modul Baru: Mediasi Sengketa & Escrow (`Dispute Management`)
* **Model (`lib/models/dispute_item.dart`):** Menangani struktur data sengketa dengan field lengkap (`id`, `bookingId`, `bookingCode`, `raiserName`, `raiserRole`, `studentName`, `tutorName`, `subjectName`, `amount`, `reason`, `status`, `resolutionNote`, `createdAt`, `resolvedAt`) beserta pabrik `fromJson` dengan null safety yang handal.
* **Provider (`lib/providers/dispute_provider.dart`):** Mengelola state pemanggilan API `GET /disputes` dan `POST /disputes/{id}/resolve` dengan payload keputusan (`REFUND` atau `RELEASE`) serta fallback mock data yang robust.
* **Screen (`lib/screens/disputes/dispute_management_screen.dart`):** Menyediakan antarmuka penyelesaian sengketa dengan filter kategori (*Semua*, *Menunggu Mediasi/OPEN*, *Selesai/RESOLVED*), kartu rincian komplain, badge status berkode warna, dan aksi cepat refund/release dana escrow.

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

4. **Kredensial Login Demo:**
   * **Email:** `admin@tegoh.id`
   * **Password:** `password123`

5. **Membangun APK Production (Android Release):**
   ```bash
   flutter build apk --release
   ```
   * File APK hasil build akan tersedia di: `build/app/outputs/flutter-apk/app-release.apk`
