<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    materials: {
        type: Array,
        default: () => [],
    },
    subjectStats: {
        type: Object,
        default: () => ({}),
    },
    availableSubjects: {
        type: Array,
        default: () => [],
    },
    categoryCounts: {
        type: Object,
        default: () => ({ ALL: 0, MATERI: 0, BANK_SOAL: 0 }),
    },
    selectedSubject: {
        type: String,
        default: '',
    },
    searchQuery: {
        type: String,
        default: '',
    },
    selectedCategory: {
        type: String,
        default: '',
    },
});

const searchInput = ref(props.searchQuery || '');
const activeSubject = ref(props.selectedSubject || '');
const activeCategory = ref(props.selectedCategory || '');
const previewMaterial = ref(null);

const applyFilters = () => {
    router.get(route('bank_soal.index'), {
        q: searchInput.value || undefined,
        subject: activeSubject.value || undefined,
        category: activeCategory.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const handleSearch = () => {
    applyFilters();
};

const filterBySubject = (subj) => {
    if (activeSubject.value === subj) {
        activeSubject.value = '';
    } else {
        activeSubject.value = subj;
    }
    applyFilters();
};

const filterByCategory = (cat) => {
    if (activeCategory.value === cat) {
        activeCategory.value = '';
    } else {
        activeCategory.value = cat;
    }
    applyFilters();
};

const resetFilters = () => {
    searchInput.value = '';
    activeSubject.value = '';
    activeCategory.value = '';
    applyFilters();
};

const openPreview = (item) => {
    previewMaterial.value = item;
};

const closePreview = () => {
    previewMaterial.value = null;
};
</script>

<template>
    <Head title="Bank Soal & Modul Belajar - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-5 sm:py-8 bg-[#F4F7FB] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

                <!-- MOTIVATIONAL HEADLINE & SEARCH -->
                <div class="space-y-4">
                    <div class="text-center py-2 sm:py-4">
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Terus Belajar, Raih Prestasimu
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 mt-2 max-w-xl mx-auto">
                            Akses modul rangkuman teori dan kumpulan latihan soal terkurasi untuk persiapan belajar dan ujian.
                        </p>
                    </div>

                    <!-- SEARCH BAR -->
                    <form @submit.prevent="handleSearch" class="relative max-w-xl mx-auto">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            v-model="searchInput"
                            placeholder="Cari judul modul, rumus, atau latihan soal..."
                            class="w-full pl-11 pr-24 py-3 rounded-xl border-slate-200 bg-white focus:border-[#355982] focus:ring-[#355982] text-xs sm:text-sm font-medium shadow-xs text-slate-800 placeholder-slate-400"
                        />
                        <button
                            type="submit"
                            class="absolute inset-y-1.5 right-1.5 px-4 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs flex items-center gap-1"
                        >
                            Cari
                        </button>
                    </form>

                    <!-- CATEGORY TABS: SEMUA, MODUL BELAJAR, BANK SOAL -->
                    <div class="flex items-center justify-center pt-2">
                        <div class="inline-flex p-1 rounded-xl bg-slate-200/80 border border-slate-200 text-xs font-bold text-slate-600 gap-1">
                            <button
                                type="button"
                                @click="filterByCategory('')"
                                :class="[
                                    'px-3.5 py-1.5 rounded-lg transition',
                                    activeCategory === ''
                                        ? 'bg-white text-slate-900 shadow-xs'
                                        : 'hover:text-slate-900'
                                ]"
                            >
                                Semua ({{ categoryCounts.ALL ?? materials.length }})
                            </button>
                            <button
                                type="button"
                                @click="filterByCategory('MATERI')"
                                :class="[
                                    'px-3.5 py-1.5 rounded-lg transition flex items-center gap-1.5',
                                    activeCategory === 'MATERI'
                                        ? 'bg-white text-emerald-700 shadow-xs'
                                        : 'hover:text-slate-900'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Modul Belajar ({{ categoryCounts.MATERI ?? 0 }})
                            </button>
                            <button
                                type="button"
                                @click="filterByCategory('BANK_SOAL')"
                                :class="[
                                    'px-3.5 py-1.5 rounded-lg transition flex items-center gap-1.5',
                                    activeCategory === 'BANK_SOAL'
                                        ? 'bg-white text-[#355982] shadow-xs'
                                        : 'hover:text-slate-900'
                                ]"
                            >
                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                Bank Soal ({{ categoryCounts.BANK_SOAL ?? 0 }})
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SECTION 1: KATEGORI MATA PELAJARAN UTAMA -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">
                                Kategori Mata Pelajaran
                            </h2>
                            <p class="text-xs text-slate-500">
                                Pilih kategori untuk menyaring materi pembelajaran
                            </p>
                        </div>
                        <button
                            v-if="activeSubject"
                            type="button"
                            @click="filterBySubject('')"
                            class="text-xs font-bold text-[#355982] hover:underline"
                        >
                            Tampilkan Semua Mapel
                        </button>
                    </div>

                    <!-- 2x2 Grid Categories -->
                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <!-- 1. Matematika -->
                        <div
                            @click="filterBySubject('Matematika')"
                            :class="[
                                'p-3.5 sm:p-4 rounded-xl border transition cursor-pointer flex items-center gap-3 group select-none',
                                activeSubject === 'Matematika'
                                    ? 'bg-blue-50 border-[#355982] shadow-xs ring-2 ring-[#355982]/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-lg bg-blue-100 text-[#355982] flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    Matematika
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ subjectStats['Matematika']?.question_label || '0 Berkas' }}
                                </p>
                            </div>
                        </div>

                        <!-- 2. IPA / Sains -->
                        <div
                            @click="filterBySubject('IPA')"
                            :class="[
                                'p-3.5 sm:p-4 rounded-xl border transition cursor-pointer flex items-center gap-3 group select-none',
                                activeSubject === 'IPA'
                                    ? 'bg-emerald-50 border-emerald-600 shadow-xs ring-2 ring-emerald-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    IPA (Sains)
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ subjectStats['IPA']?.question_label || '0 Berkas' }}
                                </p>
                            </div>
                        </div>

                        <!-- 3. Bahasa -->
                        <div
                            @click="filterBySubject('Bahasa')"
                            :class="[
                                'p-3.5 sm:p-4 rounded-xl border transition cursor-pointer flex items-center gap-3 group select-none',
                                activeSubject === 'Bahasa'
                                    ? 'bg-amber-50 border-amber-600 shadow-xs ring-2 ring-amber-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    Bahasa
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ subjectStats['Bahasa']?.question_label || '0 Berkas' }}
                                </p>
                            </div>
                        </div>

                        <!-- 4. IPS -->
                        <div
                            @click="filterBySubject('IPS')"
                            :class="[
                                'p-3.5 sm:p-4 rounded-xl border transition cursor-pointer flex items-center gap-3 group select-none',
                                activeSubject === 'IPS'
                                    ? 'bg-indigo-50 border-indigo-600 shadow-xs ring-2 ring-indigo-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    IPS (Sosial)
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ subjectStats['IPS']?.question_label || '0 Berkas' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- CHIPS MAPEL SPESIFIK -->
                    <div v-if="availableSubjects.length > 0" class="flex items-center gap-2 overflow-x-auto pb-1 pt-1 no-scrollbar">
                        <span class="text-[11px] font-bold text-slate-400 shrink-0">Mapel:</span>
                        <button
                            type="button"
                            @click="filterBySubject('')"
                            :class="[
                                'px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap transition border',
                                !activeSubject
                                    ? 'bg-[#355982] text-white border-[#355982]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'
                            ]"
                        >
                            Semua
                        </button>
                        <button
                            v-for="subj in availableSubjects"
                            :key="subj.subject_name"
                            type="button"
                            @click="filterBySubject(subj.subject_name)"
                            :class="[
                                'px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap transition border',
                                activeSubject === subj.subject_name
                                    ? 'bg-[#355982] text-white border-[#355982]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'
                            ]"
                        >
                            {{ subj.subject_name }} ({{ subj.count }})
                        </button>
                    </div>
                </div>

                <!-- SECTION 2: DAFTAR BERKAS / MATERI -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                                {{ activeCategory === 'MATERI' ? 'Daftar Modul Belajar' : (activeCategory === 'BANK_SOAL' ? 'Daftar Bank Soal' : 'Daftar Modul & Bank Soal') }}
                            </h2>
                            <p v-if="activeSubject || activeCategory || searchQuery" class="text-xs text-slate-500 flex items-center gap-1.5 mt-0.5">
                                <span>Filter aktif:</span>
                                <span v-if="activeCategory" class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 font-bold">
                                    {{ activeCategory === 'MATERI' ? 'Modul Belajar' : 'Bank Soal' }}
                                </span>
                                <span v-if="activeSubject" class="px-1.5 py-0.5 rounded bg-blue-100 text-[#355982] font-bold">
                                    {{ activeSubject }}
                                </span>
                                <button
                                    type="button"
                                    @click="resetFilters"
                                    class="text-xs text-red-600 hover:underline font-semibold ml-1"
                                >
                                    Reset
                                </button>
                            </p>
                        </div>
                        <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                            {{ materials.length }} Berkas Tersedia
                        </span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="materials.length === 0" class="bg-white rounded-2xl p-8 sm:p-10 text-center border border-slate-200/80 shadow-xs">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Tidak ada berkas yang cocok</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                            Belum ada modul atau bank soal yang sesuai dengan filter atau kata kunci pencarian Anda.
                        </p>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="mt-4 px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs"
                        >
                            Tampilkan Semua Berkas
                        </button>
                    </div>

                    <!-- LIST CARDS -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="item in materials"
                            :key="item.id"
                            @click="openPreview(item)"
                            class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 hover:border-[#355982]/40 hover:shadow-md transition flex items-center justify-between gap-4 group cursor-pointer"
                        >
                            <!-- Thumbnail & Metadata -->
                            <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                                <!-- Box Icon: Emerald for Modul Belajar, Navy for Bank Soal -->
                                <div
                                    :class="[
                                        'w-12 h-12 sm:w-14 sm:h-14 rounded-xl flex items-center justify-center shrink-0 transition',
                                        item.category === 'MATERI'
                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 group-hover:bg-emerald-100'
                                            : 'bg-blue-50 text-[#355982] border border-blue-200 group-hover:bg-blue-100'
                                    ]"
                                >
                                    <!-- Icon Modul Belajar (Buku) -->
                                    <svg v-if="item.category === 'MATERI'" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <!-- Icon Bank Soal (Dokumen Pertanyaan) -->
                                    <svg v-else class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <!-- Category Badge -->
                                        <span
                                            :class="[
                                                'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider',
                                                item.category === 'MATERI'
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : 'bg-blue-100 text-[#355982]'
                                            ]"
                                        >
                                            {{ item.category === 'MATERI' ? 'Modul Belajar' : 'Bank Soal' }}
                                        </span>
                                        <!-- Subject Badge -->
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">
                                            {{ item.subject_name }}
                                        </span>
                                        <span class="text-[11px] font-medium text-slate-400">
                                            {{ item.education_level }}
                                        </span>
                                    </div>

                                    <h3 class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-[#355982] transition truncate">
                                        {{ item.title }}
                                    </h3>

                                    <p class="text-xs text-slate-500 truncate">
                                        {{ item.description || 'Modul materi dan latihan persiapan bimbingan belajar.' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Actions: Buka / Detail -->
                            <div class="flex items-center gap-2 shrink-0" @click.stop>
                                <button
                                    type="button"
                                    @click="openPreview(item)"
                                    class="hidden sm:inline-flex px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition"
                                >
                                    Detail
                                </button>

                                <!-- Direct Open / Download Link -->
                                <a
                                    :href="item.download_url"
                                    target="_blank"
                                    class="px-3 py-1.5 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5"
                                    :title="item.external_url ? 'Buka Dokumen' : 'Unduh Berkas'"
                                >
                                    <!-- External Link Icon for GDrive / Presentation -->
                                    <svg v-if="item.external_url || item.file_type === 'GDRIVE'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    <!-- Download Icon for PDF -->
                                    <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>{{ item.external_url || item.file_type === 'GDRIVE' ? 'Buka' : 'Buka' }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PREVIEW / DETAIL MODAL -->
                <div
                    v-if="previewMaterial"
                    class="fixed inset-0 z-[100] bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
                    @click.self="closePreview"
                >
                    <div class="bg-white rounded-2xl p-6 sm:p-7 max-w-lg w-full space-y-4 shadow-xl border border-slate-200">
                        <div class="flex items-start justify-between">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span
                                        :class="[
                                            'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider',
                                            previewMaterial.category === 'MATERI'
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : 'bg-blue-100 text-[#355982]'
                                        ]"
                                    >
                                        {{ previewMaterial.category === 'MATERI' ? 'Modul Belajar' : 'Bank Soal' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-bold">
                                        {{ previewMaterial.subject_name }}
                                    </span>
                                    <span class="text-xs text-slate-400">
                                        {{ previewMaterial.education_level }}
                                    </span>
                                </div>
                                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">
                                    {{ previewMaterial.title }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                @click="closePreview"
                                class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center text-sm font-bold transition shrink-0"
                            >
                                ✕
                            </button>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs text-slate-700">
                            <div>
                                <span class="font-bold text-slate-900 block mb-0.5">Deskripsi Materi:</span>
                                <p class="leading-relaxed text-slate-600">
                                    {{ previewMaterial.description || 'Tidak ada deskripsi tambahan untuk materi ini.' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-slate-500 pt-2 border-t border-slate-200 text-[11px]">
                                <span>Format: <strong>{{ previewMaterial.file_type || 'PDF' }}</strong></span>
                                <span v-if="previewMaterial.file_size_kb && previewMaterial.file_size_kb > 0">
                                    Ukuran: <strong>{{ previewMaterial.file_size_kb > 1024 ? Math.round(previewMaterial.file_size_kb / 1024 * 10) / 10 + ' MB' : previewMaterial.file_size_kb + ' KB' }}</strong>
                                </span>
                                <span>Diunduh: <strong>{{ previewMaterial.download_count }} kali</strong></span>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button
                                type="button"
                                @click="closePreview"
                                class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
                            >
                                Tutup
                            </button>
                            <a
                                :href="previewMaterial.download_url"
                                target="_blank"
                                class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5"
                            >
                                <svg v-if="previewMaterial.external_url || previewMaterial.file_type === 'GDRIVE'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                                <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>{{ previewMaterial.external_url || previewMaterial.file_type === 'GDRIVE' ? 'Buka di Google Drive' : 'Buka / Unduh Berkas' }}</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- FOOTER FIGMA LINKS -->
                <div class="pt-6 pb-4 text-center border-t border-slate-200/70 space-y-1 text-xs text-slate-400">
                    <p>© 2026 TEGOH (tegoh.id) — Platform Bimbingan Belajar Tatap Muka Terpercaya.</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
