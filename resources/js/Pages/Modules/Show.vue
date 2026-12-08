<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import LogicGateLab from '@/Components/Modules/LogicGateLab.vue';
import LogicGateMissions from '@/Components/Modules/LogicGateMissions.vue';
import ModuleQuizRunner from '@/Components/Modules/ModuleQuizRunner.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    module: {
        type: Object,
        required: true,
    },
    progress: {
        type: Object,
        default: () => ({
            explored_gates: ['AND'],
            completed_missions: [],
            best_score: null,
            is_passed: false,
        }),
    },
    questionsByType: {
        type: Object,
        default: () => ({}),
    },
    attempts: {
        type: Array,
        default: () => [],
    },
    studentSummaries: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('rpp'); // rpp | lab | missions | quiz | monitoring
const soundEnabled = ref(true);
const localProgress = ref({
    explored_gates: [...(props.progress?.explored_gates || ['AND'])],
    completed_missions: [...(props.progress?.completed_missions || [])],
    best_score: props.progress?.best_score ?? null,
    is_passed: Boolean(props.progress?.is_passed),
});
const localAttempts = ref([...(props.attempts || [])]);

let audioCtx = null;
const getAudioCtx = () => {
    if (typeof window === 'undefined') return null;
    if (!audioCtx) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (Ctx) audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
};

const playTone = (type) => {
    if (!soundEnabled.value) return;
    const ctx = getAudioCtx();
    if (!ctx) return;

    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    if (type === 'click') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(520, now);
        osc.frequency.exponentialRampToValueAtTime(340, now + 0.06);
        gain.gain.setValueAtTime(0.07, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.07);
        osc.start(now);
        osc.stop(now + 0.07);
    } else if (type === 'success') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(523.25, now);
        osc.frequency.setValueAtTime(659.25, now + 0.08);
        osc.frequency.setValueAtTime(783.99, now + 0.16);
        gain.gain.setValueAtTime(0.09, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
        osc.start(now);
        osc.stop(now + 0.28);
    } else {
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(220, now);
        osc.frequency.linearRampToValueAtTime(165, now + 0.16);
        gain.gain.setValueAtTime(0.05, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
        osc.start(now);
        osc.stop(now + 0.18);
    }
};

const globalProgressPercent = computed(() => {
    const gatesDone = Math.min(5, localProgress.value.explored_gates.length);
    const missionsDone = Math.min(4, localProgress.value.completed_missions.length);
    const quizDone = localProgress.value.is_passed ? 1 : 0;
    return Math.round(((gatesDone + missionsDone + quizDone) / 10) * 100);
});

const handleGateExplored = async (gate) => {
    if (!localProgress.value.explored_gates.includes(gate)) {
        localProgress.value.explored_gates.push(gate);
    }
    try {
        const res = await axios.post(route('modules.progress', props.module.slug), {
            explored_gates: localProgress.value.explored_gates,
        });
        if (res.data?.progress) {
            localProgress.value = res.data.progress;
        }
    } catch (_) {}
};

const handleMissionCompleted = async (levelIdx) => {
    if (!localProgress.value.completed_missions.includes(levelIdx)) {
        localProgress.value.completed_missions.push(levelIdx);
    }
    try {
        const res = await axios.post(route('modules.progress', props.module.slug), {
            completed_missions: localProgress.value.completed_missions,
        });
        if (res.data?.progress) {
            localProgress.value = res.data.progress;
        }
    } catch (_) {}
};

const handleQuizSubmitted = (payload) => {
    if (payload?.attempt) {
        localAttempts.value = [payload.attempt, ...localAttempts.value].slice(0, 10);
    }
    if (payload?.progress) {
        localProgress.value = payload.progress;
    }
};

const switchTab = (tab) => {
    playTone('click');
    activeTab.value = tab;
};
</script>

<template>
    <Head :title="`${module.title} - TEGOH`" />

    <AuthenticatedLayout>
        <div class="py-5 sm:py-7 bg-[#F8FAFC] min-h-screen">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 space-y-5">
                <!-- Header Card -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="route('bank_soal.index')"
                                    class="text-xs font-semibold text-slate-500 hover:text-[#355982] transition"
                                >
                                    Materi &amp; Bank Soal
                                </Link>
                                <span class="text-slate-300">/</span>
                                <span class="px-2 py-0.5 rounded-lg bg-[#eef3f8] text-[#355982] text-xs font-bold">
                                    {{ module.subject_name }}
                                </span>
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ module.grade_level }}
                                </span>
                            </div>
                            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                                {{ module.title }}
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-600 max-w-3xl">
                                {{ module.summary }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="soundEnabled = !soundEnabled"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer"
                            >
                                {{ soundEnabled ? 'Suara: Aktif' : 'Suara: Mati' }}
                            </button>
                            <Link
                                :href="route('modules.rpp', module.slug)"
                                class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50"
                            >
                                Cetak RPP
                            </Link>
                            <a
                                :href="route('modules.rpp.docx', module.slug)"
                                class="px-3.5 py-1.5 rounded-lg border border-[#355982]/30 bg-[#eef3f8] text-[#355982] text-xs font-bold hover:bg-[#e1eaf4]"
                            >
                                Unduh DOCX
                            </a>
                        </div>
                    </div>

                    <!-- Global Progress Strip -->
                    <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-slate-600 flex flex-wrap items-center gap-3">
                            <span>Progres Modul: <strong class="text-slate-900">{{ globalProgressPercent }}%</strong></span>
                            <span>Lab: <strong>{{ localProgress.explored_gates.length }}/5</strong> gerbang</span>
                            <span>Misi: <strong>{{ localProgress.completed_missions.length }}/4</strong> level</span>
                            <span>
                                Evaluasi:
                                <strong :class="localProgress.is_passed ? 'text-emerald-700' : 'text-slate-800'">
                                    {{ localProgress.best_score !== null ? `Skor Terbaik ${localProgress.best_score}` : 'Belum Selesai' }}
                                </strong>
                            </span>
                        </div>
                        <div class="w-full sm:w-52 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div
                                class="h-full bg-emerald-600 transition-all duration-300"
                                :style="{ width: `${globalProgressPercent}%` }"
                            ></div>
                        </div>
                    </div>

                    <!-- 4-Tab Navigation (+ Monitoring for Tutor/Admin) -->
                    <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="switchTab('rpp')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer',
                                activeTab === 'rpp'
                                    ? 'bg-[#355982] text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            1. Perangkat Ajar &amp; RPP
                        </button>
                        <button
                            type="button"
                            @click="switchTab('lab')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer',
                                activeTab === 'lab'
                                    ? 'bg-[#355982] text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            2. Materi &amp; Lab Simulasi
                        </button>
                        <button
                            type="button"
                            @click="switchTab('missions')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer',
                                activeTab === 'missions'
                                    ? 'bg-[#355982] text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            3. Misi Drag &amp; Drop
                        </button>
                        <button
                            type="button"
                            @click="switchTab('quiz')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer',
                                activeTab === 'quiz'
                                    ? 'bg-[#355982] text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            4. Kuis Evaluasi
                        </button>
                        <button
                            v-if="$page.props.auth.user.role === 'TUTOR' || $page.props.auth.user.role === 'ADMIN'"
                            type="button"
                            @click="switchTab('monitoring')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer',
                                activeTab === 'monitoring'
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                            ]"
                        >
                            Pantauan Siswa
                        </button>
                    </div>
                </div>

                <!-- TAB 1: PERANGKAT AJAR & RPP (PP) -->
                <div v-if="activeTab === 'rpp'" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-6">
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#355982]">Capaian Pembelajaran (Fase E)</span>
                        <p class="text-sm text-slate-700 leading-relaxed">{{ module.capaian_pembelajaran }}</p>
                    </div>

                    <div class="border-t border-slate-100 pt-5 space-y-3">
                        <h2 class="text-base font-extrabold text-slate-900">Tujuan Pembelajaran (Format ABCD)</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div
                                v-for="obj in module.objectives"
                                :key="obj.code"
                                class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-1.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded-lg bg-[#eef3f8] text-[#355982] text-xs font-bold">
                                        {{ obj.code }} • Pertemuan {{ obj.meeting }}
                                    </span>
                                    <span class="text-[11px] font-bold text-slate-500">{{ obj.level }}</span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-800 leading-relaxed">
                                    {{ obj.condition }}, {{ obj.audience.toLowerCase() }} mampu
                                    <strong>{{ obj.behavior.toLowerCase() }}</strong> ({{ obj.degree }}).
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h2 class="text-base font-extrabold text-slate-900">
                                Skenario Pembelajaran ({{ module.learning_model }})
                            </h2>
                            <span class="text-xs text-slate-500 font-medium">{{ module.duration_label }}</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                v-for="meeting in module.lesson_plan?.meetings || []"
                                :key="meeting.number"
                                class="rounded-xl border border-slate-200 p-4 space-y-3"
                            >
                                <div>
                                    <span class="text-[11px] font-bold uppercase text-[#355982]">
                                        Pertemuan {{ meeting.number }} • {{ meeting.duration }}
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-900 mt-0.5">{{ meeting.title }}</h3>
                                </div>
                                <div class="space-y-2.5 border-t border-slate-100 pt-2.5">
                                    <div v-for="(step, sIdx) in meeting.steps" :key="sIdx" class="text-xs">
                                        <div class="font-bold text-slate-800">{{ step.phase }}</div>
                                        <p class="text-slate-600 mt-0.5">{{ step.activity }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="switchTab('lab')"
                            class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs sm:text-sm font-bold cursor-pointer transition"
                        >
                            Lanjut ke Materi &amp; Lab Simulasi
                        </button>
                    </div>
                </div>

                <!-- TAB 2: MATERI & LAB SIMULASI (PP + DMI) -->
                <div v-else-if="activeTab === 'lab'" class="space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <LogicGateLab
                            :explored-gates="localProgress.explored_gates"
                            :sound-enabled="soundEnabled"
                            @gate-explored="handleGateExplored"
                            @play-tone="playTone"
                        />
                    </div>

                    <!-- Ringkasan Materi & Miskonsepsi -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                        <h3 class="text-base font-extrabold text-slate-900">Ringkasan Materi &amp; Tabel Acuan</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                        <th class="py-2.5 px-3 font-bold">Gerbang</th>
                                        <th class="py-2.5 px-3 font-bold">Notasi</th>
                                        <th class="py-2.5 px-3 font-bold">Aturan Output 1</th>
                                        <th class="py-2.5 px-3 font-bold">Analogi Sehari-hari</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="g in module.materials_content?.gates || []" :key="g.code">
                                        <td class="py-2.5 px-3 font-bold text-[#355982]">{{ g.code }}</td>
                                        <td class="py-2.5 px-3 font-mono text-xs">{{ g.formula }}</td>
                                        <td class="py-2.5 px-3 text-slate-700">{{ g.rule }}</td>
                                        <td class="py-2.5 px-3 text-slate-600">{{ g.analogy }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-4 space-y-1.5">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-amber-900">Catatan Miskonsepsi Umum</h4>
                            <ul class="list-disc pl-4 text-xs text-amber-900 space-y-1">
                                <li v-for="(item, idx) in module.materials_content?.misconceptions || []" :key="idx">
                                    {{ item }}
                                </li>
                            </ul>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                @click="switchTab('missions')"
                                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold cursor-pointer transition"
                            >
                                Lanjut ke Misi Drag &amp; Drop
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: MISI DRAG & DROP (DMI) -->
                <div v-else-if="activeTab === 'missions'" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <LogicGateMissions
                        :completed-missions="localProgress.completed_missions"
                        @mission-completed="handleMissionCompleted"
                        @play-tone="playTone"
                        @go-quiz="switchTab('quiz')"
                    />
                </div>

                <!-- TAB 4: KUIS EVALUASI & SKOR (TP + DMI + PP) -->
                <div v-else-if="activeTab === 'quiz'" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <ModuleQuizRunner
                        :module-slug="module.slug"
                        :passing-score="module.passing_score"
                        :questions-by-type="questionsByType"
                        :attempts="localAttempts"
                        @submitted="handleQuizSubmitted"
                        @play-tone="playTone"
                        @go-lab="switchTab('lab')"
                    />
                </div>

                <!-- TAB 5: PANTAUAN CAPAIAN SISWA (TUTOR / ADMIN) -->
                <div v-else-if="activeTab === 'monitoring'" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Dasbor Pemantauan Capaian Siswa</h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Rekap eksplorasi simulasi, penyelesaian misi drag &amp; drop, dan skor evaluasi terbaik siswa pada modul ini.
                        </p>
                    </div>

                    <div v-if="studentSummaries.length === 0" class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-600">
                        Belum ada siswa yang mengakses modul ini.
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-sm text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                    <th class="py-2.5 px-3 font-bold">Nama Siswa</th>
                                    <th class="py-2.5 px-3 font-bold">Sekolah / Kelas</th>
                                    <th class="py-2.5 px-3 font-bold text-center">Lab Simulasi</th>
                                    <th class="py-2.5 px-3 font-bold text-center">Misi Selesai</th>
                                    <th class="py-2.5 px-3 font-bold text-center">Skor Terbaik</th>
                                    <th class="py-2.5 px-3 font-bold text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(row, idx) in studentSummaries" :key="idx">
                                    <td class="py-2.5 px-3 font-semibold text-slate-900">{{ row.student_name }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ row.school_name || '-' }} ({{ row.grade || '-' }})</td>
                                    <td class="py-2.5 px-3 text-center">{{ row.gates_count }}/5</td>
                                    <td class="py-2.5 px-3 text-center">{{ row.missions_count }}/4</td>
                                    <td class="py-2.5 px-3 text-center font-bold">{{ row.best_score ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span :class="[
                                            'px-2 py-0.5 rounded-md text-[11px] font-bold',
                                            row.is_passed ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'
                                        ]">
                                            {{ row.is_passed ? 'Tuntas' : 'Proses' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
