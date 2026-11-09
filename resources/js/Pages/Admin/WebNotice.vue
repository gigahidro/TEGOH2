<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    adminUser: {
        type: Object,
        required: true,
    },
    apkUrl: {
        type: String,
        default: '/download/tegoh-admin.apk',
    },
});
</script>

<template>
    <Head title="Admin Console Dialihkan - TEGOH" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-slate-100 to-slate-200 flex flex-col justify-center items-center p-4 sm:p-6">
        <div class="max-w-lg w-full bg-white rounded-3xl shadow-xl border border-slate-100 p-8 sm:p-10 text-center relative overflow-hidden">
            <!-- Decorative Accent -->
            <div class="absolute -top-16 -right-16 w-32 h-32 bg-[#E5DB91]/40 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-32 h-32 bg-[#6981A4]/20 rounded-full blur-2xl pointer-events-none"></div>

            <!-- Icon -->
            <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-[#1E3A8A]/10 text-[#1E3A8A] flex items-center justify-center text-3xl shadow-sm">
                📱
            </div>

            <!-- Badge -->
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 mb-3">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                Login Sebagai Administrator
            </div>

            <h1 class="text-xl sm:text-2xl font-black text-slate-800 tracking-tight">
                Konsol Admin Khusus Aplikasi Mobile
            </h1>

            <p class="text-sm text-slate-600 mt-3 leading-relaxed">
                Halo, <span class="font-bold text-slate-800">{{ adminUser.name }}</span> ({{ adminUser.email }}). Seluruh operasional manajemen admin TEGOH saat ini dikelola penuh melalui aplikasi mobile <strong>TEGOH Admin Console</strong>.
            </p>

            <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200 text-left text-xs text-slate-600 space-y-1.5">
                <p class="font-bold text-slate-800">📌 Panduan Akses:</p>
                <p>• Dashboard web (<code class="text-[#1E3A8A] font-semibold">tegoh.id/dashboard</code>) khusus untuk akun <strong>Murid</strong> dan <strong>Tentor</strong>.</p>
                <p>• Untuk mengelola verifikasi tentor, pencairan dana, dan bank soal, gunakan aplikasi Android admin.</p>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
                <a
                    :href="apkUrl"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#1E3A8A] text-white font-bold text-xs shadow-md shadow-[#1E3A8A]/20 hover:bg-[#172554] transition"
                >
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-10 10c0 4.42 2.87 8.17 6.84 9.5.5.08.66-.23.66-.5v-1.69c-2.77.6-3.36-1.34-3.36-1.34-.46-1.16-1.11-1.47-1.11-1.47-.91-.62.07-.6.07-.6 1 .07 1.53 1.03 1.53 1.03.87 1.52 2.34 1.07 2.91.83.1-.65.35-1.09.63-1.34-2.22-.25-4.55-1.11-4.55-4.92 0-1.11.38-2 1.03-2.71-.1-.25-.45-1.29.1-2.64 0 0 .84-.27 2.75 1.02.79-.22 1.65-.33 2.5-.33.85 0 1.71.11 2.5.33 1.91-1.29 2.75-1.02 2.75-1.02.55 1.35.2 2.39.1 2.64.65.71 1.03 1.6 1.03 2.71 0 3.82-2.34 4.66-4.57 4.91.36.31.69.92.69 1.85V21c0 .27.16.59.67.5C19.14 20.16 22 16.42 22 12A10 10 0 0 0 12 2z"/></svg>
                    Unduh Aplikasi Admin (APK)
                </a>

                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition"
                >
                    🚪 Keluar / Ganti Akun
                </Link>
            </div>

            <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                <Link href="/" class="hover:text-slate-600 transition">&larr; Kembali ke Beranda</Link>
                <a href="/logout" class="text-red-500 hover:text-red-700 font-semibold transition">Logout</a>
            </div>
        </div>
    </div>
</template>
