<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});
</script>

<template>
    <Head title="Bimbel Tatap Muka SMA" />
    <div class="min-h-screen bg-slate-50 text-slate-800 font-sans selection:bg-[#6981A4] selection:text-white flex flex-col relative overflow-hidden">
        <!-- Background Gradient Accents -->
        <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-[10%] -left-[10%] w-[50%] h-[50%] bg-[#6981A4]/20 rounded-full blur-[100px]"></div>
            <div class="absolute top-[40%] -right-[10%] w-[50%] h-[50%] bg-[#E5DB91]/30 rounded-full blur-[100px]"></div>
        </div>

        <!-- Header -->
        <header class="container mx-auto px-6 py-6 flex justify-between items-center relative z-10">
            <div class="flex items-center gap-3">
                <!-- Tambahkan rounded agar menyatu jika background logonya tidak 100% transparan atau memiliki border -->
                <ApplicationLogo class="h-12 w-auto rounded-xl shadow-sm" />
                <span class="text-2xl font-bold tracking-widest text-slate-800">TEGOH</span>
            </div>
            <nav v-if="canLogin" class="flex items-center gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="rounded-md px-4 py-2 text-sm font-semibold text-slate-600 transition hover:text-[#6981A4] focus:outline-none"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="rounded-md px-4 py-2 text-sm font-semibold text-slate-600 transition hover:text-[#6981A4] focus:outline-none"
                    >
                        Masuk
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="rounded-md px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-[#6981A4] to-[#7a93b8] hover:from-[#5b7294] hover:to-[#6981A4] transition focus:outline-none shadow-md shadow-[#6981A4]/30"
                    >
                        Daftar
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 flex flex-col items-center justify-center text-center px-6 relative z-10 py-16">
            <div class="inline-block mb-4 px-4 py-1.5 rounded-full bg-[#E5DB91]/30 border border-[#E5DB91]/50 text-[#8a7f23] text-sm font-semibold tracking-wide">
                Solusi Bimbel SMA #1
            </div>
            <h1 class="text-5xl md:text-7xl font-extrabold tracking-tight mb-6 leading-tight max-w-4xl text-slate-900">
                Bimbel Tatap Muka <span class="text-[#6981A4]">Fleksibel</span> & Praktis
            </h1>
            <p class="text-lg md:text-xl text-slate-600 mb-10 max-w-2xl leading-relaxed">
                Temukan tentor mahasiswa terbaik di sekitar Anda. Atur jadwal sesuka hati, bayar aman dengan sistem Escrow. Solusi belajar tanpa ribet.
            </p>
            <div class="flex flex-col sm:flex-row gap-4">
                <Link
                    v-if="canRegister"
                    :href="route('register')"
                    class="px-8 py-4 text-base font-bold rounded-xl bg-[#6981A4] hover:bg-[#5b7294] transition shadow-lg shadow-[#6981A4]/30 text-white"
                >
                    Cari Tentor Sekarang
                </Link>
                <Link
                    v-if="canRegister"
                    :href="route('register')"
                    class="px-8 py-4 text-base font-bold rounded-xl bg-white hover:bg-slate-50 transition ring-1 ring-slate-200 shadow-sm text-slate-700"
                >
                    Daftar sebagai Tentor
                </Link>
            </div>

            <!-- Features Quick Look -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-24 text-left max-w-5xl w-full">
                <div class="bg-white/60 backdrop-blur-sm p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                    <div class="w-14 h-14 bg-gradient-to-br from-[#6981A4] to-[#8fa5c5] rounded-2xl flex items-center justify-center mb-6 text-white shadow-md shadow-[#6981A4]/20">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-slate-800">Berdasarkan Zonasi</h3>
                    <p class="text-slate-600 leading-relaxed">Cari tentor yang berdomisili di kecamatan Anda, jadikan proses belajar lebih dekat, cepat, dan praktis tanpa biaya transport mahal.</p>
                </div>
                <div class="bg-white/60 backdrop-blur-sm p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                    <div class="w-14 h-14 bg-gradient-to-br from-[#E5DB91] to-[#f4ecd2] rounded-2xl flex items-center justify-center mb-6 text-[#7a6f1d] shadow-md shadow-[#E5DB91]/20">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-slate-800">Jadwal Fleksibel</h3>
                    <p class="text-slate-600 leading-relaxed">Sesuaikan waktu bimbingan dengan aktivitas harian Anda. Pilih slot luang tentor yang tersedia tanpa terikat jadwal kaku.</p>
                </div>
                <div class="bg-white/60 backdrop-blur-sm p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                    <div class="w-14 h-14 bg-gradient-to-br from-[#6981A4] to-[#8fa5c5] rounded-2xl flex items-center justify-center mb-6 text-white shadow-md shadow-[#6981A4]/20">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-slate-800">Pembayaran Aman</h3>
                    <p class="text-slate-600 leading-relaxed">Tidak perlu khawatir, dana ditahan oleh sistem Escrow kami hingga sesi belajar selesai dan dikonfirmasi oleh kedua belah pihak.</p>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="py-8 text-center text-sm text-slate-500 relative z-10">
            &copy; {{ new Date().getFullYear() }} TEGOH - Platform Bimbingan Belajar On-Demand
        </footer>
    </div>
</template>
