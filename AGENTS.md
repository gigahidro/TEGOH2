<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Communication & Response Guidelines

## Response Style
- **Ringkas & To the Point**: Berikan penjelasan yang padat, jelas, dan langsung ke inti jawaban/solusi.
- **Jangan Terlalu Rinci Memaparkan Langkah**: Hindari menjabarkan setiap langkah teknis kecil secara bertele-tele di chat, kecuali jika diminta secara eksplisit oleh user.
- **Ringkasan Bersih**: Cukup berikan ringkasan perubahan yang jelas, tabel status/perubahan jika relevan, dan verifikasi akhir.
- **Bahasa**: Gunakan Bahasa Indonesia yang santun, profesional, dan mudah dipahami.

# Anti-Slop UI & Design System Guidelines (Impeccable, UI UX Pro Max, Taste)
- **Zero Emoji Clutter**: JANGAN gunakan emotikon/emoji pada tombol, tab bar, judul halaman, atau badge status UI (misal: 🗓️, 📚, 👆, 🌟, 🏖️, ⚡, 🧹, 👤, ☕, 💾). Gunakan ikon SVG garis minimalis (Heroicons/Lucide) atau tipografi bersih.
- **Disiplin Border-Radius**: Hindari `rounded-3xl` berlebihan pada semua elemen. Gunakan `rounded-lg` (8px) untuk tombol/input/badge, `rounded-xl` (12px) untuk kartu, dan `rounded-2xl` (16px) untuk permukaan utama.
- **Hilangkan Card-in-Card Bloat**: Hindari membungkus setiap elemen dalam kartu putih bergaris abu-abu berlapis-lapis. Gunakan hirarki visual, spasi, atau garis pemisah (`border-t border-slate-100`).
- **Palet & Tipografi Bersih**: Konsisten menggunakan TEGOH Navy (`#355982`), Slate neutrals, dan Emerald accents dengan hirarki teks yang tegas (kontras tinggi, label ringkas).
- **Desain Kalm & Bertaste**: Utamakan kemudahan fungsi, keterbacaan, dan micro-interaction yang halus tanpa ornamen dekoratif berlebihan.

# Cancellation, Refund & Security Architecture
- Detail spesifikasi lengkap pembatalan sesi, refund dompet siswa, kompensasi tentor, dan keamanan PIN check-in tertuang pada [`docs/CANCELLATION_REFUND_SPEC.md`](file:///d:/FOLDER%20GIGA/WIBAWA/APLIKASI/TEGOH2/kode/docs/CANCELLATION_REFUND_SPEC.md). Setiap agen wajib mematuhi aturan time-window dan zero-trust PIN ini.


