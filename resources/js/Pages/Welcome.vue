<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    districts: {
        type: Array,
        default: () => [],
    },
    featuredTutors: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            districts_count: 11,
            tutors_count: 2,
            completed_sessions: 4,
        }),
    },
});

// Search form state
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

function handleSearch() {
    const params = {};
    if (selectedSubject.value) params.subject = selectedSubject.value;
    if (selectedDistrictId.value) params.district_id = selectedDistrictId.value;

    router.get(route('student.search'), params);
}

function selectSubjectTag(subject) {
    selectedSubject.value = subject;
}

// FAQ Accordion state
const openFaq = ref(null);
function toggleFaq(index) {
    openFaq.value = openFaq.value === index ? null : index;
}

const faqs = [
    {
        q: 'Bagaimana keamanan dana saya saat memesan tentor di TEGOH?',
        a: 'TEGOH menggunakan sistem Rekening Bersama (Escrow Guarantee 100%). Uang pembayaran Anda tersimpan aman di sistem penampungan TEGOH dan TIDAK akan dicairkan ke dompet tentor sebelum sesi bimbingan selesai diverifikasi oleh kedua belah pihak.'
    },
    {
        q: 'Apa yang terjadi jika tentor tidak hadir (no-show)?',
        a: 'Jika tentor tidak hadir sesuai waktu yang disepakati, murid dapat langsung menekan tombol "Laporkan Sengketa (Dispute)" pada halaman pesanan. Dana escrow akan dibekukan seketika dan admin akan memediasi pengembalian dana (refund 100%) ke saldo dompet murid.'
    },
    {
        q: 'Bagaimana cara menentukan titik lokasi bimbingan?',
        a: 'Saat memesan bimbingan, sistem kami menyediakan peta interaktif Leaflet / OpenStreetMap. Anda cukup menekan tombol "Deteksi Lokasi Saya Saat Ini" atau menggeser pin lokasi langsung ke depan pagar/teras rumah Anda. Tentor dapat langsung membuka navigasi Google Maps ke titik akurat tersebut.'
    },
    {
        q: 'Siapa saja pengajar yang terdaftar di TEGOH?',
        a: 'Seluruh pengajar di TEGOH adalah mahasiswa berprestasi dan alumni dari perguruan tinggi terkemuka (seperti UNS, UGM, dll) yang telah melalui verifikasi identitas, CV akademik, dan kurasi mata pelajaran oleh tim TEGOH.'
    },
    {
        q: 'Bagaimana cara mendaftar sebagai pengajar (Tentor)?',
        a: 'Cukup pilih "Daftar sebagai Tentor", lengkapi profil akademik, unggah CV/transkrip, tentukan mata pelajaran yang ingin diajarkan, atur zona wilayah kecamatan yang sanggup Anda jangkau, dan tetapkan tarif per jam Anda sendiri.'
    }
];

const testimonials = [
    {
        name: 'Rian Prasetyo',
        role: 'Siswa Kelas 12 SMA Negeri 1 Surakarta',
        text: 'Sangat terbantu untuk persiapan UTBK SNBT Fisika! Tentornya sabar menjelaskan dari konsep dasar rumus dan siap datang ke rumah di Jebres tepat waktu.',
        rating: 5,
        avatar: '👨‍🎓',
    },
    {
        name: 'Ibu Ratna Dewi',
        role: 'Orang Tua Murid di Solo Baru (Grogol)',
        text: 'Sebagai orang tua, fitur Escrow TEGOH memberikan rasa tenang luar biasa. Uang aman, tentor datang terverifikasi, dan ada PIN sesi saat mulai les.',
        rating: 5,
        avatar: '👩‍💼',
    },
    {
        name: 'Farhan Maulana',
        role: 'Siswa Kelas 11 SMA Batik 1 Surakarta',
        text: 'Bisa konsultasi foto soal PR Matematika lewat chat sebelum sesi les dimulai! Format fotonya ringan dan cepat terbuka di HP.',
        rating: 5,
        avatar: '🧑‍💻',
    }
];
</script>

<template>
    <Head title="TEGOH - Bimbingan Belajar Tatap Muka SMA Terbaik di Rumahmu" />

    <div class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans selection:bg-[#355982] selection:text-white flex flex-col relative overflow-x-hidden">
        <!-- Ambient Decorative Glows -->
        <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-[12%] -left-[10%] w-[60%] h-[60%] bg-[#355982]/10 rounded-full blur-[140px]"></div>
            <div class="absolute top-[25%] -right-[12%] w-[55%] h-[55%] bg-[#00D615]/10 rounded-full blur-[160px]"></div>
            <div class="absolute top-[65%] -left-[10%] w-[45%] h-[45%] bg-[#355982]/5 rounded-full blur-[140px]"></div>
        </div>

        <!-- Sticky Navigation Header -->
        <header class="sticky top-0 z-50 bg-white/85 backdrop-blur-md border-b border-slate-200/80 transition-all duration-200 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                <!-- Brand Logo -->
                <Link :href="'/'" class="flex items-center gap-3 group">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-11 h-11 rounded-xl shadow-md group-hover:scale-105 transition duration-200 object-contain" />
                    <span class="text-2xl sm:text-[27px] font-black tracking-tight text-[#355982]">TEGOH</span>
                </Link>

                <!-- Desktop Quick Links -->
                <nav class="hidden lg:flex items-center space-x-7 text-sm font-semibold text-slate-600">
                    <a href="#search-section" class="hover:text-[#355982] transition">Cari Tentor</a>
                    <a href="#how-it-works" class="hover:text-[#355982] transition">Cara Kerja</a>
                    <a href="#keunggulan" class="hover:text-[#355982] transition">Garansi Escrow</a>
                    <a href="#tutors-showcase" class="hover:text-[#355982] transition">Tentor Pilihan</a>
                    <Link :href="route('bank_soal.index')" class="hover:text-[#355982] transition flex items-center gap-1">
                        Bank Soal <span class="text-[10px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded-full font-bold">Gratis</span>
                    </Link>
                    <a href="#faq" class="hover:text-[#355982] transition">FAQ</a>
                </nav>

                <!-- Auth CTA Buttons -->
                <div class="flex items-center gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#355982] text-white text-sm font-bold shadow-md hover:bg-[#284464] active:scale-[0.98] transition duration-200"
                        >
                            <span>Dashboard ({{ $page.props.auth.user.name.split(' ')[0] }})</span>
                            <span>→</span>
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-4 py-2.5 text-sm font-bold text-slate-700 hover:text-[#355982] hover:bg-slate-100 rounded-xl transition"
                        >
                            Masuk
                        </Link>
                        <a
                            href="#roles"
                            class="hidden sm:inline-flex items-center px-5 py-2.5 rounded-xl bg-[#355982] text-white text-sm font-bold shadow-md hover:bg-[#284464] active:scale-[0.98] transition duration-200"
                        >
                            Daftar Sekarang
                        </a>
                    </template>
                </div>
            </div>
        </header>

        <!-- HERO SECTION -->
        <section class="relative z-10 pt-12 pb-20 md:pt-20 md:pb-28 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Left Column: Copywriting & Value Prop -->
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-slate-900 tracking-tight leading-[1.2] sm:leading-[1.15]">
                        Bimbingan Tatap Muka SMA Terbaik, <br class="hidden sm:inline" />
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#355982] via-[#2A496C] to-emerald-600">
                            Datang ke Rumahmu
                        </span>
                    </h1>

                    <!-- Trust Highlights Mini Badges -->
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2.5 sm:gap-3 text-xs font-bold text-slate-600">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200/80">
                            <span class="text-emerald-600">🛡️</span> Garansi Escrow 100%
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200/80">
                            <span class="text-[#355982]">📍</span> Zonasi GPS Soloraya
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200/80">
                            <span class="text-amber-500">⭐</span> Tentor Top PTN
                        </span>
                    </div>

                    <!-- Callout to Role Action -->
                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3 pt-1">
                        <a
                            href="#search-section"
                            class="w-full sm:w-auto px-7 py-3.5 bg-gradient-to-r from-[#355982] to-[#254264] text-white text-base font-extrabold rounded-2xl shadow-lg shadow-blue-900/25 hover:shadow-xl hover:shadow-blue-900/35 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 text-center flex items-center justify-center gap-2"
                        >
                            <span>🔍 Mulai Cari Tentor</span>
                            <span>→</span>
                        </a>
                        <a
                            href="#roles"
                            class="w-full sm:w-auto px-6 py-3.5 bg-white border border-slate-300 text-slate-700 text-base font-bold rounded-2xl hover:bg-slate-50 hover:border-slate-400 active:scale-[0.99] transition duration-200 text-center shadow-xs"
                        >
                            🎓 Gabung Jadi Tentor
                        </a>
                    </div>

                    <!-- Modern Social Proof -->
                    <div class="pt-1 flex items-center justify-center lg:justify-start gap-3">
                        <div class="flex -space-x-2">
                            <span class="w-8 h-8 rounded-full ring-2 ring-white bg-[#355982] text-white flex items-center justify-center font-bold text-xs shadow-xs">🎓</span>
                            <span class="w-8 h-8 rounded-full ring-2 ring-white bg-emerald-500 text-white flex items-center justify-center font-bold text-xs shadow-xs">📚</span>
                            <span class="w-8 h-8 rounded-full ring-2 ring-white bg-amber-500 text-white flex items-center justify-center font-bold text-xs shadow-xs">⭐</span>
                        </div>
                        <div class="text-xs text-slate-600 font-medium text-left">
                            <span class="font-black text-slate-900">4.9/5.0</span> kepuasan murid & orang tua di Soloraya
                        </div>
                    </div>
                </div>

                <!-- Right Column: Interactive Search & Booking Form (Zero Mockup!) -->
                <div id="search-section" class="lg:col-span-5">
                    <div class="bg-white/95 backdrop-blur-md rounded-3xl p-6 sm:p-8 shadow-2xl shadow-blue-950/10 border border-slate-200/90 relative">
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-blue-100 text-[#355982] flex items-center justify-center font-bold text-base shadow-xs">
                                    🎯
                                </span>
                                <div>
                                    <h2 class="text-lg font-black text-slate-900">
                                        Cari Tentor Zonasi
                                    </h2>
                                    <p class="text-[11px] text-slate-500 font-medium">Temukan guru privat terdekat</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/70 flex items-center gap-1.5 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Siap Datang
                            </span>
                        </div>

                        <form @submit.prevent="handleSearch" class="space-y-4">
                            <!-- Mata Pelajaran Input -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                    Mata Pelajaran SMA
                                </label>
                                <div class="relative">
                                    <input
                                        v-model="selectedSubject"
                                        type="text"
                                        placeholder="Contoh: Matematika, Fisika, Biologi..."
                                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-[#355982] focus:border-transparent transition"
                                    />
                                    <span class="absolute left-3.5 top-3.5 text-slate-400 text-sm">📚</span>
                                </div>
                            </div>

                            <!-- Quick Subject Tags -->
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <button
                                    v-for="sub in popularSubjects"
                                    :key="sub"
                                    type="button"
                                    @click="selectSubjectTag(sub)"
                                    class="text-[11px] font-semibold px-2.5 py-1 rounded-lg border transition"
                                    :class="selectedSubject === sub ? 'bg-[#355982] text-white border-[#355982]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                >
                                    {{ sub }}
                                </button>
                            </div>

                            <!-- Kecamatan / Zonasi Select -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                    Kecamatan Domisili (Soloraya)
                                </label>
                                <div class="relative">
                                    <select
                                        v-model="selectedDistrictId"
                                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-[#355982] focus:border-transparent transition bg-white"
                                    >
                                        <option value="">Semua Kecamatan Soloraya</option>
                                        <option
                                            v-for="dist in districts"
                                            :key="dist.id"
                                            :value="dist.id"
                                        >
                                            {{ dist.district_name }} ({{ dist.city }})
                                        </option>
                                    </select>
                                    <span class="absolute left-3.5 top-3.5 text-slate-400 text-sm">📍</span>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <button
                                type="submit"
                                class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-[#355982] to-[#254264] hover:from-[#2a496c] hover:to-[#1d3550] text-white font-extrabold text-sm shadow-lg shadow-blue-950/20 active:scale-[0.99] transition duration-200 flex items-center justify-center gap-2"
                            >
                                <span>Cari Tentor Sekarang</span>
                                <span>→</span>
                            </button>
                        </form>

                        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                            <span>🔒 Dilindungi Garansi Escrow TEGOH</span>
                            <span>📍 Penjemputan GPS Akurat</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KEUNGGULAN / NILAI UTAMA (ATM FIGMA PRINCIPLE) -->
        <section id="keunggulan" class="relative z-10 py-16 bg-white border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-14">
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                        Keamanan & Kenyamanan Belajar
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                        Mengapa Belajar Tatap Muka di <span class="text-[#355982]">TEGOH</span> Jauh Lebih Aman?
                    </h2>
                    <p class="text-slate-600 mt-3 text-sm sm:text-base">
                        Kami memadukan kenyamanan belajar tatap muka di rumah dengan keamanan transaksi digital modern.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Feature 1: Escrow -->
                    <div class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/80 hover:border-[#355982] transition group">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                            🛡️
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">
                            Garansi Escrow 100%
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Dana bimbingan Anda ditahan aman di rekening penampung TEGOH. Honor baru dicairkan setelah kedua belah pihak mengonfirmasi sesi selesai.
                        </p>
                    </div>

                    <!-- Feature 2: Anti No-Show & Dispute -->
                    <div class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/80 hover:border-[#355982] transition group">
                        <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-700 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                            ⚖️
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">
                            Sengketa 1-Klik & Refund
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Jika tentor tidak hadir (no-show), laporkan sengketa langsung dari dashboard. Dana escrow dibekukan dan mediasi admin mengembalikan dana secara adil.
                        </p>
                    </div>

                    <!-- Feature 3: GPS Leaflet -->
                    <div class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/80 hover:border-[#355982] transition group">
                        <div class="w-12 h-12 rounded-2xl bg-blue-100 text-[#355982] flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                            📍
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">
                            Peta Lokasi GPS Presisi
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Peta interaktif Leaflet OpenStreetMap gratis memudahkan murid menandai teras rumah dan memberi tentor navigasi Google Maps akurat.
                        </p>
                    </div>

                    <!-- Feature 4: Chat Foto WebP -->
                    <div class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/80 hover:border-[#355982] transition group">
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                            💬
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">
                            Tanya PR & Chat Realtime
                        </h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Kirim foto soal tugas di chat bimbingan. Kompresi otomatis WebP menyusutkan ukuran foto hingga 97% tanpa membebani kuota internet.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CARA KERJA (HOW IT WORKS) -->
        <section id="how-it-works" class="relative z-10 py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                    Alur Praktis & Transparan
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                    4 Langkah Mudah Memulai Belajar
                </h2>
                <p class="text-slate-600 mt-2 text-sm sm:text-base">
                    Dari penentuan jadwal hingga tentor hadir di ruang belajarmu.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Step 1 -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 relative">
                    <div class="w-10 h-10 rounded-full bg-[#355982] text-white flex items-center justify-center font-black text-base mb-4 shadow-sm">
                        1
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2">
                        Pilih Mapel & Alamat
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tentukan materi belajar SMA yang ingin dikuasai dan tandai titik lokasi bimbingan via peta GPS.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 relative">
                    <div class="w-10 h-10 rounded-full bg-[#355982] text-white flex items-center justify-center font-black text-base mb-4 shadow-sm">
                        2
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2">
                        Pilih Tentor & Jam Luang
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Lihat portofolio akademik tentor dari kampus favorit dan pilih slot jadwal luang yang sesuai.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 relative">
                    <div class="w-10 h-10 rounded-full bg-[#355982] text-white flex items-center justify-center font-black text-base mb-4 shadow-sm">
                        3
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2">
                        Bayar via Escrow Aman
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Lakukan pembayaran instan via QRIS / Virtual Account. Dana tertampung aman di escrow TEGOH.
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 relative">
                    <div class="w-10 h-10 rounded-full bg-[#00D615] text-slate-900 flex items-center justify-center font-black text-base mb-4 shadow-sm">
                        4
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900 mb-2">
                        Sesi Tatap Muka & PIN
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tentor tiba di rumahmu, konfirmasi PIN check-in, dan pelajari materi pelajaran dengan nyaman.
                    </p>
                </div>
            </div>
        </section>

        <!-- SHOWCASE TENTOR PILIHAN (DATABASE WIRED) -->
        <section id="tutors-showcase" v-if="featuredTutors.length > 0" class="relative z-10 py-16 bg-white border-t border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                            Pengajar Berprestasi
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                            Tentor Terverifikasi Siap Mengajar
                        </h2>
                        <p class="text-slate-600 mt-2 text-sm sm:text-base">
                            Mahasiswa & alumni terbaik yang telah terkurasi identitas serta kecakapan akademiknya.
                        </p>
                    </div>
                    <Link
                        :href="route('student.search')"
                        class="mt-4 sm:mt-0 inline-flex items-center gap-2 text-sm font-bold text-[#355982] hover:underline"
                    >
                        <span>Lihat Semua Tentor Soloraya</span>
                        <span>→</span>
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div
                        v-for="tutor in featuredTutors"
                        :key="tutor.id"
                        class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-[#355982] transition duration-300 flex flex-col justify-between group"
                    >
                        <div>
                            <!-- Header Profile -->
                            <div class="flex items-start gap-4 mb-4">
                                <div class="w-14 h-14 rounded-2xl bg-blue-100 overflow-hidden flex items-center justify-center font-bold text-xl text-[#355982] shrink-0 border border-blue-200">
                                    <img
                                        v-if="tutor.avatar_url"
                                        :src="tutor.avatar_url"
                                        :alt="tutor.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else>{{ tutor.name.charAt(0) }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="text-base font-bold text-slate-900 truncate">
                                            {{ tutor.name }}
                                        </h3>
                                        <span class="text-emerald-500 text-sm" title="Terverifikasi">✓</span>
                                    </div>
                                    <p class="text-xs font-semibold text-[#355982] truncate">
                                        {{ tutor.major }} • {{ tutor.university }}
                                    </p>
                                    <div class="flex items-center gap-1 mt-1 text-xs text-amber-500 font-bold">
                                        <span>★ {{ tutor.rating_avg.toFixed(1) }}</span>
                                        <span class="text-slate-400 font-normal">({{ tutor.total_reviews }} ulasan)</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Bio snippet -->
                            <p class="text-xs text-slate-600 line-clamp-2 mb-4 leading-relaxed">
                                {{ tutor.bio || 'Tentor berpengalaman siap membantu pembelajaran tatap muka SMA dan persiapan ujian masuk perguruan tinggi.' }}
                            </p>

                            <!-- Subjects Tags -->
                            <div class="flex flex-wrap gap-1.5 mb-6">
                                <span
                                    v-for="(subject, sIndex) in (tutor.subjects || []).slice(0, 3)"
                                    :key="sIndex"
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700"
                                >
                                    {{ subject }}
                                </span>
                            </div>
                        </div>

                        <!-- Price & Action -->
                        <div class="pt-4 border-t border-slate-200/80 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-500 block">Tarif Bimbingan</span>
                                <span class="text-base font-black text-slate-900">
                                    Rp {{ tutor.hourly_rate.toLocaleString('id-ID') }}
                                    <span class="text-[11px] font-normal text-slate-500">/jam</span>
                                </span>
                            </div>
                            <Link
                                :href="route('student.tutor_profile', tutor.id)"
                                class="px-4 py-2 rounded-xl bg-[#355982] text-white text-xs font-bold shadow-sm hover:bg-[#284464] transition"
                            >
                                Lihat Profil →
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- BANK SOAL & MODUL UTBK CALLOUT -->
        <section id="bank-soal" class="relative z-10 py-16 bg-gradient-to-br from-[#355982] to-[#1E3A5F] text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-8 space-y-4">
                        <span class="inline-block text-xs font-extrabold uppercase tracking-wider px-3 py-1 bg-white/15 backdrop-blur-xs rounded-full border border-white/20">
                            📖 Fasilitas Siswa TEGOH
                        </span>
                        <h2 class="text-3xl sm:text-4xl font-black tracking-tight leading-tight">
                            Akses Bank Soal & Rangkuman Materi SMA Gratis
                        </h2>
                        <p class="text-blue-100 text-sm sm:text-base max-w-2xl leading-relaxed">
                            Tersedia ribuan modul latihan soal kurikulum Merdeka, rangkuman rumus cepat Fisika, Matematika, Kimia, hingga bank soal simulasi UTBK/SNBT yang dapat diunduh kapan saja oleh murid terdaftar.
                        </p>
                        <div class="flex flex-wrap gap-4 pt-2">
                            <Link
                                :href="route('bank_soal.index')"
                                class="px-6 py-3 bg-white text-[#355982] text-sm font-black rounded-xl shadow-lg hover:bg-blue-50 transition"
                            >
                                Jelajahi Bank Soal SMA →
                            </Link>
                        </div>
                    </div>
                    <div class="lg:col-span-4 flex justify-center lg:justify-end">
                        <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 flex flex-col items-center justify-center p-6 text-center shadow-xl">
                            <span class="text-4xl sm:text-5xl mb-2">📚</span>
                            <span class="text-sm font-extrabold">Bank Soal</span>
                            <span class="text-xs text-blue-200">Terbuka 24/7</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PILIH PERAN ANDA (ROLE CARDS FIGMA-STYLE ATM) -->
        <section id="roles" class="relative z-10 py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                    Mulai Perjalanan Anda
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                    Pilih Peran Anda di <span class="text-[#355982]">TEGOH</span>
                </h2>
                <p class="text-slate-600 mt-2 text-sm sm:text-base">
                    Apakah Anda siswa yang ingin meningkatkan prestasi, atau pengajar yang ingin berbagi ilmu?
                </p>
            </div>

            <!-- Role Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl mx-auto">
                <!-- Card 1: Murid (Learner) -->
                <div class="bg-white rounded-3xl p-8 shadow-xl shadow-blue-900/5 border border-slate-200/80 hover:border-[#355982] transition-all duration-300 flex flex-col justify-between group hover:-translate-y-1">
                    <div>
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center text-3xl group-hover:scale-110 group-hover:bg-[#355982] group-hover:text-white transition duration-300 shadow-sm">
                                📖
                            </div>
                            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                Murid / Siswa
                            </span>
                        </div>

                        <h3 class="text-2xl font-black text-slate-900 mb-1">
                            Murid (Learner)
                        </h3>
                        <p class="text-sm font-bold text-[#355982] mb-3">
                            Bimbingan Tatap Muka & Latihan Soal SMA
                        </p>
                        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                            Cari tentor privat berprestasi yang siap datang langsung ke lokasimu. Jadwalkan sesi belajar fleksibel dengan jaminan dana aman 100%.
                        </p>

                        <!-- Key Benefits -->
                        <div class="space-y-3 mb-8">
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Filter tentor sesuai <strong>zonasi alamat domisili</strong></span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Cek matriks ketersediaan jam luang tentor</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Akses gratis Bank Soal dan persiapan UTBK</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Pembayaran aman dengan proteksi sistem Escrow</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 pt-4 border-t border-slate-100">
                        <Link
                            :href="route('register', { role: 'STUDENT' })"
                            class="w-full flex items-center justify-center py-3.5 px-6 rounded-2xl bg-[#355982] text-white font-bold text-sm shadow-md hover:bg-[#284464] active:scale-[0.99] transition duration-200"
                        >
                            Daftar sebagai Murid →
                        </Link>
                        <Link
                            :href="route('login', { role: 'STUDENT' })"
                            class="w-full flex items-center justify-center py-2.5 px-6 rounded-2xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition duration-200"
                        >
                            Sudah punya akun? Masuk Murid
                        </Link>
                    </div>
                </div>

                <!-- Card 2: Tentor (Expert) -->
                <div class="bg-white rounded-3xl p-8 shadow-xl shadow-blue-900/5 border border-slate-200/80 hover:border-[#355982] transition-all duration-300 flex flex-col justify-between group hover:-translate-y-1">
                    <div>
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl group-hover:scale-110 group-hover:bg-[#355982] group-hover:text-white transition duration-300 shadow-sm">
                                🎓
                            </div>
                            <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-blue-50 text-[#355982] border border-blue-200/60">
                                Pengajar / Tentor
                            </span>
                        </div>

                        <h3 class="text-2xl font-black text-slate-900 mb-1">
                            Tentor (Expert)
                        </h3>
                        <p class="text-sm font-bold text-[#355982] mb-3">
                            Peluang Mengajar Fleksibel & Honor Transparan
                        </p>
                        <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                            Bagikan ilmu akademismu untuk membantu siswa SMA. Tentukan mata pelajaran favoritmu, zona jangkauan ajar, dan atur tarif per jam secara mandiri.
                        </p>

                        <!-- Key Benefits -->
                        <div class="space-y-3 mb-8">
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Pilih sendiri <strong>mata pelajaran & zona ajar</strong></span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Verifikasi terpercaya dengan verifikasi identitas & CV</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Terima pesanan dengan tombol Terima/Tolak fleksibel</span>
                            </div>
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                                <span class="text-[#00D615] font-bold">✓</span>
                                <span>Pencairan honor kilat langsung ke rekening Anda</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 pt-4 border-t border-slate-100">
                        <Link
                            :href="route('register', { role: 'TUTOR' })"
                            class="w-full flex items-center justify-center py-3.5 px-6 rounded-2xl bg-[#355982] text-white font-bold text-sm shadow-md hover:bg-[#284464] active:scale-[0.99] transition duration-200"
                        >
                            Daftar sebagai Tentor →
                        </Link>
                        <Link
                            :href="route('login', { role: 'TUTOR' })"
                            class="w-full flex items-center justify-center py-2.5 px-6 rounded-2xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition duration-200"
                        >
                            Sudah punya akun? Masuk Tentor
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- TESTIMONIALS -->
        <section class="relative z-10 py-16 bg-white border-t border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-14">
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                        Ulasan Pengguna
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                        Kisah Sukses Siswa & Orang Tua
                    </h2>
                    <p class="text-slate-600 mt-2 text-sm sm:text-base">
                        Pengalaman nyata belajar tatap muka privat di kawasan Soloraya.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div
                        v-for="(item, i) in testimonials"
                        :key="i"
                        class="bg-[#F8FAFC] rounded-3xl p-6 border border-slate-200/80 flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex items-center gap-1 text-amber-500 mb-4">
                                <span v-for="s in item.rating" :key="s">★</span>
                            </div>
                            <p class="text-sm text-slate-700 italic mb-6 leading-relaxed">
                                "{{ item.text }}"
                            </p>
                        </div>
                        <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
                            <span class="text-3xl">{{ item.avatar }}</span>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">{{ item.name }}</h4>
                                <p class="text-xs text-slate-500">{{ item.role }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ SECTION -->
        <section id="faq" class="relative z-10 py-20 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-xs font-extrabold uppercase tracking-widest text-[#355982] bg-blue-50 px-3 py-1 rounded-full border border-blue-200/60">
                    Pertanyaan Umum
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-slate-900 mt-3">
                    Frequently Asked Questions (FAQ)
                </h2>
                <p class="text-slate-600 mt-2 text-sm sm:text-base">
                    Segala hal yang perlu Anda ketahui tentang bimbingan belajar tatap muka TEGOH.
                </p>
            </div>

            <div class="space-y-4">
                <div
                    v-for="(faq, index) in faqs"
                    :key="index"
                    class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs"
                >
                    <button
                        @click="toggleFaq(index)"
                        type="button"
                        class="w-full px-6 py-4.5 text-left font-bold text-slate-900 flex items-center justify-between gap-4 hover:bg-slate-50 transition"
                    >
                        <span class="text-base">{{ faq.q }}</span>
                        <span class="text-lg font-black text-[#355982] shrink-0">
                            {{ openFaq === index ? '−' : '+' }}
                        </span>
                    </button>
                    <div
                        v-show="openFaq === index"
                        class="px-6 pb-5 pt-1 text-sm text-slate-600 leading-relaxed border-t border-slate-100 bg-slate-50/50"
                    >
                        {{ faq.a }}
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="mt-auto bg-slate-900 text-slate-300 py-12 border-t border-slate-800 relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                    <!-- Col 1: Brand -->
                    <div class="md:col-span-2 space-y-4">
                        <div class="flex items-center gap-3">
                            <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-10 h-10 rounded-xl shadow-md object-contain" />
                            <span class="text-2xl font-black text-white tracking-wider">TEGOH</span>
                        </div>
                        <p class="text-sm text-slate-400 max-w-sm leading-relaxed">
                            Platform bimbingan belajar tatap muka SMA di rumah pertama dengan jaminan escrow 100% dan pencarian tentor berbasis zonasi GPS di Soloraya.
                        </p>
                        <p class="text-xs text-slate-500">
                            Domain resmi: <a href="https://tegoh.id" class="text-blue-400 hover:underline">tegoh.id</a>
                        </p>
                    </div>

                    <!-- Col 2: Navigasi -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Navigasi Cepat</h4>
                        <ul class="space-y-2 text-sm text-slate-400">
                            <li><a href="#search-section" class="hover:text-white transition">Cari Tentor</a></li>
                            <li><a href="#how-it-works" class="hover:text-white transition">Cara Kerja</a></li>
                            <li><a href="#keunggulan" class="hover:text-white transition">Garansi Escrow</a></li>
                            <li><Link :href="route('bank_soal.index')" class="hover:text-white transition">Bank Soal SMA</Link></li>
                        </ul>
                    </div>

                    <!-- Col 3: Legal & Dukungan -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Bantuan & Kontak</h4>
                        <ul class="space-y-2 text-sm text-slate-400">
                            <li><a href="#faq" class="hover:text-white transition">FAQ & Bantuan</a></li>
                            <li><span class="text-slate-500">Surakarta, Jawa Tengah</span></li>
                            <li><span class="text-slate-500">support@tegoh.id</span></li>
                        </ul>
                    </div>
                </div>

                <div class="pt-8 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500">
                    <p>© 2026 <strong>TEGOH</strong> (tegoh.id) — Hak Cipta Dilindungi.</p>
                    <p class="mt-2 sm:mt-0">Dibuat dengan integritas untuk kemajuan pendidikan anak bangsa.</p>
                </div>
            </div>
        </footer>
    </div>
</template>
