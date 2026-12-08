<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    learningModules: {
        type: Array,
        default: () => [],
    },
    materials: {
        type: Array,
        default: () => [],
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

const filterByCategory = (cat) => {
    activeCategory.value = activeCategory.value === cat ? '' : cat;
    applyFilters();
};

const filterBySubject = (subj) => {
    activeSubject.value = activeSubject.value === subj ? '' : subj;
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
    <Head title="Materi Belajar - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-4 sm:py-6 bg-[#F8FAFC] min-h-screen">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-4 sm:space-y-5">

                <!-- TOP BAR: TITLE & SEARCH -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                            Materi & Bank Soal
                        </h1>
                    </div>

                    <!-- SEARCH BAR -->
                    <form @submit.prevent="handleSearch" class="relative w-full sm:w-72">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            v-model="searchInput"
                            placeholder="Cari materi..."
                            class="w-full pl-9 pr-14 py-2 rounded-lg border-slate-200 bg-white focus:border-[#355982] focus:ring-[#355982] text-xs font-medium text-slate-800 placeholder-slate-400 shadow-xs"
                        />
                        <button
                            type="submit"
                            class="absolute inset-y-1 right-1 px-2.5 rounded-md bg-[#355982] text-white text-xs font-semibold hover:bg-[#284464] transition"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <!-- MODUL PEMBELAJARAN INTERAKTIF (PP + TP + DMI) -->
                <div v-if="learningModules.length > 0" class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#355982]">
                            Modul &amp; Simulasi Interaktif
                        </h2>
                        <Link
                            :href="route('modules.index')"
                            class="text-xs font-semibold text-[#355982] hover:underline"
                        >
                            Lihat Semua Modul
                        </Link>
                    </div>
                    <div
                        v-for="mod in learningModules"
                        :key="mod.id"
                        class="rounded-xl border border-[#355982]/25 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="px-2 py-0.5 rounded-md bg-[#eef3f8] text-[#355982] font-bold">
                                    {{ mod.subject_name }}
                                </span>
                                <span class="text-slate-500 font-medium">{{ mod.grade_level }}</span>
                                <span
                                    v-if="mod.best_score !== null"
                                    :class="[
                                        'px-2 py-0.5 rounded-md font-bold',
                                        mod.is_passed ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'
                                    ]"
                                >
                                    {{ mod.is_passed ? `Tuntas (${mod.best_score})` : `Skor ${mod.best_score}` }}
                                </span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">{{ mod.title }}</h3>
                            <p class="text-xs text-slate-600 line-clamp-2">{{ mod.summary }}</p>
                        </div>
                        <Link
                            :href="route('modules.show', mod.slug)"
                            class="px-3.5 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs font-bold shrink-0 text-center transition"
                        >
                            Buka Modul &amp; Game
                        </Link>
                    </div>
                </div>

                <!-- CONTROLS: CATEGORY TABS & WRAPPING SUBJECT CHIPS -->
                <div class="space-y-3.5">
                    <!-- GROUP 1: JENIS -->
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-slate-700 block">
                            Jenis
                        </label>
                        <div class="grid grid-cols-3 gap-1.5 sm:gap-2.5 w-full">
                            <button
                                type="button"
                                @click="filterByCategory('')"
                                :class="[
                                    'py-2 px-1.5 sm:px-4 rounded-xl text-xs sm:text-sm font-bold transition duration-150 flex items-center justify-center text-center border',
                                    activeCategory === ''
                                        ? 'bg-[#355982] text-white border-[#355982] shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50 shadow-xs'
                                ]"
                            >
                                <span>Semua</span>
                            </button>
                            <button
                                type="button"
                                @click="filterByCategory('MATERI')"
                                :class="[
                                    'py-2 px-1.5 sm:px-4 rounded-xl text-xs sm:text-sm font-bold transition duration-150 flex items-center justify-center text-center gap-1.5 border',
                                    activeCategory === 'MATERI'
                                        ? 'bg-[#355982] text-white border-[#355982] shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50 shadow-xs'
                                ]"
                            >
                                <span :class="['w-1.5 h-1.5 rounded-full shrink-0', activeCategory === 'MATERI' ? 'bg-emerald-300' : 'bg-emerald-500']"></span>
                                <span class="truncate">Modul Belajar</span>
                            </button>
                            <button
                                type="button"
                                @click="filterByCategory('BANK_SOAL')"
                                :class="[
                                    'py-2 px-1.5 sm:px-4 rounded-xl text-xs sm:text-sm font-bold transition duration-150 flex items-center justify-center text-center gap-1.5 border',
                                    activeCategory === 'BANK_SOAL'
                                        ? 'bg-[#355982] text-white border-[#355982] shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50 shadow-xs'
                                ]"
                            >
                                <span :class="['w-1.5 h-1.5 rounded-full shrink-0', activeCategory === 'BANK_SOAL' ? 'bg-blue-300' : 'bg-blue-500']"></span>
                                <span class="truncate">Latihan Soal</span>
                            </button>
                        </div>
                    </div>

                    <!-- GROUP 2: MATA PELAJARAN -->
                    <div v-if="availableSubjects.length > 0" class="space-y-1.5">
                        <label class="text-xs font-bold text-slate-700 block">
                            Mata Pelajaran
                        </label>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="filterBySubject('')"
                                :class="[
                                    'px-3 py-1 rounded-lg text-xs font-medium transition border',
                                    !activeSubject
                                        ? 'bg-[#355982] text-white border-[#355982] font-semibold shadow-xs'
                                        : 'bg-white text-slate-600 border-slate-200 hover:border-[#355982]/40 hover:text-[#355982] shadow-2xs'
                                ]"
                            >
                                Semua Mapel
                            </button>
                            <button
                                v-for="subj in availableSubjects"
                                :key="subj.subject_name"
                                type="button"
                                @click="filterBySubject(subj.subject_name)"
                                :class="[
                                    'px-3 py-1 rounded-lg text-xs font-medium transition border',
                                    activeSubject === subj.subject_name
                                        ? 'bg-[#355982] text-white border-[#355982] font-semibold shadow-xs'
                                        : 'bg-white text-slate-600 border-slate-200 hover:border-[#355982]/40 hover:text-[#355982] shadow-2xs'
                                ]"
                            >
                                {{ subj.subject_name }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- FILTER STATUS (ONLY IF ACTIVE) -->
                <div v-if="activeSubject || activeCategory || searchQuery" class="flex items-center justify-between text-xs text-slate-500 bg-slate-100/80 px-3 py-1.5 rounded-lg border border-slate-200/60">
                    <div class="flex items-center gap-1.5 truncate">
                        <span class="font-semibold text-slate-700">Filter:</span>
                        <span v-if="activeCategory" class="px-1.5 py-0.2 rounded bg-white text-slate-700 text-[11px] font-medium border border-slate-200">
                            {{ activeCategory === 'MATERI' ? 'Modul' : 'Latihan Soal' }}
                        </span>
                        <span v-if="activeSubject" class="px-1.5 py-0.2 rounded bg-white text-[#355982] text-[11px] font-medium border border-slate-200">
                            {{ activeSubject }}
                        </span>
                        <span v-if="searchQuery" class="px-1.5 py-0.2 rounded bg-white text-slate-600 text-[11px] font-medium border border-slate-200 truncate">
                            "{{ searchQuery }}"
                        </span>
                    </div>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="text-xs text-red-600 hover:underline font-semibold ml-2 shrink-0"
                    >
                        Reset
                    </button>
                </div>

                <!-- MATERIALS LIST -->
                <div class="space-y-2">
                    <!-- EMPTY STATE -->
                    <div v-if="materials.length === 0" class="bg-white rounded-xl p-8 text-center border border-slate-200 shadow-xs">
                        <p class="text-sm font-semibold text-slate-700">Tidak ada materi ditemukan</p>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="mt-3 px-3 py-1.5 rounded-lg bg-[#355982] text-white text-xs font-semibold hover:bg-[#284464] transition"
                        >
                            Reset Filter
                        </button>
                    </div>

                    <!-- CARD ITEMS -->
                    <div
                        v-else
                        v-for="item in materials"
                        :key="item.id"
                        @click="openPreview(item)"
                        class="bg-white rounded-xl p-3.5 sm:p-4 border border-slate-200/80 hover:border-slate-300 hover:shadow-xs transition flex items-center justify-between gap-3 cursor-pointer group"
                    >
                        <!-- Left: Icon & Info -->
                        <div class="flex items-center gap-3 min-w-0">
                            <!-- Type Icon -->
                            <div
                                :class="[
                                    'w-10 h-10 rounded-lg flex items-center justify-center shrink-0 border',
                                    item.category === 'MATERI'
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200/60'
                                        : 'bg-slate-50 text-[#355982] border-slate-200'
                                ]"
                            >
                                <svg v-if="item.category === 'MATERI'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>

                            <!-- Details -->
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-medium">
                                    <span class="font-semibold text-slate-700">{{ item.subject_name }}</span>
                                    <span>•</span>
                                    <span
                                        :class="item.category === 'MATERI' ? 'text-emerald-700 font-semibold' : 'text-slate-600'"
                                    >
                                        {{ item.category === 'MATERI' ? 'Modul' : 'Soal' }}
                                    </span>
                                    <span v-if="item.file_size_kb && item.file_size_kb > 0" class="hidden sm:inline">
                                        • {{ item.file_size_kb > 1024 ? Math.round(item.file_size_kb / 1024 * 10) / 10 + ' MB' : item.file_size_kb + ' KB' }}
                                    </span>
                                </div>

                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-[#355982] transition truncate">
                                    {{ item.title }}
                                </h3>

                                <p v-if="item.description" class="text-xs text-slate-500 truncate">
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>

                        <!-- Right: Action Button -->
                        <div class="shrink-0" @click.stop>
                            <a
                                :href="item.download_url"
                                target="_blank"
                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#355982] text-slate-700 hover:text-white text-xs font-semibold transition flex items-center gap-1.5 border border-slate-200 group-hover:border-[#355982]"
                            >
                                <span>Buka</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- PREVIEW MODAL -->
                <div
                    v-if="previewMaterial"
                    class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
                    @click.self="closePreview"
                >
                    <div class="bg-white rounded-2xl p-5 sm:p-6 max-w-md w-full space-y-4 shadow-2xl border border-slate-200">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                                    <span class="font-bold text-slate-800">{{ previewMaterial.subject_name }}</span>
                                    <span>•</span>
                                    <span :class="previewMaterial.category === 'MATERI' ? 'text-emerald-700 font-bold' : 'text-[#355982] font-bold'">
                                        {{ previewMaterial.category === 'MATERI' ? 'Modul Belajar' : 'Latihan Soal' }}
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 leading-snug">
                                    {{ previewMaterial.title }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                @click="closePreview"
                                class="w-7 h-7 rounded-lg bg-slate-100 text-slate-400 hover:text-slate-700 hover:bg-slate-200 flex items-center justify-center transition shrink-0 cursor-pointer"
                                aria-label="Tutup Pratinjau"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Description if exists -->
                        <div v-if="previewMaterial.description" class="p-3 rounded-lg bg-slate-50 border border-slate-100 text-xs text-slate-600 leading-relaxed">
                            {{ previewMaterial.description }}
                        </div>

                        <!-- Metadata row -->
                        <div class="flex items-center gap-3 text-[11px] text-slate-500">
                            <span>Format: <strong class="text-slate-700">{{ previewMaterial.file_type || 'PDF' }}</strong></span>
                            <span v-if="previewMaterial.file_size_kb && previewMaterial.file_size_kb > 0">
                                • <strong class="text-slate-700">{{ previewMaterial.file_size_kb > 1024 ? Math.round(previewMaterial.file_size_kb / 1024 * 10) / 10 + ' MB' : previewMaterial.file_size_kb + ' KB' }}</strong>
                            </span>
                            <span>• Diunduh <strong class="text-slate-700">{{ previewMaterial.download_count }}x</strong></span>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button
                                type="button"
                                @click="closePreview"
                                class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50 transition"
                            >
                                Tutup
                            </button>
                            <a
                                :href="previewMaterial.download_url"
                                target="_blank"
                                class="px-4 py-1.5 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5"
                            >
                                <span>Buka Berkas</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
