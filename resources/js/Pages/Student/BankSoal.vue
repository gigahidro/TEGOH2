<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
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
const previewMaterial = ref(null);

const handleSearch = () => {
    router.get(route('bank_soal.index'), {
        q: searchInput.value || undefined,
        subject: activeSubject.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const filterBySubject = (subj) => {
    if (activeSubject.value === subj) {
        activeSubject.value = '';
    } else {
        activeSubject.value = subj;
    }
    router.get(route('bank_soal.index'), {
        q: searchInput.value || undefined,
        subject: activeSubject.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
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
        <div class="py-6 sm:py-10 bg-[#F4F7FB] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

                <!-- TOP BAR: HEADLINE & BRAND (Figma Style) -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200/60 text-xs font-bold text-[#355982]">
                            <span class="w-2 h-2 rounded-full bg-[#00D615]"></span>
                            Bank Soal Terverifikasi SMA
                        </div>

                        <div class="flex items-center gap-3">
                            <Link :href="route('dashboard')" class="w-10 h-10 rounded-2xl bg-white border border-slate-200/80 flex items-center justify-center text-slate-600 hover:text-[#355982] shadow-xs transition">
                                🔔
                            </Link>
                            <UserAvatar
                                :src="$page.props.auth.user.avatar_full_url"
                                :name="$page.props.auth.user.name"
                                size="md"
                                class="shadow-xs border border-white"
                            />
                        </div>
                    </div>

                    <!-- MOTIVATIONAL HEADLINE -->
                    <div class="text-center py-4 sm:py-6">
                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Terus Belajar,<br class="hidden sm:inline" />
                            Raih <span class="text-[#355982]">Prestasimu.</span>
                        </h1>
                        <p class="mt-2 text-xs sm:text-sm text-slate-500 max-w-lg mx-auto">
                            Akses ratusan paket latihan soal prediksi UN, UTBK-SNBT, dan modul materi persiapan ujian tatap muka SMA.
                        </p>
                    </div>

                    <!-- SEARCH BAR -->
                    <form @submit.prevent="handleSearch" class="relative max-w-xl mx-auto">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                            🔍
                        </div>
                        <input
                            type="text"
                            v-model="searchInput"
                            placeholder="Cari modul belajar, rumus, atau paket latihan..."
                            class="w-full pl-11 pr-24 py-3.5 rounded-2xl border-slate-200 bg-white focus:border-[#355982] focus:ring-[#355982] text-xs sm:text-sm font-medium shadow-sm text-slate-800 placeholder-slate-400"
                        />
                        <button
                            type="submit"
                            class="absolute inset-y-1.5 right-1.5 px-4 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs flex items-center gap-1"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                <!-- SECTION 1: KATEGORI MATA PELAJARAN (2x2 GRID - FIGMA SPEC) -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Mata Pelajaran
                        </h2>
                        <button
                            type="button"
                            @click="filterBySubject('')"
                            class="text-xs font-bold text-[#355982] hover:underline"
                        >
                            {{ activeSubject ? 'Tampilkan Semua' : 'Lihat Semua' }}
                        </button>
                    </div>

                    <!-- 2x2 Grid Categories -->
                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <!-- 1. Matematika -->
                        <div
                            @click="filterBySubject('Matematika')"
                            :class="[
                                'p-4 sm:p-5 rounded-3xl border transition cursor-pointer flex items-center gap-3.5 group select-none',
                                activeSubject === 'Matematika'
                                    ? 'bg-blue-50/90 border-[#355982] shadow-md ring-2 ring-[#355982]/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-12 h-12 rounded-2xl bg-blue-100/80 text-[#355982] font-black flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition shadow-xs">
                                ➗
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    Matematika
                                </h3>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                                    {{ subjectStats['Matematika']?.question_label || '450+ Soal' }}
                                </p>
                            </div>
                        </div>

                        <!-- 2. IPA -->
                        <div
                            @click="filterBySubject('IPA')"
                            :class="[
                                'p-4 sm:p-5 rounded-3xl border transition cursor-pointer flex items-center gap-3.5 group select-none',
                                activeSubject === 'IPA'
                                    ? 'bg-emerald-50/90 border-emerald-600 shadow-md ring-2 ring-emerald-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-12 h-12 rounded-2xl bg-emerald-100/80 text-emerald-700 font-black flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition shadow-xs">
                                🔬
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    IPA
                                </h3>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                                    {{ subjectStats['IPA']?.question_label || '320+ Soal' }}
                                </p>
                            </div>
                        </div>

                        <!-- 3. Bahasa -->
                        <div
                            @click="filterBySubject('Bahasa')"
                            :class="[
                                'p-4 sm:p-5 rounded-3xl border transition cursor-pointer flex items-center gap-3.5 group select-none',
                                activeSubject === 'Bahasa'
                                    ? 'bg-amber-50/90 border-amber-600 shadow-md ring-2 ring-amber-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-12 h-12 rounded-2xl bg-amber-100/80 text-amber-700 font-black flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition shadow-xs">
                                🌐
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    Bahasa
                                </h3>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                                    {{ subjectStats['Bahasa']?.question_label || '280+ Soal' }}
                                </p>
                            </div>
                        </div>

                        <!-- 4. IPS -->
                        <div
                            @click="filterBySubject('IPS')"
                            :class="[
                                'p-4 sm:p-5 rounded-3xl border transition cursor-pointer flex items-center gap-3.5 group select-none',
                                activeSubject === 'IPS'
                                    ? 'bg-indigo-50/90 border-indigo-600 shadow-md ring-2 ring-indigo-500/20'
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-xs'
                            ]"
                        >
                            <div class="w-12 h-12 rounded-2xl bg-indigo-100/80 text-indigo-700 font-black flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition shadow-xs">
                                📊
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">
                                    IPS
                                </h3>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                                    {{ subjectStats['IPS']?.question_label || '190+ Soal' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: PAKET SOAL POPULER (FIGMA VERTICAL LIST CARDS) -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                                Paket Soal Populer
                            </h2>
                            <p v-if="activeSubject" class="text-xs text-slate-500">
                                Menampilkan kategori: <span class="font-bold text-[#355982]">{{ activeSubject }}</span>
                            </p>
                        </div>
                        <span class="text-xs font-bold text-slate-400">
                            {{ materials.length }} Paket Tersedia
                        </span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="materials.length === 0" class="bg-white rounded-3xl p-10 text-center border border-slate-200/80 shadow-xs">
                        <div class="text-3xl mb-2">📚</div>
                        <h3 class="text-sm font-bold text-slate-800">Tidak ada paket soal yang cocok</h3>
                        <p class="text-xs text-slate-500 mt-1">Coba reset pencarian atau pilih kategori mata pelajaran lainnya.</p>
                        <button
                            type="button"
                            @click="filterBySubject('')"
                            class="mt-3 text-xs font-bold text-[#355982] underline"
                        >
                            Tampilkan Semua Soal
                        </button>
                    </div>

                    <!-- LIST CARDS -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="item in materials"
                            :key="item.id"
                            class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 hover:border-slate-300 hover:shadow-md transition flex items-center justify-between gap-4 group"
                        >
                            <!-- Thumbnail & Metadata -->
                            <div class="flex items-center gap-4 min-w-0">
                                <!-- Gradient Thumbnail Box -->
                                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-[#355982] to-[#243e5c] text-white flex items-center justify-center text-2xl shrink-0 shadow-xs group-hover:scale-105 transition">
                                    <span v-if="item.subject_name === 'Matematika'">📐</span>
                                    <span v-else-if="item.subject_name === 'IPA' || item.subject_name === 'Fisika'">🧪</span>
                                    <span v-else-if="item.subject_name === 'Bahasa'">📖</span>
                                    <span v-else>📊</span>
                                </div>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] text-[10px] font-bold">
                                            {{ item.subject_name }}
                                        </span>
                                        <span class="text-[10px] font-semibold text-slate-400">
                                            {{ item.education_level }}
                                        </span>
                                    </div>

                                    <h3 class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-[#355982] transition truncate">
                                        {{ item.title }}
                                    </h3>

                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ item.description || 'Latihan soal dan pembahasan ujian tatap muka SMA.' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Actions: Play / Download Button (Figma Style Circle) -->
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="openPreview(item)"
                                    class="hidden sm:inline-flex px-3 py-2 rounded-xl bg-slate-50 text-slate-600 hover:text-slate-900 hover:bg-slate-100 text-xs font-semibold transition"
                                >
                                    Detail
                                </button>

                                <a
                                    :href="item.download_url"
                                    target="_blank"
                                    class="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-blue-50 text-[#355982] hover:bg-[#355982] hover:text-white flex items-center justify-center text-lg transition duration-200 shadow-xs"
                                    :title="`Unduh ${item.title}`"
                                >
                                    <span>▶</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PREVIEW MODAL -->
                <div
                    v-if="previewMaterial"
                    class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
                >
                    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full space-y-5 shadow-2xl border border-slate-200">
                        <div class="flex items-start justify-between">
                            <div>
                                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-[#355982] text-xs font-bold">
                                    {{ previewMaterial.subject_name }} • {{ previewMaterial.education_level }}
                                </span>
                                <h3 class="text-lg font-extrabold text-slate-900 mt-2">
                                    {{ previewMaterial.title }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                @click="closePreview"
                                class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center text-sm font-bold"
                            >
                                ✕
                            </button>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-700">
                            <p class="leading-relaxed">{{ previewMaterial.description }}</p>
                            <div class="flex items-center gap-4 text-slate-500 pt-2 border-t border-slate-200">
                                <span>📄 Format: {{ previewMaterial.file_type }}</span>
                                <span>💾 Ukuran: {{ previewMaterial.file_size_kb ? Math.round(previewMaterial.file_size_kb / 1024 * 10) / 10 + ' MB' : '1.5 MB' }}</span>
                                <span>📥 {{ previewMaterial.download_count }} kali diunduh</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button
                                type="button"
                                @click="closePreview"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                            >
                                Tutup
                            </button>
                            <a
                                :href="previewMaterial.download_url"
                                target="_blank"
                                class="px-5 py-2.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-md transition flex items-center gap-1.5"
                            >
                                <span>📥 Unduh Berkas PDF</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- FOOTER FIGMA LINKS -->
                <div class="pt-8 pb-4 text-center border-t border-slate-200/70 space-y-1 text-xs text-slate-400">
                    <div class="flex items-center justify-center gap-4">
                        <Link :href="'/'" class="hover:text-slate-600">Privacy Policy</Link>
                        <span>•</span>
                        <Link :href="'/'" class="hover:text-slate-600">Terms of Service</Link>
                    </div>
                    <p>© 2026 TEGOH (tegoh.id) — Platform Bimbingan Belajar Tatap Muka Terpercaya.</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
