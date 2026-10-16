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
        <div class="py-8 bg-[#F4F7FB] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">

                <!-- HERO SECTION: GREETING & SEARCH CARD (Figma Home Siswa Style) -->
                <div class="bg-gradient-to-br from-[#355982] to-[#243e5c] rounded-3xl p-6 sm:p-10 text-white shadow-xl shadow-blue-950/10 relative overflow-hidden">
                    <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

                    <div class="max-w-3xl relative z-10">
                        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">
                            Halo, {{ $page.props.auth.user.name }}!
                        </h1>
                        <p class="mt-2 text-sm sm:text-base text-blue-100">
                            Temukan tentor terbaik dari kampus terkemuka yang siap datang ke lokasi belajarmu hari ini.
                        </p>

                        <!-- Zona Alamat Active Notification -->
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                            <span class="text-blue-200">Zonasi Alamat Anda:</span>
                            <span v-if="studentDistrict" class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold border border-emerald-400/30 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ studentDistrict.city }} - {{ studentDistrict.district_name }}
                            </span>
                            <span v-else class="text-amber-200 italic">
                                Belum memilih zonasi domisili
                            </span>
                            <Link :href="route('profile.edit')" class="text-blue-200 underline hover:text-white font-semibold ml-1">
                                (Ubah Alamat / Zonasi)
                            </Link>
                        </div>

                        <!-- SEARCH BOX FORM -->
                        <form @submit.prevent="executeSearch" class="mt-6 bg-white rounded-2xl p-3 sm:p-4 text-slate-800 shadow-lg grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <!-- Input Keyword -->
                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Cari Kata Kunci</label>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    placeholder="Nama tentor, kampus..."
                                    class="w-full text-xs sm:text-sm font-semibold border-none bg-slate-50 rounded-xl p-2.5 focus:ring-2 focus:ring-[#355982] text-slate-800"
                                />
                            </div>

                            <!-- Filter Lokasi Zonasi -->
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Lokasi / Zonasi</label>
                                <select
                                    v-model="selectedDistrictId"
                                    class="w-full text-xs sm:text-sm font-semibold border-none bg-slate-50 rounded-xl p-2.5 focus:ring-2 focus:ring-[#355982] text-slate-800"
                                >
                                    <option value="">Semua Zonasi</option>
                                    <option v-for="d in districts" :key="d.id" :value="d.id">
                                        {{ d.city }} - {{ d.district_name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Filter Mata Pelajaran -->
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Mata Pelajaran</label>
                                <select
                                    v-model="selectedSubject"
                                    class="w-full text-xs sm:text-sm font-semibold border-none bg-slate-50 rounded-xl p-2.5 focus:ring-2 focus:ring-[#355982] text-slate-800"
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
                                    class="w-full py-3 px-4 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-1.5"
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
                    <Link :href="route('student.search')" class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#355982] flex items-center justify-center group-hover:scale-105 transition">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 group-hover:text-[#355982] transition">Cari Semua Tentor</h3>
                            <p class="text-xs text-slate-500">Filter berdasarkan zona &amp; mapel</p>
                        </div>
                    </Link>

                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900">Sesi Bimbingan Aktif</h3>
                            <p class="text-xs text-slate-500">{{ upcomingBookings.length }} jadwal belajar terdaftar</p>
                        </div>
                    </div>

                    <Link :href="route('profile.edit')" class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition flex items-center gap-4 group">
                        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-105 transition">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900 group-hover:text-[#355982] transition">Pengaturan Zonasi</h3>
                            <p class="text-xs text-slate-500">Perbarui alamat belajar Anda</p>
                        </div>
                    </Link>
                </div>

                <!-- MAIN TWO-COLUMN CONTENT -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- LEFT COLUMN: UPCOMING SESSIONS -->
                    <div class="lg:col-span-1 space-y-6">
                        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-base font-extrabold text-slate-900">
                                    Jadwal Sesi Mendatang
                                </h2>
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#355982]">
                                    {{ upcomingBookings.length }} Sesi
                                </span>
                            </div>

                            <div v-if="upcomingBookings.length === 0" class="text-center py-8">
                                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="text-xs text-slate-500 mb-3">Belum ada bimbingan aktif.</p>
                                <Link :href="route('student.search')" class="text-xs font-bold text-[#355982] hover:underline">
                                    Cari tentor sekarang
                                </Link>
                            </div>

                            <div v-else class="space-y-3">
                                <div
                                    v-for="b in upcomingBookings"
                                    :key="b.id"
                                    class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-[#355982] transition"
                                >
                                    <div class="flex items-center gap-3 mb-2">
                                        <UserAvatar :src="b.tutor_avatar_full_url" :name="b.tutor_name" size="md" />
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-xs font-bold text-slate-900 truncate">{{ b.tutor_name }}</h4>
                                            <p class="text-[11px] text-slate-500">{{ b.subject_name }}</p>
                                        </div>
                                    </div>
                                    <div class="text-[11px] text-slate-600 space-y-1 mb-3">
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            {{ b.scheduled_date }}
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            {{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB
                                        </div>
                                    </div>
                                    <Link
                                        :href="route('student.booking.show', b.id)"
                                        class="block w-full py-2 text-center rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] transition shadow-xs"
                                    >
                                        Check-in / Detail Sesi
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- BANK SOAL & MATERI SMA -->
                        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
                            <h2 class="text-base font-extrabold text-slate-900 mb-4">
                                Bank Soal &amp; Modul Belajar
                            </h2>
                            <div class="space-y-3">
                                <div
                                    v-for="mat in materials"
                                    :key="mat.id"
                                    class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center justify-between"
                                >
                                    <div class="min-w-0 pr-2">
                                        <h4 class="text-xs font-bold text-slate-900 truncate">{{ mat.title }}</h4>
                                        <span class="text-[10px] text-slate-500 font-semibold uppercase">{{ mat.subject_name }} • {{ mat.education_level }}</span>
                                    </div>
                                    <span class="px-2 py-1 rounded-lg bg-blue-100 text-[#355982] text-[10px] font-bold uppercase whitespace-nowrap">
                                        {{ mat.file_type }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: REKOMENDASI TENTOR SESUAI ZONASI -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-extrabold text-slate-900">
                                    Rekomendasi Tentor Terdekat
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Tentor terverifikasi yang menjangkau bimbingan tatap muka di wilayah Anda.
                                </p>
                            </div>
                            <Link :href="route('student.search')" class="text-xs font-bold text-[#355982] hover:underline">
                                Lihat Semua Tentor
                            </Link>
                        </div>

                        <div v-if="recommendedTutors.length === 0" class="bg-white rounded-3xl p-10 text-center border border-slate-200/80 shadow-xs">
                            <p class="text-sm text-slate-500">Belum ada tentor yang terdaftar di zonasi ini.</p>
                            <Link :href="route('student.search')" class="mt-2 inline-block text-xs font-bold text-[#355982] hover:underline">
                                Buka katalog semua tentor
                            </Link>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div
                                v-for="tutor in recommendedTutors"
                                :key="tutor.id"
                                class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition flex flex-col justify-between"
                            >
                                <div>
                                    <!-- Header: Avatar, Name, Rating -->
                                    <div class="flex items-start justify-between gap-3 mb-3">
                                        <div class="flex items-center gap-3">
                                            <UserAvatar :src="tutor.avatar_full_url" :name="tutor.name" size="lg" />
                                            <div>
                                                <h3 class="font-extrabold text-sm text-slate-900 leading-tight">
                                                    {{ tutor.name }}
                                                </h3>
                                                <p class="text-[11px] text-slate-500 font-medium">
                                                    {{ tutor.university }}
                                                </p>
                                                <p class="text-[11px] text-slate-400">
                                                    {{ tutor.major }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1 bg-amber-50 px-2 py-1 rounded-lg border border-amber-200/60">
                                            <svg class="w-3.5 h-3.5 text-amber-500 fill-amber-500" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            <span class="text-xs font-bold text-amber-800">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                        </div>
                                    </div>

                                    <!-- Subjects Taught Badges -->
                                    <div class="mb-3">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Mapel:</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="subj in (tutor.subjects_list || []).slice(0, 3)"
                                                :key="subj"
                                                class="px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] text-[10px] font-bold"
                                            >
                                                {{ subj }}
                                            </span>
                                            <span
                                                v-if="tutor.subjects_list && tutor.subjects_list.length > 3"
                                                class="text-[10px] text-slate-400 font-bold self-center"
                                            >
                                                +{{ tutor.subjects_list.length - 3 }} lainnya
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Coverage Zones Badges -->
                                    <div class="mb-4">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Zonasi Ajar:</span>
                                        <div class="flex flex-wrap gap-1">
                                            <span
                                                v-for="cName in (tutor.coverage_names || []).slice(0, 3)"
                                                :key="cName"
                                                class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 text-[10px] font-medium border border-emerald-200/60 flex items-center gap-1"
                                            >
                                                <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                </svg>
                                                {{ cName }}
                                            </span>
                                            <span
                                                v-if="tutor.coverage_names && tutor.coverage_names.length > 3"
                                                class="text-[10px] text-slate-400 self-center"
                                            >
                                                +{{ tutor.coverage_names.length - 3 }} zona
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer: Rate & Action Button -->
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                    <div>
                                        <span class="text-[10px] text-slate-400 block">Tarif Bimbingan</span>
                                        <span class="text-xs font-black text-[#355982]">
                                            Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }} <span class="text-[10px] font-normal text-slate-500">/ jam</span>
                                        </span>
                                    </div>

                                    <Link
                                        :href="route('student.tutor_profile', tutor.id)"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs"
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
