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
    <Head title="Welcome to TeGOh - Pilih Peran Anda" />
    <div class="min-h-screen bg-[#F4F7FB] text-slate-800 font-sans selection:bg-[#355982] selection:text-white flex flex-col relative overflow-hidden">
        <!-- Background Ambient Circles -->
        <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-[10%] -left-[10%] w-[50%] h-[50%] bg-[#355982]/10 rounded-full blur-[120px]"></div>
            <div class="absolute top-[40%] -right-[10%] w-[50%] h-[50%] bg-[#00D615]/10 rounded-full blur-[140px]"></div>
        </div>

        <!-- Top Header Navigation -->
        <header class="container mx-auto px-6 py-6 flex justify-between items-center relative z-10">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-[#355982] rounded-xl flex items-center justify-center text-white font-bold text-lg shadow-md tracking-wider">
                    TGO
                </div>
                <div>
                    <span class="text-2xl font-extrabold tracking-wider text-[#355982]">TEGOH</span>
                    <span class="hidden sm:inline-block ml-2 text-xs font-semibold px-2 py-0.5 bg-blue-100 text-[#355982] rounded-full">Bimbel Tatap Muka SMA</span>
                </div>
            </div>

            <nav v-if="canLogin" class="flex items-center gap-3">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="rounded-xl px-5 py-2.5 text-sm font-semibold bg-[#355982] text-white shadow-sm hover:bg-[#284464] transition duration-200"
                >
                    Buka Dashboard ({{ $page.props.auth.user.name }}) →
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="rounded-xl px-4 py-2 text-sm font-medium text-slate-700 hover:text-[#355982] hover:bg-white/80 transition"
                    >
                        Masuk Akun
                    </Link>
                </template>
            </nav>
        </header>

        <!-- Main Content: Pilih Role (Figma Style) -->
        <main class="container mx-auto px-6 py-8 md:py-12 flex-1 flex flex-col justify-center items-center relative z-10 max-w-5xl">
            <!-- Header Section -->
            <div class="text-center max-w-2xl mb-10 md:mb-12">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-200/60 text-[#355982] text-xs font-semibold mb-4 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-[#00D615]"></span>
                    Platform Edukasi Terpercaya
                </div>
                <h1 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Welcome to <span class="text-[#355982]">TeGOh</span>
                </h1>
                <p class="mt-3 text-base md:text-lg text-slate-600">
                    Pilih peran Anda untuk memulai pengalaman bimbingan belajar tatap muka SMA dengan sistem pencarian zonasi dan transaksi escrow aman.
                </p>
            </div>

            <!-- Role Selection Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 w-full max-w-4xl">
                <!-- Card 1: Murid (Learner) -->
                <div class="bg-white rounded-3xl p-7 md:p-8 shadow-xl shadow-blue-900/5 border border-slate-200/80 hover:border-[#355982] transition-all duration-300 flex flex-col justify-between group hover:shadow-2xl hover:shadow-blue-900/10 hover:-translate-y-1">
                    <div>
                        <!-- Icon & Badge -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center text-3xl group-hover:scale-110 group-hover:bg-[#355982] group-hover:text-white transition duration-300 shadow-sm">
                                📖
                            </div>
                            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                Murid / Siswa
                            </span>
                        </div>

                        <h2 class="text-2xl font-bold text-slate-900 mb-2">
                            Murid (Learner)
                        </h2>
                        <p class="text-sm font-semibold text-[#355982] mb-3">
                            Bimbingan Tatap Muka & Latihan Soal SMA
                        </p>
                        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                            Cari tentor privat berprestasi dari kampus terkemuka yang siap datang langsung ke lokasimu. Jadwalkan sesi belajar dengan jadwal fleksibel dan aman.
                        </p>

                        <!-- Key Benefits -->
                        <div class="space-y-2.5 mb-8">
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Filter tentor sesuai <strong>zonasi alamat domisili</strong></span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Cek matriks ketersediaan jam luang tentor</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Akses gratis Bank Soal dan persiapan UTBK</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Pembayaran aman dengan sistem Escrow</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="space-y-3 pt-4 border-t border-slate-100">
                        <Link
                            :href="route('register', { role: 'STUDENT' })"
                            class="w-full flex items-center justify-center py-3.5 px-6 rounded-2xl bg-[#355982] text-white font-bold text-sm shadow-md hover:bg-[#284464] active:scale-[0.99] transition duration-200"
                        >
                            Daftar sebagai Murid →
                        </Link>
                        <Link
                            :href="route('login', { role: 'STUDENT' })"
                            class="w-full flex items-center justify-center py-2.5 px-6 rounded-2xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 hover:border-slate-400 transition duration-200"
                        >
                            Sudah punya akun? Masuk Murid
                        </Link>
                    </div>
                </div>

                <!-- Card 2: Tentor (Expert) -->
                <div class="bg-white rounded-3xl p-7 md:p-8 shadow-xl shadow-blue-900/5 border border-slate-200/80 hover:border-[#355982] transition-all duration-300 flex flex-col justify-between group hover:shadow-2xl hover:shadow-blue-900/10 hover:-translate-y-1">
                    <div>
                        <!-- Icon & Badge -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl group-hover:scale-110 group-hover:bg-[#355982] group-hover:text-white transition duration-300 shadow-sm">
                                🎓
                            </div>
                            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-blue-50 text-[#355982] border border-blue-200/60">
                                Pengajar / Tentor
                            </span>
                        </div>

                        <h2 class="text-2xl font-bold text-slate-900 mb-2">
                            Tentor (Expert)
                        </h2>
                        <p class="text-sm font-semibold text-[#355982] mb-3">
                            Peluang Mengajar Fleksibel & Honor Transparan
                        </p>
                        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                            Bagikan ilmu akademismu untuk membantu siswa SMA meraih impian. Tentukan mata pelajaran favoritmu, zona jangkauan mengajar, dan atur tarif per jam secara mandiri.
                        </p>

                        <!-- Key Benefits -->
                        <div class="space-y-2.5 mb-8">
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Pilih sendiri <strong>mata pelajaran & zona ajar</strong></span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Verifikasi terpercaya dengan verifikasi CV oleh Admin</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Terima pesanan bimbingan dengan tombol Terima/Tolak</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs md:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold mt-0.5">✓</span>
                                <span>Pencairan honor kilat langsung ke rekening Anda</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="space-y-3 pt-4 border-t border-slate-100">
                        <Link
                            :href="route('register', { role: 'TUTOR' })"
                            class="w-full flex items-center justify-center py-3.5 px-6 rounded-2xl bg-[#355982] text-white font-bold text-sm shadow-md hover:bg-[#284464] active:scale-[0.99] transition duration-200"
                        >
                            Daftar sebagai Tentor →
                        </Link>
                        <Link
                            :href="route('login', { role: 'TUTOR' })"
                            class="w-full flex items-center justify-center py-2.5 px-6 rounded-2xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 hover:border-slate-400 transition duration-200"
                        >
                            Sudah punya akun? Masuk Tentor
                        </Link>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="py-6 border-t border-slate-200 text-center text-xs text-slate-500 relative z-10 bg-white/50 backdrop-blur-xs">
            <p>© 2026 <strong>TEGOH</strong> (tegoh.id) — Platform Bimbingan Belajar Tatap Muka Terpercaya.</p>
        </footer>
    </div>
</template>
