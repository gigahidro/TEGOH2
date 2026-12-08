<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    module: {
        type: Object,
        required: true,
    },
});

const triggerPrint = () => {
    window.print();
};
</script>

<template>
    <Head :title="`RPP & Modul Ajar - ${module.title}`" />

    <div class="min-h-screen bg-slate-100 py-6 px-4 print:bg-white print:p-0">
        <div class="max-w-4xl mx-auto space-y-4">
            <!-- Action Bar (Hidden when printing) -->
            <div class="flex items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 py-3 print:hidden">
                <Link
                    :href="route('modules.show', module.slug)"
                    class="text-xs font-semibold text-slate-700 hover:text-[#355982]"
                >
                    Kembali ke Modul Interaktif
                </Link>
                <div class="flex items-center gap-2">
                    <a
                        :href="route('modules.rpp.docx', module.slug)"
                        class="px-3.5 py-2 rounded-lg border border-[#355982]/30 bg-[#eef3f8] text-[#355982] text-xs font-bold hover:bg-[#e1eaf4]"
                    >
                        Unduh DOCX
                    </a>
                    <button
                        type="button"
                        @click="triggerPrint"
                        class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs font-bold cursor-pointer"
                    >
                        Cetak / Simpan PDF
                    </button>
                </div>
            </div>

            <!-- Printable Document -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 space-y-6 text-slate-900 print:border-0 print:rounded-none print:p-4">
                <div class="text-center border-b border-slate-200 pb-4 space-y-1">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#355982]">
                        Perangkat Ajar &amp; Rencana Pelaksanaan Pembelajaran
                    </div>
                    <h1 class="text-xl font-extrabold">{{ module.title }}</h1>
                    <p class="text-xs text-slate-600">
                        {{ module.subject_name }} • {{ module.grade_level }} • {{ module.duration_label }}
                    </p>
                </div>

                <!-- Identitas -->
                <div>
                    <h2 class="text-sm font-extrabold uppercase text-[#355982] mb-2">I. Identitas Modul</h2>
                    <table class="w-full text-xs border-collapse border border-slate-200">
                        <tbody>
                            <tr class="border-b border-slate-200">
                                <td class="p-2 font-bold bg-slate-50 w-44">Mata Pelajaran</td>
                                <td class="p-2">{{ module.subject_name }}</td>
                            </tr>
                            <tr class="border-b border-slate-200">
                                <td class="p-2 font-bold bg-slate-50">Jenjang / Fase</td>
                                <td class="p-2">{{ module.grade_level }}</td>
                            </tr>
                            <tr class="border-b border-slate-200">
                                <td class="p-2 font-bold bg-slate-50">Elemen</td>
                                <td class="p-2">{{ module.element_name }}</td>
                            </tr>
                            <tr class="border-b border-slate-200">
                                <td class="p-2 font-bold bg-slate-50">Model &amp; Pendekatan</td>
                                <td class="p-2">{{ module.learning_model }} — {{ module.lesson_plan?.approach }}</td>
                            </tr>
                            <tr>
                                <td class="p-2 font-bold bg-slate-50">Alokasi Waktu</td>
                                <td class="p-2">{{ module.duration_label }} (Batas Ketuntasan: {{ module.passing_score }})</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Capaian & Tujuan -->
                <div class="space-y-3">
                    <h2 class="text-sm font-extrabold uppercase text-[#355982]">II. Capaian &amp; Tujuan Pembelajaran (ABCD)</h2>
                    <p class="text-xs leading-relaxed text-slate-700">{{ module.capaian_pembelajaran }}</p>
                    <table class="w-full text-xs border-collapse border border-slate-200">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-left">
                                <th class="p-2 font-bold">Kode</th>
                                <th class="p-2 font-bold">Level</th>
                                <th class="p-2 font-bold">Rumusan Tujuan Pembelajaran (ABCD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="obj in module.objectives" :key="obj.code" class="border-b border-slate-200">
                                <td class="p-2 font-bold">{{ obj.code }}</td>
                                <td class="p-2">{{ obj.level }}</td>
                                <td class="p-2">
                                    {{ obj.condition }}, {{ obj.audience.toLowerCase() }} mampu
                                    <strong>{{ obj.behavior.toLowerCase() }}</strong> ({{ obj.degree }}).
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Langkah Pembelajaran -->
                <div class="space-y-3">
                    <h2 class="text-sm font-extrabold uppercase text-[#355982]">III. Langkah Pembelajaran</h2>
                    <div
                        v-for="meeting in module.lesson_plan?.meetings || []"
                        :key="meeting.number"
                        class="space-y-1.5"
                    >
                        <h3 class="text-xs font-bold text-slate-900">
                            Pertemuan {{ meeting.number }}: {{ meeting.title }} ({{ meeting.duration }})
                        </h3>
                        <table class="w-full text-xs border-collapse border border-slate-200">
                            <tbody>
                                <tr v-for="(step, idx) in meeting.steps" :key="idx" class="border-b border-slate-200">
                                    <td class="p-2 font-bold bg-slate-50 w-44 align-top">{{ step.phase }}</td>
                                    <td class="p-2 text-slate-700">{{ step.activity }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
