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
        q: searchQuery.value,
        district_id: selectedDistrictId.value || undefined,
        subject: selectedSubject.value || undefined,
    });
};
</script>

<template>
    <Head title="Beranda Murid - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8 bg-[#F8FAFC] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

                <!-- HERO SECTION: GREETING & SEARCH BAR -->
                <div class="bg-gradient-to-br from-[#355982] to-[#243e5c] rounded-2xl p-6 sm:p-8 lg:p-10 text-white shadow-sm border border-blue-900/20 relative overflow-hidden">
                    <div class="max-w-3xl relative z-10">
                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                            Halo, {{ ($page.props.auth.user.name || '').replace(/\s+siswa$/i, '') }}
                        </h1>
                        <p class="mt-2 text-sm sm:text-base text-blue-100 max-w-2xl leading-relaxed">
                            Temukan tentor terbaik dari kampus terkemuka yang siap datang ke lokasi belajarmu hari ini.
                        </p>

                        <!-- Saldo Dompet Murid & Quick Deposit Button -->
                        <div class="mt-4 p-3.5 sm:p-4 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-emerald-500/20 border border-emerald-400/40 flex items-center justify-center text-emerald-300 shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-200">Saldo Dompet Siswa</div>
                                    <div class="text-lg sm:text-xl font-extrabold text-white">
                                        Rp {{ Number($page.props.auth.user.wallet_balance || 0).toLocaleString('id-ID') }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
                                <Link
                                    :href="route('student.wallet', { topup: 1 })"
                                    class="px-3.5 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-lg shadow-xs transition flex items-center gap-1.5"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Top Up Saldo</span>
                                </Link>

                                <Link
                                    :href="route('student.wallet')"
                                    class="px-3 py-1.5 bg-white/10 hover:bg-white/20 text-blue-100 hover:text-white font-semibold text-xs rounded-lg border border-white/20 transition"
                                >
                                    Mutasi &amp; Tarik
                                </Link>
                            </div>
                        </div>

                        <!-- Zona Alamat Active Notification -->
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                            <span class="text-blue-200">Zonasi Alamat Anda:</span>
                            <span v-if="studentDistrict" class="px-2.5 py-1 rounded-md bg-emerald-500/20 text-emerald-200 font-medium border border-emerald-400/30 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ studentDistrict.city }} - {{ studentDistrict.district_name }}
                            </span>
                            <span v-else class="text-amber-200 italic">
                                Belum memilih zonasi domisili
                            </span>
                            <Link :href="route('profile.edit')" class="text-blue-200 hover:text-white underline font-medium ml-1">
                                (Ubah Alamat / Zonasi)
                            </Link>
                        </div>

                        <!-- SEARCH BOX FORM -->
                        <form @submit.prevent="executeSearch" class="mt-6 bg-white rounded-xl p-3 sm:p-4 text-slate-800 shadow-sm border border-slate-200/50 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <!-- Input Keyword -->
                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cari Kata Kunci</label>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    placeholder="Nama tentor, kampus..."
                                    class="w-full text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg p-2.5 focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                                />
                            </div>

                            <!-- Filter Lokasi Zonasi -->
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Lokasi / Zonasi</label>
                                <select
                                    v-model="selectedDistrictId"
                                    class="w-full text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg p-2.5 focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                                >
                                    <option value="">Semua Zonasi</option>
                                    <option v-for="d in districts" :key="d.id" :value="d.id">
                                        {{ d.city }} - {{ d.district_name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Filter Mata Pelajaran -->
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Mata Pelajaran</label>
                                <select
                                    v-model="selectedSubject"
                                    class="w-full text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/70 rounded-lg p-2.5 focus:bg-white focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-800 transition"
                                >
                                    <option value="">Semua Mapel</option>
                                    <option v-for="s in availableSubjects" :key="s" :value="s">
                                        {{ s }}
                                    </option>
                                </select>
                            </div>

                            <!-- Tombol Cari -->
                            <div class="sm:col-span-2 flex sm:self-end">
                                <button
                                    type="submit"
                                    class="w-full py-2.5 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm shadow-xs transition flex items-center justify-center gap-1.5 focus:outline-hidden"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <span>Cari</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- QUICK ACTIONS / SHORTCUTS -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <Link :href="route('student.search')" class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-slate-300 hover:shadow-sm transition flex items-center gap-3.5 group">
                        <div class="w-11 h-11 rounded-lg bg-blue-50 text-[#355982] flex items-center justify-center transition-transform group-hover:scale-105 shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-sm text-slate-900 group-hover:text-[#355982] transition">Cari Semua Tentor</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Filter berdasarkan zona &amp; mapel</p>
                        </div>
                    </Link>

                    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-sm text-slate-900">Sesi Bimbingan Aktif</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ upcomingBookings.length }} jadwal belajar terdaftar</p>
                        </div>
                    </div>

                    <Link :href="route('profile.edit')" class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-slate-300 hover:shadow-sm transition flex items-center gap-3.5 group">
                        <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center transition-transform group-hover:scale-105 shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-sm text-slate-900 group-hover:text-[#355982] transition">Pengaturan Zonasi</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Perbarui alamat belajar Anda</p>
                        </div>
                    </Link>
                </div>

                <!-- MAIN TWO-COLUMN CONTENT -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
                    <!-- LEFT COLUMN: UPCOMING SESSIONS & MATERIALS -->
                    <div class="lg:col-span-1 space-y-6">
                        <!-- UPCOMING SESSIONS -->
                        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-xs">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">
                                    Jadwal Sesi Mendatang
                                </h2>
                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-[#355982] border border-blue-100">
                                    {{ upcomingBookings.length }} Sesi
                                </span>
                            </div>

                            <div v-if="upcomingBookings.length === 0" class="text-center py-8 px-2">
                                <div class="w-10 h-10 mx-auto mb-2 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="text-xs text-slate-500 mb-2">Belum ada bimbingan aktif.</p>
                                <Link :href="route('student.search')" class="text-xs font-semibold text-[#355982] hover:underline">
                                    Cari tentor sekarang
                                </Link>
                            </div>

                            <div v-else class="divide-y divide-slate-100">
                                <div
                                    v-for="b in upcomingBookings"
                                    :key="b.id"
                                    class="py-3.5 first:pt-0 last:pb-0"
                                >
                                    <div class="flex items-center gap-3 mb-2.5">
                                        <UserAvatar :src="b.tutor_avatar_full_url" :name="b.tutor_name" size="md" />
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-xs font-bold text-slate-900 truncate">{{ b.tutor_name }}</h4>
                                            <p class="text-[11px] text-slate-500 font-medium">{{ b.subject_name }}</p>
                                        </div>
                                    </div>
                                    <div class="text-[11px] text-slate-600 space-y-1 mb-2.5">
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>{{ b.formatted_date || b.scheduled_date }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB</span>
                                        </div>
                                    </div>
                                    <Link
                                        :href="route('student.booking.show', b.id)"
                                        class="block w-full py-2 text-center rounded-lg bg-[#355982] text-white text-xs font-semibold hover:bg-[#264263] transition shadow-xs"
                                    >
                                        Check-in / Detail Sesi
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- BANK SOAL & MATERI BELAJAR -->
                        <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-xs">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-3.5">
                                Bank Soal &amp; Modul Belajar
                            </h2>
                            <div v-if="materials.length === 0" class="text-center py-6">
                                <p class="text-xs text-slate-500">Belum ada modul materi tersedia.</p>
                            </div>
                            <div v-else class="divide-y divide-slate-100">
                                <div
                                    v-for="mat in materials"
                                    :key="mat.id"
                                    class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3"
                                >
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs font-semibold text-slate-900 truncate">{{ mat.title }}</h4>
                                        <span class="text-[11px] text-slate-500 font-medium">{{ mat.subject_name }} &bull; {{ mat.education_level }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] border border-blue-100 text-[10px] font-semibold uppercase tracking-wider shrink-0">
                                        {{ mat.file_type }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: REKOMENDASI TENTOR SESUAI ZONASI -->
                    <div class="lg:col-span-2 space-y-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">
                                    Rekomendasi Tentor Terdekat
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Tentor terverifikasi yang menjangkau bimbingan tatap muka di wilayah Anda.
                                </p>
                            </div>
                            <Link :href="route('student.search')" class="text-xs font-semibold text-[#355982] hover:underline shrink-0">
                                Lihat Semua Tentor
                            </Link>
                        </div>

                        <div v-if="recommendedTutors.length === 0" class="bg-white rounded-xl p-8 sm:p-10 text-center border border-slate-200 shadow-xs">
                            <p class="text-sm text-slate-600">Belum ada tentor yang terdaftar di zonasi ini.</p>
                            <Link :href="route('student.search')" class="mt-2 inline-block text-xs font-semibold text-[#355982] hover:underline">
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

            </div>
        </div>
    </AuthenticatedLayout>
</template>
