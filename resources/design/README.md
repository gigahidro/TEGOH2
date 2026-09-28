# TEGOH Design Canvas (pen.dev)

Folder ini menyimpan file visual canvas (.pen) untuk perancangan UI/UX platform TEGOH menggunakan [pen.dev](https://pen.dev).

## File Struktur
- `dashboard.pen`: Canvas desain interaktif untuk Dashboard Murid & Tutor.

## Cara Menggunakan di Laptop:
1. Install **pen.dev** (Desktop App atau extension VS Code/Cursor).
2. Lakukan `git pull` di repository lokal Anda:
   ```bash
   git pull origin main
   ```
3. Buka file `resources/design/dashboard.pen` di pen.dev.
4. Anda dapat mengedit layout, menambah widget, mengubah warna, atau menata posisi komponen secara visual di kanvas.
5. Simpan file dan lakukan commit & push:
   ```bash
   git add resources/design/dashboard.pen
   git commit -m "design: update dashboard layout in pen.dev"
   git push origin main
   ```
6. Instruksikan Hermes di Telegram:
   > "Hermes, tolong update dashboard TEGOH sesuai perubahan di resources/design/dashboard.pen"

Hermes akan otomatis:
- Membaca perubahan struktur frame/komponen pada `.pen`.
- Menyesuaikan kode Vue 3 (`resources/js/Pages/Student/Dashboard.vue` / `Tutor/Dashboard.vue`) & Tailwind CSS.
- Menghubungkan seluruh tombol & navigasi ke backend routes Laravel.
- Melakukan compile aset (`npm run build`) dan verifikasi di Hostinger VPS.
