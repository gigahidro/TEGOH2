# Product Requirements Document (PRD)

## 1. Project Overview
Platform marketplace bimbingan belajar tatap muka (home tutoring) on-demand yang menghubungkan
Mahasiswa (Tentor) dengan Murid. **Fokus tahap awal: siswa SMA.** Platform ini mengatasi masalah
kakunya jadwal bimbel konvensional dengan mengutamakan fleksibilitas waktu, zonasi kecamatan,
dan keamanan pembayaran melalui sistem escrow.

## 2. User Roles & Personas

### A. Student (Murid SMA / Orang Tua)
- Menentukan kecamatan domisili untuk memfilter tentor terdekat.
- Mencari tentor berdasarkan mata pelajaran, tarif, rating, dan ketersediaan waktu.
- Melakukan reservasi slot belajar, memasukkan alamat lengkap, dan menyertakan tautan Google Maps rumah.
- Membayar via Payment Gateway (Midtrans: QRIS, VA, E-Wallet).
- Berkomunikasi via in-app chat dengan tentor aktif.
- Mengakses menu **Materi & Bank Soal** (fitur/navbar tersendiri di dashboard, read-only, berisi
  konten yang dikelola Admin — bukan diupload tentor).
- Mengonfirmasi kehadiran/selesainya sesi (PIN/konfirmasi dua pihak).
- Memberikan ulasan dan rating pasca-sesi bimbingan selesai.
- Mengajukan komplain/dispute jika ada masalah pada sesi.

### B. Tutor (Mahasiswa)
- Mendaftar mandiri dan melengkapi data KYC (KTM, Universitas, Jurusan, Semester, Transkrip/Keahlian).
- Menentukan wilayah operasional mengajar dengan memilih kecamatan (bisa lebih dari satu).
- Mengatur jadwal ketersediaan (hari & jam) secara berulang mingguan atau tanggal spesifik.
- Menerima pesanan dan mengakses tautan Google Maps murid via aplikasi navigasi eksternal.
- Mengakses menu **Materi & Bank Soal** yang sama seperti murid (read-only, dikelola Admin) —
  bisa dipakai sebagai referensi mengajar.
- Mengonfirmasi kehadiran/selesainya sesi (PIN/konfirmasi dua pihak).
- Memantau saldo escrow dan mengajukan pencairan (payout).

### C. Admin
- Memverifikasi berkas pendaftaran tentor (menyetujui/menolak berkas KTM).
- Moderasi pengguna (suspend/aktifkan akun murid atau tentor yang melanggar ketentuan).
- Mengelola data master wilayah (Provinsi, Kota, Kecamatan).
- **Mengelola seluruh konten Materi & Bank Soal** (upload, edit, hapus, kategorisasi per mapel) —
  satu-satunya pihak yang bisa menulis ke perpustakaan konten ini.
- Mengawasi transaksi keuangan, log webhook payment gateway, dan dispute/komplain.
- Memproses pengajuan payout tentor.

## 3. Core Business Rules & Constraints

1. **Penzonasian Tanpa Maps API** — sama seperti sebelumnya (lihat `02_ARCHITECTURE.md`).
2. **Anti-Double Booking** — Redis Distributed Lock (TTL 15 menit) selama `PENDING_PAYMENT`.
3. **Mekanisme Escrow Payment** — dana ditahan sampai sesi selesai (PIN/konfirmasi dua pihak),
   dicairkan dikurangi platform fee 10-15%, payout diajukan terpisah oleh tentor.
4. **Materi & Bank Soal**
   - Konten dikelola **eksklusif oleh Admin** — tentor dan murid hanya bisa melihat/mengunduh
     (read-only), tidak bisa upload.
   - Ditampilkan sebagai satu menu/navbar "Materi & Bank Soal" di dashboard murid maupun tentor.
   - Format file PDF, disimpan di Cloudflare R2. Bank soal tidak interaktif — jawaban dan
     pembahasan langsung ada di dalam file, tanpa validasi otomatis atau skor.
5. **Review & Dispute** — murid beri rating setelah sesi `COMPLETED`; dispute memindahkan status
   booking ke `DISPUTED` dan menahan pencairan dana sampai diselesaikan Admin.

## 4. Tech Stack Summary
Laravel 13 (hybrid monolith: Inertia.js untuk Web Portal Murid, Tentor, dan Admin; REST API untuk aplikasi Mobile Flutter), PostgreSQL
(alternatif MySQL), Redis, Laravel Reverb, Cloudflare R2, Flutter (Android). Lihat
`02_ARCHITECTURE.md` untuk detail lengkap.
