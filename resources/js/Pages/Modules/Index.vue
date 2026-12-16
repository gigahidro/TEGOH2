<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    modules: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Modul Pembelajaran Interaktif - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-6 bg-[#F8FAFC] min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#355982]">
                            Ekosistem Pembelajaran Terpadu
                        </span>
                        <h1 class="text-xl sm:text-2xl font-semibold text-slate-900 mt-0.5">
                            Modul Belajar Interaktif
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1">
                            Perangkat ajar terstruktur lengkap dengan simulasi interaktif, misi rangkaian, dan evaluasi otomatis.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start">
                        <a
                            :href="route('learning_lab.launch')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#355982] text-white text-xs font-bold hover:bg-[#25405f] transition"
                        >
                            <span>Buka TEGOH Learning Lab (lab.tegoh.id)</span>
                        </a>
                        <Link
                            :href="route('bank_soal.index')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
                        >
                            <span>Kembali ke Materi &amp; Bank Soal</span>
                        </Link>
                    </div>
                </div>

                <div v-if="modules.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada modul interaktif tersedia.</p>
                </div>

                <div v-else class="grid grid-cols-1 gap-4">
                    <div
                        v-for="mod in modules"
                        :key="mod.id"
                        class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-[#eef3f8] text-[#355982] text-xs font-bold">
                                    {{ mod.subject_name }}
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ mod.grade_level }}
                                </span>
                                <span class="text-xs text-slate-500 font-medium">{{ mod.duration_label }}</span>
                            </div>
                            <span
                                v-if="mod.progress"
                                :class="[
                                    'px-2.5 py-1 rounded-lg text-xs font-bold',
                                    mod.progress.is_passed
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : 'bg-slate-100 text-slate-700'
                                ]"
                            >
                                {{ mod.progress.is_passed ? `Tuntas (Skor Terbaik: ${mod.progress.best_score})` : 'Sedang Dipelajari' }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">{{ mod.title }}</h2>
                            <p class="text-sm text-slate-600 mt-1">{{ mod.summary }}</p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                            <div class="text-xs text-slate-500">
                                Model: <strong class="text-slate-700">{{ mod.learning_model }}</strong>
                                • {{ mod.questions_count }} butir asesmen
                            </div>
                            <div class="flex items-center gap-2">
                                <Link
                                    :href="route('modules.rpp', mod.slug)"
                                    class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
                                >
                                    Pratinjau RPP
                                </Link>
                                <a
                                    :href="route('modules.rpp.docx', mod.slug)"
                                    class="px-3.5 py-2 rounded-lg border border-[#355982]/30 bg-[#eef3f8] text-[#355982] text-xs font-bold hover:bg-[#e1eaf4] transition"
                                >
                                    Unduh DOCX
                                </a>
                                <Link
                                    :href="route('modules.show', mod.slug)"
                                    class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs font-bold transition"
                                >
                                    Buka Modul &amp; Game
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
