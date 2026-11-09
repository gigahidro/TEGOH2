# Kebijakan Pembatalan, Pengembalian Dana (Refund), & Keamanan Escrow Platform TEGOH

Dokumen ini menjadi acuan operasional dan arsitektur kode sumber bagi seluruh agen kecerdasan buatan (AI Agents) dan pengembang perangkat lunak TEGOH.

---

## 1. Prinsip Utama Escrow & Keamanan PIN
1. **Rekening Bersama (Escrow 100%)**:
   - Uang pembayaran siswa untuk bimbingan belajar tatap muka disimpan di penampungan platform TEGOH (`transactions.escrow_status = 'HELD'`).
   - Dana TIDAK PERNAH langsung ditransfer ke tentor sebelum sesi selesai terverifikasi.
2. **Kerahasiaan PIN 6-Digit (*Student-Held PIN*)**:
   - PIN check-in dibuat secara acak saat pesanan berstatus `PAID`.
   - **PIN HANYA BOLEH DITAMPILKAN KEPADA MURID**.
   - Tentor DILARANG KERAS melihat kode PIN ini di layar mana pun sebelum tiba di lokasi bimbingan.
   - Sesi dianggap terverifikasi jika tentor menginput PIN yang diberikan langsung oleh murid, ATAU murid menekan tombol "Konfirmasi Selesai".

---

## 2. Kebijakan Jendela Waktu Pembatalan oleh Siswa (*Student Cancellation*)

| Jendela Waktu Pembatalan | Kebijakan Pengembalian Dana (Refund) | Perlakuan terhadap Tentor | Status Pesanan |
| :--- | :--- | :--- | :--- |
| **Sebelum Bayar (`PENDING_PAYMENT`)** | Tidak ada dana ditarik. Slot tentor langsung bebas. | Tidak ada penalti/kompensasi. | `CANCELLED` |
| **Lebih dari 24 Jam Sebelum Sesi (`> H-24 Jam`)** | **100% Honor Tentor (Rp 50.000/jam)** otomatis direfund ke `wallet_balance` murid.<br>Biaya platform (Rp 10.000/jam) dialihkan menjadi saldo kredit bimbingan / biaya administrasi. | Slot tentor langsung dilepaskan ke jadwal publik. | `CANCELLED` |
| **Menjelang Sesi (`H-24 Jam` s.d. `H-2 Jam`)** | **50% Honor Tentor** dikembalikan ke `wallet_balance` murid.<br>Biaya platform ditahan. | **50% Honor Tentor (Rp 25.000/jam)** masuk ke dompet tentor sebagai kompensasi persiapan & transport. | `CANCELLED` |
| **Kurang dari 2 Jam (`< H-2 Jam`) / Sesi Berjalan** | Pembatalan mandiri dikunci. Siswa diarahkan ke alur **Dispute (Mediasi Admin)** jika ada keadaan kahar (*force majeure*). | Tentor berhak atas honor penuh kecuali terbukti melanggar SOP. | `DISPUTED` |

---

## 3. Kebijakan Pembatalan Darurat oleh Tentor (*Tutor Emergency Cancellation*)
1. **Hak Pembatalan Darurat**:
   - Tentor dapat membatalkan pesanan jika sakit, kecelakaan, atau mengalami kondisi darurat tak terduga.
   - Tentor wajib memilih alasan pembatalan resmi:
     - `Sakit / Masalah Kesehatan`
     - `Urusan Kampus / Akademik Darurat`
     - `Kendala Transportasi / Cuaca Ekstrem`
     - `Alasan Mendesak Lainnya`
2. **Perlindungan 100% untuk Siswa**:
   - Jika tentor membatalkan sesi, murid menerima **100% Refund Penuh (Rp 60.000/jam)** langsung ke `users.wallet_balance`.
   - Notifikasi pembatalan dan permintaan maaf otomatis dikirimkan ke siswa via chat & sistem.
3. **Pencegahan Penyalahgunaan (*Anti-Abuse & Penalty*)**:
   - Kuota pembatalan darurat tentor bebas penalti adalah **maksimal 1 kali per 30 hari**.
   - Pembatalan berulang (>2 kali per bulan) akan otomatis menurunkan skor prioritas rekomendasi tentor dan menangguhkan penugasan baru selama 7 hari.

---

## 4. Sistem Saldo Dompet Siswa (*Student Wallet Balance*)
1. Kolom `users.wallet_balance` (tipe `decimal:12,2`, default `0.00`) digunakan untuk menampung seluruh dana pengembalian (*refund*).
2. Siswa dapat menggunakan saldo `wallet_balance` secara instan untuk:
   - Memesan sesi bimbingan dengan tentor lain tanpa biaya transfer baru.
   - Melakukan penarikan dana (*payout/withdraw*) ke rekening bank lokal siswa jika tidak ingin memesan lagi.

---

## 5. Alur Penanganan Tentor Tidak Hadir (*No-Show*)
1. Jika jadwal telah lewat dan tentor tidak hadir dalam kurun waktu 30 menit tanpa kabar, murid dapat menekan tombol **"Laporkan Tentor Tidak Hadir (No-Show)"**.
2. Status pesanan berubah menjadi `DISPUTED` dan escrow dibekukan seketika (menonaktifkan perintah cron otomatis `auto-release`).
3. Admin memverifikasi via chat / GPS log dan memberikan **100% Refund Penuh** ke siswa, serta memberikan sanksi pembekuan akun tentor.
