<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    tutors: {
        type: Array,
        default: () => [],
    },
    query: {
        type: String,
        default: '',
    },
    selectedSubject: {
        type: String,
        default: '',
    },
    selectedDistrictId: {
        type: [Number, String],
        default: null,
    },
    selectedDistrict: {
        type: Object,
        default: null,
    },
    isDefaultDistrict: {
        type: Boolean,
        default: false,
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

const searchQuery = ref(props.query || '');
const districtFilter = ref(props.selectedDistrictId || '');
const subjectFilter = ref(props.selectedSubject || '');

const applyFilters = () => {
    router.get(route('student.search'), {
        q: searchQuery.value || undefined,
        district_id: districtFilter.value || undefined,
        subject: subjectFilter.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearDistrict = () => {
    districtFilter.value = '';
    applyFilters();
};

const clearSubject = () => {
    subjectFilter.value = '';
    applyFilters();
};

const clearQuery = () => {
    searchQuery.value = '';
    applyFilters();
};

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(route('dashboard'));
    }
};
</script>

<template>
    <Head title="Cari Tentor Bimbingan - TEGOH" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    @click="goBack"
                    class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0 inline-flex items-center justify-center cursor-pointer focus:outline-hidden"
                    title="Kembali"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                </button>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                        Pencarian Tentor Tatap Muka
                    </h1>
                </div>
            </div>
        </template>

        <div class="py-8 bg-slate-50 min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- HEADER & FILTER PANEL -->
                <div class="bg-white rounded-xl p-5 sm:p-6 border border-slate-200 shadow-xs space-y-5">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="goBack"
                            class="sm:hidden p-2 -ml-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 transition shrink-0 inline-flex items-center justify-center cursor-pointer"
                            title="Kembali ke Dashboard"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                            </svg>
                        </button>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                                Pencarian Tentor Tatap Muka
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Temukan pengajar mahasiswa berprestasi berdasarkan zonasi tempat tinggal dan mata pelajaran SMA yang Anda butuhkan.
                            </p>
                        </div>
                    </div>

                    <!-- Filter Bar Inputs -->
                    <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <!-- Input Search Keyword -->
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Cari Tentor</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    placeholder="Nama tentor, kampus, keahlian..."
                                    class="w-full pl-9 pr-3 text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/50 rounded-lg py-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-900 placeholder:text-slate-400"
                                />
                            </div>
                        </div>

                        <!-- Dropdown Zonasi -->
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Wilayah Zonasi</label>
                            <select
                                v-model="districtFilter"
                                class="w-full text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/50 rounded-lg py-2.5 px-3 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-900"
                            >
                                <option value="">Semua Wilayah</option>
                                <option v-for="d in districts" :key="d.id" :value="d.id">
                                    {{ d.city }} - {{ d.district_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Dropdown Mapel -->
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mata Pelajaran</label>
                            <select
                                v-model="subjectFilter"
                                class="w-full text-xs sm:text-sm font-medium border border-slate-200 bg-slate-50/50 rounded-lg py-2.5 px-3 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-slate-900"
                            >
                                <option value="">Semua Mapel</option>
                                <option v-for="s in availableSubjects" :key="s" :value="s">
                                    {{ s }}
                                </option>
                            </select>
                        </div>

                        <!-- Apply Button -->
                        <div class="sm:col-span-1 flex sm:self-end">
                            <button
                                type="submit"
                                class="w-full py-2.5 px-3 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm shadow-xs transition-colors flex items-center justify-center"
                            >
                                Terapkan
                            </button>
                        </div>
                    </form>

                    <!-- Active Filter Badges -->
                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100 text-xs">
                        <span class="text-slate-400 font-medium">Filter Aktif:</span>

                        <span v-if="selectedDistrict" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">
                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                            </svg>
                            <span>Zonasi: {{ selectedDistrict.city }} - {{ selectedDistrict.district_name }}</span>
                            <span v-if="isDefaultDistrict" class="text-[10px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-semibold">Domisili Anda</span>
                            <button
                                type="button"
                                @click="clearDistrict"
                                class="text-emerald-700 hover:text-emerald-900 transition-colors p-0.5 rounded focus:outline-none"
                                aria-label="Hapus filter zonasi"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>

                        <span v-if="selectedSubject" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200 font-medium">
                            <svg class="w-3.5 h-3.5 text-[#355982] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                            </svg>
                            <span>Mapel: {{ selectedSubject }}</span>
                            <button
                                type="button"
                                @click="clearSubject"
                                class="text-slate-500 hover:text-slate-800 transition-colors p-0.5 rounded focus:outline-none"
                                aria-label="Hapus filter mapel"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>

                        <span v-if="query" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-200 font-medium">
                            <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                            <span>"{{ query }}"</span>
                            <button
                                type="button"
                                @click="clearQuery"
                                class="text-slate-500 hover:text-slate-800 transition-colors p-0.5 rounded focus:outline-none"
                                aria-label="Hapus filter pencarian kata"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>

                        <span v-if="!selectedDistrict && !selectedSubject && !query" class="text-slate-400">
                            Semua tentor aktif ditampilkan
                        </span>
                    </div>
                </div>

                <!-- SEARCH RESULTS COUNT & GRID -->
                <div>
                    <div class="flex items-center justify-between mb-4 px-0.5">
                        <h2 class="text-sm font-bold text-slate-900 tracking-tight">
                            Daftar Tentor Tersedia <span class="text-slate-400 font-normal">({{ tutors.length }})</span>
                        </h2>
                        <span class="text-xs text-slate-500 font-medium">Urutan: Rating Tertinggi</span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="tutors.length === 0" class="bg-white rounded-xl p-12 text-center border border-slate-200 shadow-xs space-y-3">
                        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">Tidak ada tentor yang cocok</h3>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto leading-relaxed">
                            Coba sesuaikan pilihan wilayah zonasi atau mata pelajaran untuk menemukan opsi tentor lain di sekitar Anda.
                        </p>
                    </div>

                    <!-- TUTORS GRID -->
                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="tutor in tutors"
                            :key="tutor.id"
                            class="bg-white rounded-xl p-5 sm:p-6 border border-slate-200 shadow-xs hover:border-slate-300 hover:shadow-sm transition-all flex flex-col justify-between"
                        >
                            <div>
                                <!-- Top: Avatar, Name, Rating -->
                                <div class="flex items-start justify-between gap-4 mb-4">
                                    <div class="flex items-center gap-3">
                                        <UserAvatar :src="tutor.avatar_full_url" :name="tutor.name" size="lg" class="rounded-lg" />
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-tight">
                                                    {{ tutor.name }}
                                                </h3>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px] font-medium">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
                                                    </svg>
                                                    Terverifikasi
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-600 font-medium mt-0.5">
                                                {{ tutor.university }}
                                            </p>
                                            <p class="text-xs text-slate-400">
                                                {{ tutor.major }} • Semester {{ tutor.semester }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <div class="inline-flex items-center gap-1 bg-amber-50/80 px-2.5 py-1 rounded-md border border-amber-200/70">
                                            <svg class="w-3.5 h-3.5 fill-amber-400 text-amber-500" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                            </svg>
                                            <span class="text-xs font-bold text-amber-900">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                        </div>
                                        <span class="text-[11px] text-slate-400 block mt-0.5">({{ tutor.total_reviews }} ulasan)</span>
                                    </div>
                                </div>

                                <!-- Bio Snippet -->
                                <p v-if="tutor.bio" class="text-xs text-slate-600 line-clamp-2 mb-4 leading-relaxed">
                                    {{ tutor.bio }}
                                </p>

                                <!-- Subjects Taught -->
                                <div class="mb-3">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block mb-1.5">Mata Pelajaran:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="subj in (tutor.subjects_list || [])"
                                            :key="subj"
                                            class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-medium"
                                        >
                                            {{ subj }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Coverage Districts -->
                                <div class="mb-5">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block mb-1.5">Zonasi Jangkauan Ajar:</span>
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="cName in (tutor.coverage_names || [])"
                                            :key="cName"
                                            :class="[
                                                'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] border',
                                                selectedDistrict && cName === selectedDistrict.district_name
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200 font-semibold'
                                                    : 'bg-slate-50 text-slate-600 border-slate-200 font-normal'
                                            ]"
                                        >
                                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                                            </svg>
                                            <span>{{ cName }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer: Hourly Rate & Action Buttons -->
                            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-[11px] text-slate-400 block">Tarif Bimbingan</span>
                                    <span class="text-sm font-bold text-slate-900">
                                        Rp 60.000 <span class="text-xs font-normal text-slate-500">/ jam</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="route('student.tutor_profile', tutor.id)"
                                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 hover:border-slate-300 transition-colors"
                                    >
                                        Profil &amp; Jadwal
                                    </Link>
                                    <Link
                                        :href="route('student.booking.create', tutor.id)"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition-colors shadow-xs"
                                    >
                                        <span>Pesan Sesi</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                                        </svg>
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
