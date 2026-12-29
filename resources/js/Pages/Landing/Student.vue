<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';
import HeroPhotoBackground from '@/Components/HeroPhotoBackground.vue';
import PublicFooter from '@/Components/PublicFooter.vue';

const props = defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    districts: { type: Array, default: () => [] },
    featuredTutors: { type: Array, default: () => [] },
    stats: {
        type: Object,
        default: () => ({ districts_count: 11, tutors_count: 0, completed_sessions: 0 }),
    },
});

const page = usePage();
const portalUrls = computed(() => page.props.portal?.urls || {
    main: 'https://tegoh.id',
    student: '/',
    tutor: 'https://tentor.tegoh.id',
    studentLogin: '/login',
    studentRegister: '/register',
    tutorLogin: 'https://tentor.tegoh.id/login',
});

const selectedSubject = ref('');
const selectedDistrictId = ref('');

const popularSubjects = [
    'Matematika SMA',
    'Fisika SMA',
    'Kimia SMA',
    'Biologi SMA',
    'Bahasa Inggris',
    'Persiapan UTBK/SNBT',
];

const districtOptions = computed(() => [
    { value: '', label: 'Semua Kecamatan Soloraya' },
    ...props.districts.map((district) => ({
        value: district.id,
        label: `${district.district_name} (${district.city})`,
    })),
]);

function handleSearch() {
    const params = {};
    if (selectedSubject.value) params.subject = selectedSubject.value;
    if (selectedDistrictId.value) params.district_id = selectedDistrictId.value;
    router.get(route('student.search'), params);
}

const openFaq = ref(null);
function toggleFaq(index) {
    openFaq.value = openFaq.value === index ? null : index;
}

const faqs = [
    {
        q: 'Bagaimana keamanan dana saya saat memesan tentor di TEGOH?',
        a: 'TEGOH menggunakan sistem Rekening Bersama (Escrow Guarantee 100%). Dana Anda ditahan dan baru dicairkan setelah sesi selesai, tentor memasukkan 6 digit PIN dari Anda, dan Anda mengonfirmasi. Jika Anda tidak mengonfirmasi atau melaporkan kendala, dana cair otomatis 24 jam setelah sesi berakhir.',
    },
    {
        q: 'Bagaimana kebijakan pembatalan atau jadwal ulang bagi murid?',
        a: 'Pembatalan minimal 24 jam sebelum sesi mengembalikan honor tentor (Rp 50.000/jam) secara penuh ke dompet Anda, dan pada H-24 s.d. H-2 jam kembali 50%. Biaya layanan Rp 10.000/jam tidak dikembalikan. Anda juga dapat mengajukan jadwal ulang mandiri hingga H-2 jam sebelum sesi dimulai.',
    },
    {
        q: 'Apa yang terjadi jika tentor tidak hadir (no-show)?',
        a: 'Murid dapat langsung menekan tombol "Laporkan Kendala" di halaman pesanan. Dana escrow dibekukan seketika dan Admin akan memproses pengembalian dana secara adil.',
    },
    {
        q: 'Siapa saja pengajar yang terdaftar di TEGOH?',
        a: 'Seluruh tentor telah melewati verifikasi identitas, berkas CV akademik dari kampus terkemuka (seperti UNS, UGM, dll), serta penetapan zonasi ajar.',
    },
];

// Rapikan isian bebas dari tentor hanya untuk tampilan, data profil tidak diubah
const tidyName = (value) => {
    const text = (value || '').trim();
    if (/^uns$/i.test(text)) return 'Universitas Sebelas Maret';
    return text === text.toLowerCase() ? text.replace(/(^|\s)\S/g, (char) => char.toUpperCase()) : text;
};

const tutorBio = (tutor) => {
    const bio = (tutor.bio || '').trim();
    return /[a-z]{3}/i.test(bio) ? bio : 'Siap mendampingi belajar tatap muka di rumahmu.';
};
</script>

<template>
    <Head title="TEGOH Murid - Cari Guru Privat Tatap Muka SMA Terbaik" />

    <div class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans selection:bg-[#355982] selection:text-white flex flex-col relative overflow-x-clip">
        <MaintenanceBanner />

        <!-- Sticky Navigation -->
        <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-3">
                <Link href="/" class="flex items-center gap-2.5 shrink-0">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl shadow-xs object-contain" />
                    <div class="flex items-center gap-1.5">
                        <span class="font-sans font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">
                            Murid
                        </span>
                    </div>
                </Link>

                <nav class="hidden lg:flex items-center space-x-6 text-sm font-semibold text-slate-600">
                    <a href="#search-section" class="hover:text-[#355982] transition">Cari Tentor</a>
                    <a href="#keunggulan" class="hover:text-[#355982] transition">Garansi Refund</a>
                    <a href="#how-it-works" class="hover:text-[#355982] transition">Cara Kerja</a>
                    <a v-if="featuredTutors.length > 0" href="#tutors-showcase" class="hover:text-[#355982] transition">Tentor Pilihan</a>
                    <Link :href="route('bank_soal.index')" class="hover:text-[#355982] transition">Bank Soal</Link>
                    <a href="#faq" class="hover:text-[#355982] transition">FAQ</a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <a
                        :href="portalUrls.tutor"
                        class="hidden sm:inline-flex px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-[#355982] transition whitespace-nowrap"
                    >
                        Portal Tentor
                    </a>
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex items-center px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold transition shadow-xs whitespace-nowrap"
                        >
                            Dashboard ({{ $page.props.auth.user.name.split(' ')[0] }})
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

        <!-- Hero + Search Card (Elevated Atmospheric Academic Band) -->
        <section class="relative overflow-hidden bg-[#F8FAFC] py-12 md:py-16">
            <HeroPhotoBackground
                variant="split"
                image-src="/images/hero/tutoring-2.jpg"
                image-alt="Diskusi bimbingan tatap muka siswa SMA bersama tentor TEGOH"
            />
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-semibold text-slate-900 leading-[1.15]">
                        Bimbingan Tatap Muka SMA Terbaik, <br class="hidden sm:inline" />
                        <span class="text-[#355982] italic font-medium">Datang ke Rumahmu</span>
                    </h1>
                    <p class="text-sm sm:text-base lg:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Temukan tentor mahasiswa berprestasi &amp; alumni terverifikasi sesuai zonasi rumahmu, bayar aman dengan Escrow 100%, dan belajar nyaman di rumah.
                    </p>

                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                        <a
                            href="#tutors-showcase"
                            v-if="featuredTutors.length > 0"
                            class="w-full sm:w-auto px-6 py-3 bg-[#355982] hover:bg-[#264263] text-white text-sm sm:text-base font-semibold rounded-lg shadow-sm transition flex items-center justify-center gap-2"
                        >
                            <span>Lihat Tentor Pilihan</span>
                        </a>
                        <Link
                            :href="route('student.search')"
                            v-else
                            class="w-full sm:w-auto px-6 py-3 bg-[#355982] hover:bg-[#264263] text-white text-sm sm:text-base font-semibold rounded-lg shadow-sm transition flex items-center justify-center gap-2"
                        >
                            <span>Jelajahi Daftar Tentor</span>
                        </Link>
                        <Link
                            :href="route('bank_soal.index')"
                            class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-300 text-slate-700 text-sm sm:text-base font-semibold rounded-lg hover:bg-slate-50 transition text-center shadow-2xs"
                        >
                            Jelajahi Bank Soal SMA
                        </Link>
                    </div>

                    <!-- Trust Strip -->
                    <div class="pt-4 border-t border-slate-200/80 grid grid-cols-3 gap-4 max-w-lg mx-auto lg:mx-0 text-left">
                        <div>
                            <div class="text-base sm:text-xl font-bold text-slate-900 tabular-nums">Rp 60.000</div>
                            <div class="text-xs text-slate-500">Tarif standar / jam</div>
                        </div>
                        <div>
                            <div class="text-base sm:text-xl font-bold text-emerald-700 tabular-nums">100%</div>
                            <div class="text-xs text-slate-500">Garansi Escrow</div>
                        </div>
                        <div>
                            <div class="text-base sm:text-xl font-bold text-[#355982] tabular-nums">{{ stats.districts_count || 11 }}</div>
                            <div class="text-xs text-slate-500">Kecamatan Soloraya</div>
                        </div>
                    </div>
                </div>

                <!-- Right Search Card (Clean White Surface) -->
                <div id="search-section" class="lg:col-span-5">
                    <div class="bg-white/95 backdrop-blur-md rounded-2xl p-6 sm:p-7 shadow-lg shadow-slate-900/5 border border-slate-200 space-y-5">
                        <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                            <span class="w-10 h-10 rounded-xl bg-blue-50 text-[#355982] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-lg sm:text-xl font-semibold text-slate-900">Cari Tentor Zonasi</h2>
                                <p class="text-xs text-slate-500">Pilih mata pelajaran &amp; kecamatan domisili</p>
                            </div>
                        </div>

                        <form @submit.prevent="handleSearch" class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mata Pelajaran SMA</label>
                                <div class="relative">
                                    <input
                                        v-model="selectedSubject"
                                        type="text"
                                        placeholder="Cari mata pelajaran atau jenjang..."
                                        class="w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-[#355982] focus:border-transparent"
                                    />
                                    <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="sub in popularSubjects"
                                    :key="sub"
                                    type="button"
                                    @click="selectedSubject = sub"
                                    class="text-xs font-semibold px-2.5 py-1 rounded-lg border transition"
                                    :class="selectedSubject === sub ? 'bg-[#355982] text-white border-[#355982]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                >
                                    {{ sub }}
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kecamatan Domisili (Soloraya)</label>
                                <SearchableSelect
                                    v-model="selectedDistrictId"
                                    :options="districtOptions"
                                    placeholder="Semua Kecamatan Soloraya"
                                    search-placeholder="Cari kecamatan atau kota..."
                                    empty-text="Kecamatan tidak ditemukan"
                                >
                                    <template #icon>
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </template>
                                </SearchableSelect>
                            </div>

                            <button
                                type="submit"
                                class="w-full py-3 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-sm transition shadow-sm"
                            >
                                Cari Tentor Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </section>

        <!-- Keunggulan Murid -->
        <section id="keunggulan" class="py-16 bg-white border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-slate-900">
                        Mengapa Belajar Tatap Muka di TEGOH <span class="italic font-medium text-[#355982]">Jauh Lebih Aman?</span>
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 mt-3">
                        Perlindungan penuh untuk siswa dan orang tua di setiap sesi belajar di rumah.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Escrow 100%</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Sistem Pembayaran Escrow</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Dana tersimpan aman di penampungan TEGOH dan baru dicairkan setelah sesi selesai dan terverifikasi dengan PIN.</p>
                    </div>
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">Perlindungan Murid</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Sengketa 1-Klik &amp; Refund</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Batal minimal 24 jam sebelum sesi, honor tentor Rp 50.000/jam kembali ke dompet. Lapor no-show tersedia 1-klik.</p>
                    </div>
                    <div class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#355982]">Kurasi Ketat</span>
                        <h3 class="text-base font-semibold text-slate-900 mt-1 mb-2">Tentor Terverifikasi Kampus</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Seluruh pengajar telah melewati verifikasi CV akademik, universitas asal, dan zonasi ajar.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4 Steps -->
        <section id="how-it-works" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-slate-900">4 Langkah Mudah Memulai Belajar</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">1</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Pilih Mapel &amp; Alamat</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Tentukan materi SMA dan tandai titik lokasi rumah Anda pada peta GPS.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">2</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Pilih Tentor &amp; Slot</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Tinjau latar belakang akademik tentor dan pilih jadwal luang yang pas.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-[#355982] text-white items-center justify-center font-bold text-sm mb-3">3</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Bayar via Escrow</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Isi Saldo Dompet lewat QRIS, tunggu verifikasi admin, lalu bayar sesi dengan saldo.</p>
                </div>
                <div class="bg-white rounded-xl p-6 border border-slate-200">
                    <span class="inline-flex w-8 h-8 rounded-full bg-emerald-600 text-white items-center justify-center font-bold text-sm mb-3">4</span>
                    <h3 class="text-base font-semibold text-slate-900 mb-1.5">Sesi Tatap Muka &amp; PIN</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">Berikan 6 digit PIN hanya setelah sesi selesai, lalu konfirmasi di halaman pesanan.</p>
                </div>
            </div>
        </section>

        <!-- Featured Tutors -->
        <section id="tutors-showcase" v-if="featuredTutors.length > 0" class="py-16 bg-white border-t border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-10 gap-3">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900">Tentor Terverifikasi Siap Mengajar</h2>
                        <p class="text-sm text-slate-600 mt-1">Mahasiswa &amp; alumni terkurasi di wilayah Soloraya.</p>
                    </div>
                    <Link :href="route('student.search')" class="text-sm font-semibold text-[#355982] hover:underline">
                        Lihat Semua Tentor →
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div
                        v-for="tutor in featuredTutors"
                        :key="tutor.id"
                        class="bg-[#F8FAFC] rounded-xl p-6 border border-slate-200 flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex items-start gap-3.5 mb-4">
                                <div class="w-12 h-12 rounded-xl bg-blue-100 overflow-hidden flex items-center justify-center font-bold text-lg text-[#355982] shrink-0">
                                    <img v-if="tutor.avatar_url" :src="tutor.avatar_url" :alt="tutor.name" class="w-full h-full object-cover" />
                                    <span v-else>{{ tutor.name.charAt(0) }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-semibold text-slate-900 truncate">{{ tutor.name }}</h3>
                                    <p class="text-xs font-semibold text-[#355982] truncate">{{ tidyName(tutor.major) }} • {{ tidyName(tutor.university) }}</p>
                                    <div v-if="tutor.total_reviews > 0" class="text-xs font-semibold text-amber-600 tabular-nums mt-0.5">
                                        ★ {{ tutor.rating_avg.toFixed(1) }} <span class="text-slate-400 font-normal">({{ tutor.total_reviews }} ulasan)</span>
                                    </div>
                                    <div v-else class="text-xs font-semibold text-emerald-700 mt-0.5">Tentor baru</div>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 line-clamp-2 mb-4 leading-relaxed">
                                {{ tutorBio(tutor) }}
                            </p>
                            <div class="flex flex-wrap gap-1.5 mb-5">
                                <span
                                    v-for="(subject, idx) in (tutor.subjects || []).slice(0, 3)"
                                    :key="idx"
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700"
                                >
                                    {{ subject }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200/80 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-500 block">Tarif Bimbingan</span>
                                <span class="text-base font-bold text-slate-900 tabular-nums">
                                    Rp 60.000 <span class="text-xs font-normal text-slate-500">/ jam</span>
                                </span>
                            </div>
                            <Link :href="route('student.tutor_profile', tutor.id)" class="px-3.5 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition">
                                Lihat Profil
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="py-16 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <h2 class="text-2xl sm:text-3xl font-semibold text-slate-900 text-center mb-8">FAQ Portal Murid</h2>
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

        <PublicFooter variant="student" />
    </div>
</template>
