<script setup>
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            districts_count: 11,
            tutors_count: 0,
            completed_sessions: 0,
        }),
    },
});

const page = usePage();
const portalUrls = computed(() => page.props.portal?.urls || {
    main: '/',
    student: 'https://murid.tegoh.id',
    tutor: 'https://tentor.tegoh.id',
    studentLogin: 'https://murid.tegoh.id/login',
    studentRegister: 'https://murid.tegoh.id/register',
    tutorLogin: 'https://tentor.tegoh.id/login',
    tutorRegister: 'https://tentor.tegoh.id/register',
});

const openFaq = ref(0);
const toggleFaq = (idx) => {
    openFaq.value = openFaq.value === idx ? null : idx;
};

const faqs = [
    {
        q: 'Mengapa TEGOH memisahkan Portal Murid dan Portal Tentor?',
        a: 'Pemisahan murid.tegoh.id dan tentor.tegoh.id menjaga keamanan sesi, mempercepat navigasi sesuai kebutuhan masing-masing peran, dan memisahkan alur pembayaran escrow murid dari jadwal serta penarikan honor tentor.',
    },
    {
        q: 'Bagaimana keamanan pembayaran di TEGOH bekerja?',
        a: 'Dana pembayaran murid ditampung aman di rekening escrow TEGOH. Honor baru dicairkan ke dompet tentor setelah tentor tiba di lokasi dan memasukkan 6 digit PIN check-in dari murid.',
    },
    {
        q: 'Bagaimana kebijakan pembatalan sesi tatap muka?',
        a: 'Pembatalan oleh murid lebih dari H-24 jam mengembalikan 100% honor ke dompet murid. Pembatalan H-24 s.d. H-2 jam memberikan kompensasi 50% honor bagi tentor. Pembatalan darurat oleh tentor mengembalikan 100% biaya murid secara instan.',
    },
];
</script>

<template>
    <Head title="TEGOH - Ekosistem Bimbingan Tatap Muka SMA Soloraya" />

    <div class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans selection:bg-[#355982] selection:text-white flex flex-col">
        <MaintenanceBanner />

        <!-- Top Navigation -->
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
                <a :href="portalUrls.main" class="flex items-center gap-2.5 shrink-0">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl shadow-xs object-contain" />
                    <span class="font-sans font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                </a>

                <nav class="hidden lg:flex items-center space-x-7 text-sm font-semibold text-slate-600">
                    <a href="#portals" class="hover:text-[#355982] transition">Pilih Portal</a>
                    <a href="#standar-keamanan" class="hover:text-[#355982] transition">Keamanan Escrow</a>
                    <a href="#cara-kerja" class="hover:text-[#355982] transition">Cara Kerja</a>
                    <a href="#faq" class="hover:text-[#355982] transition">FAQ</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-2.5">
                    <a
                        :href="portalUrls.student"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition"
                    >
                        Portal Murid
                    </a>
                    <a
                        :href="portalUrls.tutor"
                        class="px-3.5 sm:px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold transition shadow-xs"
                    >
                        Portal Tentor
                    </a>
                </div>
            </div>
        </header>

        <!-- Hero & Gateway Section -->
        <section id="portals" class="py-12 sm:py-16 lg:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="text-center max-w-3xl mx-auto space-y-4 mb-12">
                <span class="inline-flex items-center px-3 py-1 rounded-lg bg-blue-50 border border-blue-200/80 text-[#355982] text-[11px] font-semibold uppercase tracking-wider">
                    Ekosistem Bimbel Privat Soloraya • TEGOH.ID
                </span>
                <h1 class="text-3xl sm:text-5xl lg:text-[52px] font-semibold text-slate-900 leading-[1.16]">
                    Platform Bimbingan Belajar Tatap Muka
                    <span class="text-[#355982] italic font-medium">Teraman &amp; Terverifikasi</span>
                </h1>
                <p class="text-sm sm:text-base lg:text-lg text-slate-600 leading-relaxed">
                    Menghubungkan murid SMA dengan pengajar berkualitas dari kampus terkemuka melalui sistem Escrow 100% dan validasi kehadiran PIN Zero-Trust.
                </p>

                <!-- Compact Live Stats -->
                <div class="pt-3 inline-flex flex-wrap items-center justify-center gap-6 sm:gap-10 text-left">
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ stats.districts_count || 11 }}+</div>
                        <div class="text-xs text-slate-500">Kecamatan Soloraya</div>
                    </div>
                    <div class="h-7 w-px bg-slate-200 hidden sm:block"></div>
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ stats.tutors_count }}</div>
                        <div class="text-xs text-slate-500">Tentor Terverifikasi</div>
                    </div>
                    <div class="h-7 w-px bg-slate-200 hidden sm:block"></div>
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">100%</div>
                        <div class="text-xs text-slate-500">Garansi Escrow</div>
                    </div>
                </div>
            </div>

            <!-- Two Portal Gateway Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-5xl mx-auto">
                <!-- Card 1: Portal Murid -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 hover:border-[#355982] shadow-xs transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <div class="w-12 h-12 rounded-xl bg-blue-50 border border-blue-200/70 text-[#355982] flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                                MURID.TEGOH.ID
                            </span>
                        </div>

                        <h2 class="text-2xl font-semibold text-slate-900 mb-2">
                            Saya Murid / Orang Tua
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed mb-6">
                            Cari tentor privat terverifikasi sesuai zonasi kecamatan Anda, pesan jadwal fleksibel, akses bank soal SMA/UTBK, dan nikmati perlindungan refund penuh.
                        </p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5">
                        <a
                            :href="portalUrls.student"
                            class="flex-1 py-2.5 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold text-center transition shadow-xs"
                        >
                            Masuk / Cari Tentor →
                        </a>
                        <a
                            :href="portalUrls.studentRegister"
                            class="py-2.5 px-4 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs sm:text-sm font-semibold text-center transition"
                        >
                            Daftar Murid
                        </a>
                    </div>
                </div>

                <!-- Card 2: Portal Tentor -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 hover:border-[#355982] shadow-xs transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200/70 text-amber-700 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                </svg>
                            </div>
                            <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-lg bg-blue-50 text-[#355982] border border-blue-200">
                                TENTOR.TEGOH.ID
                            </span>
                        </div>

                        <h2 class="text-2xl font-semibold text-slate-900 mb-2">
                            Saya Mitra Tentor
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed mb-6">
                            Mengajar lebih fleksibel dengan standar honor bersih Rp 50.000/jam, atur sendiri slot waktu mingguan serta zonasi ajar, dan nikmati perlindungan pembatalan adil.
                        </p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5">
                        <a
                            :href="portalUrls.tutor"
                            class="flex-1 py-2.5 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold text-center transition shadow-xs"
                        >
                            Masuk Portal Tentor →
                        </a>
                        <a
                            :href="portalUrls.tutorRegister"
                            class="py-2.5 px-4 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs sm:text-sm font-semibold text-center transition"
                        >
                            Daftar Jadi Tentor
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Security Pillars -->
        <section id="standar-keamanan" class="py-16 bg-white border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#355982]">Arsitektur Kepercayaan</span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-slate-900 mt-1.5">
                        Standar Keamanan &amp; Operasional TEGOH
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Escrow 100%</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Rekening Bersama Aman</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Dana ditahan aman oleh platform hingga sesi tatap muka selesai dan terverifikasi.
                        </p>
                    </div>

                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#355982]">Zero-Trust PIN</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Validasi Kehadiran PIN</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Kode PIN check-in hanya dipegang murid dan diinput tentor saat tiba di lokasi bimbingan.
                        </p>
                    </div>

                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Perlindungan Adil</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Kebijakan Pembatalan Jelas</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Aturan waktu H-24 &amp; H-2 jam melindungi hak refund murid sekaligus kompensasi tentor.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Brief How It Works -->
        <section id="cara-kerja" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center text-sm font-bold mb-3">1</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Pilih Portal Sesuai Peran</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Murid masuk ke <code class="text-xs bg-slate-100 px-1 py-0.5 rounded">murid.tegoh.id</code>, sedangkan pengajar masuk ke <code class="text-xs bg-slate-100 px-1 py-0.5 rounded">tentor.tegoh.id</code>.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center text-sm font-bold mb-3">2</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Reservasi &amp; Dana Escrow</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Tentukan jadwal dan titik lokasi GPS rumah belajar, lalu bayar aman via QRIS, VA, atau Saldo Dompet.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-emerald-600 text-white items-center justify-center text-sm font-bold mb-3">3</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Belajar &amp; Verifikasi PIN</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Tentor hadir di rumah murid, melakukan verifikasi 6-digit PIN, dan honor cair otomatis ke dompet tentor.</p>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="py-14 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 text-center mb-8">
                Pertanyaan Umum
            </h2>
            <div class="space-y-3">
                <div v-for="(faq, index) in faqs" :key="index" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <button
                        type="button"
                        @click="toggleFaq(index)"
                        class="w-full px-5 py-4 text-left font-semibold text-sm sm:text-base text-slate-900 flex items-center justify-between gap-3 hover:bg-slate-50 transition"
                    >
                        <span>{{ faq.q }}</span>
                        <span class="text-[#355982] font-bold">{{ openFaq === index ? '−' : '+' }}</span>
                    </button>
                    <div v-show="openFaq === index" class="px-5 pb-4 pt-2 text-sm text-slate-600 leading-relaxed border-t border-slate-100 bg-slate-50/50">
                        {{ faq.a }}
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="mt-auto bg-slate-900 text-slate-300 py-10 border-t border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <div class="flex items-center gap-2.5">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-7 h-7 rounded-lg object-contain" />
                    <span class="font-bold text-white tracking-wider">TEGOH</span>
                    <span>— Bimbingan Tatap Muka SMA Soloraya</span>
                </div>
                <div class="flex items-center gap-5">
                    <a :href="portalUrls.student" class="hover:text-white transition">Portal Murid</a>
                    <a :href="portalUrls.tutor" class="hover:text-white transition">Portal Tentor</a>
                    <span>support@tegoh.id</span>
                </div>
            </div>
        </footer>
    </div>
</template>
