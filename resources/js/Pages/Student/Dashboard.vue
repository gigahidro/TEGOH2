<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    upcomingBookings: {
        type: Array,
        default: () => [],
    },
    recommendedTutors: {
        type: Array,
        default: () => [],
    },
    materials: {
        type: Array,
        default: () => [],
    },
    studentDistrict: {
        type: Object,
        default: null,
    },
    districts: {
        type: Array,
        default: () => [],
    },
    availableSubjects: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref('');
const selectedDistrictId = ref(props.studentDistrict ? props.studentDistrict.id : '');
const selectedSubject = ref('');

const executeSearch = () => {
    router.get(route('student.search'), {
        q: searchQuery.value || undefined,
        district_id: selectedDistrictId.value || undefined,
        subject: selectedSubject.value || undefined,
    });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'CHECKED_IN':
        case 'IN_PROGRESS':
            return { label: 'Sedang Berlangsung', class: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
        case 'CONFIRMED':
        case 'CONFIRMED_BY_TUTOR':
            return { label: 'Terkonfirmasi', class: 'bg-blue-50 text-[#355982] border-blue-200' };
        case 'PAID':
            return { label: 'Menunggu Konfirmasi', class: 'bg-amber-50 text-amber-700 border-amber-200' };
        default:
            return { label: status, class: 'bg-slate-100 text-slate-700 border-slate-200' };
    }
};
</script>

<template>
    <Head title="Beranda Murid - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8 bg-[#F8FAFC] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

                <!-- 1. HERO SECTION: GREETING & INTEGRATED WALLET WIDGET -->
                <div class="bg-gradient-to-r from-[#355982] via-[#2d4d71] to-[#203a56] rounded-2xl p-6 sm:p-8 text-white relative shadow-xs overflow-hidden">
                    <!-- Subtle ambient lighting -->
                    <div class="absolute -right-16 -top-16 w-80 h-80 bg-white/5 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                        <!-- Left: Greeting & Domicile Context -->
                        <div class="max-w-2xl space-y-3">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-xs text-blue-100 text-xs font-medium border border-white/15">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span>Portal Belajar Siswa</span>
                                <span class="text-white/40">•</span>
                                <span v-if="studentDistrict">{{ studentDistrict.city }} - {{ studentDistrict.district_name }}</span>
                                <span v-else class="text-amber-300">Zonasi Belum Diatur</span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight text-white leading-tight">
                                Halo, {{ ($page.props.auth.user.name || '').replace(/\s+siswa$/i, '') }}
                            </h1>
                            <p class="text-sm sm:text-base text-blue-100 leading-relaxed max-w-xl">
                                Temukan tentor terbaik dari kampus terkemuka yang siap hadir ke lokasi belajarmu, atau pantau status sesi bimbingan aktifmu.
                            </p>
                        </div>

                        <!-- Right: Dedicated Saldo Dompet Widget -->
                        <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-xl p-4 sm:p-5 w-full lg:w-80 shrink-0 text-white shadow-xs">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-200">Saldo Dompet Siswa</span>
                                <Link :href="route('student.wallet')" class="text-xs text-blue-200 hover:text-white underline font-medium transition">
                                    Detail
                                </Link>
                            </div>

                            <div class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-4">
                                Rp {{ Number($page.props.auth.user.wallet_balance || 0).toLocaleString('id-ID') }}
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <Link
                                    :href="route('student.wallet', { topup: 1 })"
                                    class="py-2 px-3 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-xs transition flex items-center justify-center gap-1.5 shadow-xs"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Top Up Saldo</span>
                                </Link>

                                <Link
                                    :href="route('student.wallet')"
                                    class="py-2 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/20 transition flex items-center justify-center text-center"
                                >
                                    Mutasi &amp; Tarik
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. SEARCH & FILTER BAR (Clean, Standalone White Surface) -->
                <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-4 sm:p-5">
                    <div class="mb-3.5">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">
                            Cari &amp; Pesan Tentor Belajar
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Saring tentor sesuai kata kunci nama atau kampus, lokasi zonasi terdekat, serta mata pelajaran yang diinginkan.
                        </p>
                    </div>

                    <form @submit.prevent="executeSearch" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        <!-- Input Kata Kunci -->
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                                Kata Kunci
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3 text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    placeholder="Nama tentor, kampus, keahlian..."
                                    class="w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                                />
                            </div>
                        </div>

                        <!-- Filter Zonasi -->
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                                Zonasi Wilayah
                            </label>
                            <select
                                v-model="selectedDistrictId"
                                class="w-full py-2.5 px-3 text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                            >
                                <option value="">Semua Zonasi</option>
                                <option v-for="d in districts" :key="d.id" :value="d.id">
                                    {{ d.city }} - {{ d.district_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Filter Mata Pelajaran -->
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                                Mata Pelajaran
                            </label>
                            <select
                                v-model="selectedSubject"
                                class="w-full py-2.5 px-3 text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                            >
                                <option value="">Semua Mapel</option>
                                <option v-for="s in availableSubjects" :key="s" :value="s">
                                    {{ s }}
                                </option>
                            </select>
                        </div>

                        <!-- Tombol Cari -->
                        <div class="sm:col-span-2">
                            <button
                                type="submit"
                                class="w-full h-[42px] px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm shadow-xs transition flex items-center justify-center gap-1.5 focus:outline-hidden"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <span>Cari Tentor</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. MAIN DASHBOARD CONTENT (Two-Column Editorial Grid: 8 cols vs 4 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
                    
                    <!-- LEFT COLUMN (8 cols): UPCOMING SESSIONS & RECOMMENDED TUTORS -->
                    <div class="lg:col-span-8 space-y-6 sm:space-y-8">
                        
                        <!-- SECTION A: JADWAL SESI MENDATANG -->
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">
                                        Jadwal Sesi Mendatang
                                    </h2>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Sesi bimbingan belajar tatap muka yang telah dijadwalkan bersama tentor.
                                    </p>
                                </div>
                                <Link
                                    :href="route('student.schedule')"
                                    class="text-xs font-semibold text-[#355982] hover:underline shrink-0"
                                >
                                    Lihat Semua Jadwal
                                </Link>
                            </div>

                            <!-- Empty State -->
                            <div
                                v-if="upcomingBookings.length === 0"
                                class="bg-white rounded-xl p-8 sm:p-10 text-center border border-slate-200 shadow-xs"
                            >
                                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-blue-50 text-[#355982] flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <h3 class="text-sm font-bold text-slate-800">Belum Ada Sesi Bimbingan Mendatang</h3>
                                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                    Pilih tentor terbaik sesuai mata pelajaran dan tentukan jadwal belajar tatap muka sesuai kenyamananmu.
                                </p>
                                <Link
                                    :href="route('student.search')"
                                    class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition shadow-xs"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <span>Pesan Sesi Bimbingan Sekarang</span>
                                </Link>
                            </div>

                            <!-- Active Upcoming Bookings Cards -->
                            <div v-else class="space-y-3">
                                <div
                                    v-for="b in upcomingBookings"
                                    :key="b.id"
                                    class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-slate-300 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                >
                                    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                                        <UserAvatar :src="b.tutor_avatar_full_url" :name="b.tutor_name" size="lg" />
                                        
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                                <h3 class="text-sm font-bold text-slate-900 truncate">
                                                    {{ b.tutor_name }}
                                                </h3>
                                                <span
                                                    :class="[
                                                        'px-2 py-0.5 rounded-md text-[11px] font-semibold border',
                                                        getStatusBadge(b.status).class
                                                    ]"
                                                >
                                                    {{ getStatusBadge(b.status).label }}
                                                </span>
                                            </div>

                                            <p class="text-xs text-slate-600 font-medium truncate">
                                                {{ b.subject_name }} &bull; {{ b.university || 'Tentor TEGOH' }}
                                            </p>

                                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-slate-500 font-medium">
                                                <div class="flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    <span>{{ b.formatted_date || b.scheduled_date }}</span>
                                                </div>

                                                <div class="flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span>{{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 shrink-0">
                                        <Link
                                            :href="route('student.booking.show', b.id)"
                                            class="w-full sm:w-auto px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition text-center shadow-xs"
                                        >
                                            Check-in / Detail Sesi
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION B: REKOMENDASI TENTOR TERDEKAT -->
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">
                                        Rekomendasi Tentor Terdekat
                                    </h2>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Tentor terverifikasi yang menjangkau bimbingan tatap muka di wilayah Anda.
                                    </p>
                                </div>
                                <Link
                                    :href="route('student.search')"
                                    class="text-xs font-semibold text-[#355982] hover:underline shrink-0"
                                >
                                    Lihat Semua Tentor
                                </Link>
                            </div>

                            <div
                                v-if="recommendedTutors.length === 0"
                                class="bg-white rounded-xl p-8 sm:p-10 text-center border border-slate-200 shadow-xs"
                            >
                                <p class="text-sm text-slate-600">Belum ada tentor yang terdaftar di zonasi ini.</p>
                                <Link
                                    :href="route('student.search')"
                                    class="mt-2 inline-block text-xs font-semibold text-[#355982] hover:underline"
                                >
                                    Buka katalog semua tentor
                                </Link>
                            </div>

                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div
                                    v-for="tutor in recommendedTutors"
                                    :key="tutor.id"
                                    class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-slate-300 hover:shadow-sm transition flex flex-col justify-between"
                                >
                                    <div>
                                        <!-- Header: Avatar, Name, Rating -->
                                        <div class="flex items-start justify-between gap-3 mb-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <UserAvatar :src="tutor.avatar_full_url" :name="tutor.name" size="lg" />
                                                <div class="min-w-0">
                                                    <h3 class="font-bold text-sm text-slate-900 leading-tight truncate">
                                                        {{ tutor.name }}
                                                    </h3>
                                                    <p class="text-xs text-slate-600 font-medium truncate mt-0.5">
                                                        {{ tutor.university }}
                                                    </p>
                                                    <p class="text-[11px] text-slate-500 truncate">
                                                        {{ tutor.major }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1 bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-200/60 shrink-0">
                                                <svg class="w-3.5 h-3.5 text-amber-500 fill-amber-500" viewBox="0 0 20 20">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                                <span class="text-xs font-semibold text-amber-800">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                            </div>
                                        </div>

                                        <!-- Subjects Taught Badges -->
                                        <div class="mb-3">
                                            <span class="text-[11px] font-semibold text-slate-500 block mb-1">Mata Pelajaran:</span>
                                            <div class="flex flex-wrap gap-1.5">
                                                <span
                                                    v-for="subj in (tutor.subjects_list || []).slice(0, 3)"
                                                    :key="subj"
                                                    class="px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] border border-blue-100 text-xs font-medium"
                                                >
                                                    {{ subj }}
                                                </span>
                                                <span
                                                    v-if="tutor.subjects_list && tutor.subjects_list.length > 3"
                                                    class="text-xs text-slate-400 font-medium self-center"
                                                >
                                                    +{{ tutor.subjects_list.length - 3 }} lainnya
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Coverage Zones Badges -->
                                        <div class="mb-4">
                                            <span class="text-[11px] font-semibold text-slate-500 block mb-1">Zonasi Bimbingan:</span>
                                            <div class="flex flex-wrap gap-1">
                                                <span
                                                    v-for="cName in (tutor.coverage_names || []).slice(0, 3)"
                                                    :key="cName"
                                                    class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium border border-emerald-200 flex items-center gap-1"
                                                >
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    </svg>
                                                    {{ cName }}
                                                </span>
                                                <span
                                                    v-if="tutor.coverage_names && tutor.coverage_names.length > 3"
                                                    class="text-xs text-slate-400 font-medium self-center"
                                                >
                                                    +{{ tutor.coverage_names.length - 3 }} zona
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Footer: Rate & Action Button -->
                                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                        <div>
                                            <span class="text-[11px] text-slate-500 block">Tarif Bimbingan</span>
                                            <span class="text-xs font-bold text-[#355982]">
                                                Rp 60.000 <span class="text-[11px] font-normal text-slate-400">/ jam</span>
                                            </span>
                                        </div>

                                        <Link
                                            :href="route('student.tutor_profile', tutor.id)"
                                            class="px-3.5 py-1.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition shadow-xs"
                                        >
                                            Lihat Profil
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN (4 cols): SIDEBAR COMPANION (Zonasi, Bank Soal, Garansi Belajar) -->
                    <div class="lg:col-span-4 space-y-6">
                        
                        <!-- WIDGET 1: STATUS ZONASI & LOKASI BELAJAR -->
                        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-xs">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900">Zonasi Belajar Anda</h3>
                                </div>
                                <Link
                                    :href="route('profile.edit')"
                                    class="text-xs font-semibold text-[#355982] hover:underline"
                                >
                                    Ubah
                                </Link>
                            </div>

                            <div v-if="studentDistrict" class="space-y-2">
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                                    <div class="text-xs font-bold text-slate-800">
                                        {{ studentDistrict.city }}
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        Kecamatan {{ studentDistrict.district_name }}
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Pencarian dan rekomendasi tentor diselaraskan dengan jangkauan tatap muka di area domisili ini.
                                </p>
                            </div>

                            <div v-else class="text-center py-4">
                                <p class="text-xs text-amber-700 font-medium mb-2">
                                    Anda belum mengatur zonasi domisili belajar.
                                </p>
                                <Link
                                    :href="route('profile.edit')"
                                    class="inline-block px-3 py-1.5 rounded-lg bg-[#355982] text-white text-xs font-semibold hover:bg-[#264263] transition"
                                >
                                    Atur Zonasi Sekarang
                                </Link>
                            </div>
                        </div>

                        <!-- WIDGET 2: BANK SOAL & MODUL BELAJAR -->
                        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-xs">
                            <div class="flex items-center justify-between mb-3.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#355982] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900">Modul &amp; Bank Soal</h3>
                                </div>
                                <Link
                                    :href="route('bank_soal.index')"
                                    class="text-xs font-semibold text-[#355982] hover:underline"
                                >
                                    Lihat Semua
                                </Link>
                            </div>

                            <div v-if="materials.length === 0" class="text-center py-6 text-xs text-slate-500">
                                Belum ada modul materi tersedia.
                            </div>

                            <div v-else class="divide-y divide-slate-100">
                                <div
                                    v-for="mat in materials"
                                    :key="mat.id"
                                    class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3 group"
                                >
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs font-semibold text-slate-900 truncate group-hover:text-[#355982] transition">
                                            {{ mat.title }}
                                        </h4>
                                        <span class="text-[11px] text-slate-500 font-medium">
                                            {{ mat.subject_name }} &bull; {{ mat.education_level }}
                                        </span>
                                    </div>

                                    <Link
                                        :href="route('bank_soal.download', mat.id)"
                                        class="px-2 py-1 rounded-md bg-blue-50 hover:bg-blue-100 text-[#355982] border border-blue-100 text-[10px] font-semibold uppercase tracking-wider shrink-0 transition"
                                        title="Unduh Modul"
                                    >
                                        {{ mat.file_type || 'PDF' }}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- WIDGET 3: STANDAR KEAMANAN & JAMINAN TEGOH -->
                        <div class="bg-gradient-to-br from-slate-50 to-blue-50/50 rounded-xl p-5 border border-slate-200/80">
                            <div class="flex items-center gap-2 mb-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 border border-emerald-200/60">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <h3 class="text-xs font-bold text-slate-900">Bimbingan Aman &amp; Terverifikasi</h3>
                            </div>

                            <ul class="text-[11px] text-slate-600 space-y-2 leading-relaxed">
                                <li class="flex items-start gap-2">
                                    <span class="text-emerald-600 font-bold mt-0.5">•</span>
                                    <span><strong>Sistem PIN Check-in:</strong> Sesi hanya dianggap sah setelah Anda memberikan PIN kehadiran pada tentor.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="text-emerald-600 font-bold mt-0.5">•</span>
                                    <span><strong>Escrow Saldo Dompet:</strong> Dana bimbingan baru dicairkan ke tentor setelah sesi tatap muka selesai.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="text-emerald-600 font-bold mt-0.5">•</span>
                                    <span><strong>Garansi Refund:</strong> Pengembalian saldo 100% jika tentor berhalangan hadir.</span>
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
