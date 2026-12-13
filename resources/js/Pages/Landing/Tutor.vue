<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';
import HeroPhotoBackground from '@/Components/HeroPhotoBackground.vue';

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    stats: {
        type: Object,
        default: () => ({ districts_count: 11, tutors_count: 0, completed_sessions: 0 }),
    },
});

const page = usePage();
const portalUrls = computed(() => page.props.portal?.urls || {
    main: 'https://tegoh.id',
    student: 'https://murid.tegoh.id',
    tutor: '/',
});

const openFaq = ref(0);
const toggleFaq = (idx) => {
    openFaq.value = openFaq.value === idx ? null : idx;
};

const faqs = [
    {
        q: 'Berapa honor bersih yang diterima tentor per jam mengajar?',
        a: 'Standar honor bersih tentor TEGOH adalah Rp 50.000/jam. Dana masuk otomatis ke dompet tentor segera setelah Anda menginput 6-digit PIN verifikasi dari murid di akhir sesi.',
    },
    {
        q: 'Bagaimana perlindungan jika murid membatalkan sesi mendadak?',
        a: 'Jika murid membatalkan dalam rentang H-24 hingga H-2 jam sebelum jadwal mulai, sistem otomatis memberikan kompensasi sebesar 50% honor sesi ke dompet tentor.',
    },
    {
        q: 'Apa syarat mendaftar sebagai Mitra Tentor TEGOH?',
        a: 'Anda wajib berstatus mahasiswa aktif atau alumni perguruan tinggi, mengisi data akademik, mengunggah berkas CV (.pdf), serta memilih mata pelajaran dan kecamatan zonasi ajar.',
    },
];
</script>

<template>
    <Head title="TEGOH Tentor - Portal Mitra Pengajar Tatap Muka" />

    <div class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans selection:bg-[#355982] selection:text-white flex flex-col">
        <MaintenanceBanner />

        <!-- Top Navbar -->
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-3">
                <Link href="/" class="flex items-center gap-2.5 shrink-0">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl shadow-xs object-contain" />
                    <div class="flex items-center gap-1.5">
                        <span class="font-sans font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] border border-blue-200 uppercase">
                            Tentor
                        </span>
                    </div>
                </Link>

                <nav class="hidden lg:flex items-center space-x-7 text-sm font-semibold text-slate-600">
                    <a href="#keunggulan-tentor" class="hover:text-[#355982] transition">Keunggulan</a>
                    <a href="#alur-gabung" class="hover:text-[#355982] transition">Alur Bergabung</a>
                    <a href="#faq-tentor" class="hover:text-[#355982] transition">FAQ Tentor</a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <a
                        :href="portalUrls.student"
                        class="hidden sm:inline-flex px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-[#355982] transition whitespace-nowrap"
                    >
                        Portal Murid
                    </a>
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold transition shadow-xs whitespace-nowrap"
                        >
                            Dashboard Tentor
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition whitespace-nowrap"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold transition shadow-xs whitespace-nowrap"
                        >
                            Daftar
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Hero Section (Light TEGOH Navy Theme matching Student Portal) -->
        <section class="relative overflow-hidden bg-[#F8FAFC] py-12 md:py-16">
            <HeroPhotoBackground
                variant="split"
                image-src="/images/hero/tutoring-5.jpg"
                image-alt="Mitra pengajar mahasiswa dan alumni terbaik Soloraya"
            />
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <h1 class="text-3xl sm:text-5xl lg:text-[52px] font-semibold text-slate-900 leading-[1.15]">
                        Mengajar Lebih Fleksibel dengan
                        <span class="text-[#355982] italic font-medium">Honor Pasti di TEGOH</span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Atur sendiri jadwal slot mengajar mingguan dan zonasi kecamatan Anda di Soloraya dengan pencairan saldo honor yang transparan ke rekening bank lokal.
                    </p>

                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                        <Link
                            :href="route('register')"
                            class="w-full sm:w-auto px-6 py-3 bg-[#355982] hover:bg-[#264263] text-white text-sm sm:text-base font-semibold rounded-lg shadow-sm transition text-center"
                        >
                            Daftar Sebagai Mitra Tentor
                        </Link>
                        <Link
                            :href="route('login')"
                            class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-300 text-slate-700 text-sm sm:text-base font-semibold rounded-lg hover:bg-slate-50 transition text-center shadow-2xs"
                        >
                            Masuk Akun Tentor
                        </Link>
                    </div>

                    <!-- Trust Strip -->
                    <div class="pt-4 border-t border-slate-200/80 grid grid-cols-3 gap-4 max-w-lg mx-auto lg:mx-0 text-left">
                        <div>
                            <div class="text-base sm:text-xl font-bold text-slate-900 tabular-nums">Rp 50.000</div>
                            <div class="text-xs text-slate-500">Honor bersih / jam</div>
                        </div>
                        <div>
                            <div class="text-base sm:text-xl font-bold text-[#355982] tabular-nums">50%</div>
                            <div class="text-xs text-slate-500">Proteksi batal H-24..H-2</div>
                        </div>
                        <div>
                            <div class="text-base sm:text-xl font-bold text-slate-900 tabular-nums">{{ stats.districts_count || 11 }}+</div>
                            <div class="text-xs text-slate-500">Zonasi Soloraya</div>
                        </div>
                    </div>
                </div>

                <!-- Right Highlight Card (Clean White Surface) -->
                <div class="lg:col-span-5">
                    <div class="bg-white/95 backdrop-blur-md rounded-2xl p-6 sm:p-8 shadow-lg shadow-slate-900/5 border border-slate-200 space-y-6">
                        <div class="pb-5 border-b border-slate-100">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#355982]">Standar Honor Bersih</span>
                            <div class="text-3xl sm:text-4xl font-bold text-slate-900 tabular-nums mt-1">
                                Rp 50.000 <span class="text-sm font-normal text-slate-500">/ jam</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                                Masuk langsung ke dompet tentor segera setelah verifikasi 6-digit PIN murid selesai.
                            </p>
                        </div>

                        <div class="space-y-3.5 text-sm text-slate-700">
                            <div class="flex items-start gap-2.5">
                                <span class="w-2 h-2 rounded-full bg-[#355982] mt-2 shrink-0"></span>
                                <span><strong class="text-slate-900">Perlindungan H-24 s.d. H-2:</strong> Kompensasi 50% honor bila murid batal mendadak.</span>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-2 h-2 rounded-full bg-[#355982] mt-2 shrink-0"></span>
                                <span><strong class="text-slate-900">Zonasi Terkendali:</strong> Hanya menerima murid di kecamatan pilihan Anda.</span>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-2 h-2 rounded-full bg-[#355982] mt-2 shrink-0"></span>
                                <span><strong class="text-slate-900">Akses Modul &amp; RPP:</strong> Materi ajar interaktif tersedia gratis di portal.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </section>

        <!-- Benefit Cards -->
        <section id="keunggulan-tentor" class="py-16 bg-white border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-slate-900">
                        Dirancang untuk Kenyamanan Pengajar
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <h3 class="text-base font-semibold text-slate-900 mb-2">Jadwal &amp; Zonasi Bebas Atur</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Aktifkan slot jam luang melalui Timesheet Mingguan dan pilih kecamatan yang mudah Anda jangkau.</p>
                    </div>
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <h3 class="text-base font-semibold text-slate-900 mb-2">Perlindungan Pembatalan Adil</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Kompensasi 50% honor jika murid batal mendadak H-24 s.d. H-2, serta kuota pembatalan darurat 1x per 30 hari.</p>
                    </div>
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <h3 class="text-base font-semibold text-slate-900 mb-2">Pencairan Saldo Transparan</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Pantau saldo honor masuk per sesi dan ajukan penarikan dana ke rekening bank lokal beserta bukti transfer.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Steps -->
        <section id="alur-gabung" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 text-center mb-10">Alur Bergabung sebagai Tentor</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">1</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Registrasi &amp; Unggah CV</h3>
                    <p class="text-sm text-slate-600">Lengkapi profil universitas, jurusan, mapel ajar, dan berkas CV (.pdf).</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">2</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Kurasi Tim TEGOH</h3>
                    <p class="text-sm text-slate-600">Admin memverifikasi dokumen akademik dan mengaktifkan akun tentor Anda.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">3</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Atur Timesheet</h3>
                    <p class="text-sm text-slate-600">Tentukan jam luang mingguan dan terima notifikasi pemesanan murid.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-emerald-600 text-white items-center justify-center font-bold text-sm mb-3">4</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Mengajar &amp; Cairkan</h3>
                    <p class="text-sm text-slate-600">Input PIN dari murid setelah sesi tatap muka dan tarik honor kapan saja.</p>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq-tentor" class="py-14 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 text-center mb-8">FAQ Mitra Tentor</h2>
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
                <span>© 2026 <strong class="text-white">TEGOH Tentor</strong> (tentor.tegoh.id)</span>
                <div class="flex items-center gap-5">
                    <a :href="portalUrls.main" class="hover:text-white transition">Halaman Utama</a>
                    <a :href="portalUrls.student" class="hover:text-white transition">Portal Murid</a>
                    <span>support@tegoh.id</span>
                </div>
            </div>
        </footer>
    </div>
</template>
