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

// Game-First default: langsung masuk ke Misi Rangkaian (bukan dokumen RPP!)
const activeMode = ref('missions'); // lab | missions | quiz
const showRppModal = ref(false);
const showMonitoringModal = ref(false);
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

const totalXp = computed(() => {
    const labXp = localProgress.value.explored_gates.length * 20;
    const missionXp = localProgress.value.completed_missions.length * 100;
    const quizXp = Math.round(Number(localProgress.value.best_score || 0) * 2);
    return labXp + missionXp + quizXp;
});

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

const switchMode = (mode) => {
    playTone('click');
    activeMode.value = mode;
};
</script>

<template>
    <Head :title="`LogicLab - ${module.subject_name}`" />

    <AuthenticatedLayout>
        <div class="py-4 sm:py-6 bg-[#F8FAFC] min-h-screen">
            <div class="max-w-5xl mx-auto px-3 sm:px-6 space-y-4">
                <!-- Compact Game Console Top HUD -->
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-5 space-y-3.5">
                    <div class="flex items-start sm:items-center justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-[11px] font-bold text-[#355982]">
                                <Link :href="route('bank_soal.index')" class="hover:underline">Materi</Link>
                                <span class="text-slate-300">/</span>
                                <span>{{ module.subject_name }}</span>
                            </div>
                            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight truncate">
                                LogicLab: Misi Gerbang Logika
                            </h1>
                        </div>

                        <!-- Compact Game HUD Stats + Teacher Docs Drawer Button -->
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                            <span class="px-2.5 py-1.5 rounded-lg bg-[#eef3f8] text-[#355982] text-xs font-extrabold">
                                {{ totalXp }} XP
                            </span>
                            <span class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-extrabold">
                                {{ globalProgressPercent }}%
                            </span>
                            <button
                                type="button"
                                @click="soundEnabled = !soundEnabled"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer"
                            >
                                {{ soundEnabled ? 'Suara ON' : 'Mute' }}
                            </button>
                            <button
                                type="button"
                                @click="showRppModal = true"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 text-xs font-bold hover:bg-slate-100 cursor-pointer"
                            >
                                RPP &amp; DOCX
                            </button>
                            <button
                                v-if="$page.props.auth.user.role === 'TUTOR' || $page.props.auth.user.role === 'ADMIN'"
                                type="button"
                                @click="showMonitoringModal = true"
                                class="px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold hover:bg-emerald-100 cursor-pointer"
                            >
                                Pantauan ({{ studentSummaries.length }})
                            </button>
                        </div>
                    </div>

                    <!-- 3-Mode Game Switcher (Big Tap Targets for Mobile) -->
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="switchMode('lab')"
                            :class="[
                                'py-2.5 px-2 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer text-center min-h-[42px]',
                                activeMode === 'lab'
                                    ? 'bg-[#355982] text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            Lab Sirkuit ({{ localProgress.explored_gates.length }}/5)
                        </button>
                        <button
                            type="button"
                            @click="switchMode('missions')"
                            :class="[
                                'py-2.5 px-2 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer text-center min-h-[42px]',
                                activeMode === 'missions'
                                    ? 'bg-[#355982] text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            Misi 1–4 ({{ localProgress.completed_missions.length }}/4)
                        </button>
                        <button
                            type="button"
                            @click="switchMode('quiz')"
                            :class="[
                                'py-2.5 px-2 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer text-center min-h-[42px]',
                                activeMode === 'quiz'
                                    ? 'bg-[#355982] text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70'
                            ]"
                        >
                            Boss Kuis
                        </button>
                    </div>
                </div>

                <!-- GAME ARENA BODY -->
                <div v-if="activeMode === 'lab'">
                    <LogicGateLab
                        :explored-gates="localProgress.explored_gates"
                        @gate-explored="handleGateExplored"
                        @play-tone="playTone"
                        @start-missions="switchMode('missions')"
                    />
                </div>

                <div v-else-if="activeMode === 'missions'">
                    <LogicGateMissions
                        :completed-missions="localProgress.completed_missions"
                        @mission-completed="handleMissionCompleted"
                        @play-tone="playTone"
                        @go-quiz="switchMode('quiz')"
                    />
                </div>

                <div v-else>
                    <ModuleQuizRunner
                        :module-slug="module.slug"
                        :passing-score="module.passing_score"
                        :questions-by-type="questionsByType"
                        :attempts="localAttempts"
                        @submitted="handleQuizSubmitted"
                        @play-tone="playTone"
                        @go-lab="switchMode('lab')"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL: PERANGKAT AJAR RPP & DOCX (Kebutuhan Dosen/Tentor tanpa mengganggu game) -->
        <div
            v-if="showRppModal"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showRppModal = false"
        >
            <div class="bg-white rounded-t-2xl sm:rounded-2xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border border-slate-200">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#355982]">
                            Perangkat Ajar ({{ module.grade_level }})
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mt-0.5">{{ module.title }}</h2>
                    </div>
                    <button
                        type="button"
                        @click="showRppModal = false"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('modules.rpp', module.slug)"
                        class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50"
                    >
                        Pratinjau Cetak / PDF
                    </Link>
                    <a
                        :href="route('modules.rpp.docx', module.slug)"
                        class="px-3.5 py-2 rounded-lg bg-[#355982] text-white text-xs font-bold hover:bg-[#25405f]"
                    >
                        Unduh Modul Lengkap (.DOCX)
                    </a>
                </div>

                <div class="space-y-2 border-t border-slate-100 pt-3">
                    <h3 class="text-xs font-extrabold uppercase text-slate-700">Tujuan Pembelajaran (ABCD)</h3>
                    <div
                        v-for="obj in module.objectives"
                        :key="obj.code"
                        class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-700"
                    >
                        <strong class="text-[#355982]">{{ obj.code }} ({{ obj.level }}):</strong>
                        {{ obj.condition }}, {{ obj.audience.toLowerCase() }} mampu
                        <strong>{{ obj.behavior.toLowerCase() }}</strong> ({{ obj.degree }}).
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: PANTAUAN SISWA (TUTOR / ADMIN) -->
        <div
            v-if="showMonitoringModal"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showMonitoringModal = false"
        >
            <div class="bg-white rounded-t-2xl sm:rounded-2xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border border-slate-200">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-extrabold text-slate-900">Pantauan Capaian Siswa</h2>
                    <button
                        type="button"
                        @click="showMonitoringModal = false"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div v-if="studentSummaries.length === 0" class="rounded-xl bg-slate-50 border border-slate-200 p-5 text-center text-xs text-slate-600">
                    Belum ada siswa yang mengakses modul ini.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                <th class="py-2 px-2.5 font-bold">Siswa</th>
                                <th class="py-2 px-2.5 font-bold text-center">Lab</th>
                                <th class="py-2 px-2.5 font-bold text-center">Misi</th>
                                <th class="py-2 px-2.5 font-bold text-center">Skor</th>
                                <th class="py-2 px-2.5 font-bold text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(row, idx) in studentSummaries" :key="idx">
                                <td class="py-2 px-2.5 font-semibold text-slate-900">{{ row.student_name }}</td>
                                <td class="py-2 px-2.5 text-center">{{ row.gates_count }}/5</td>
                                <td class="py-2 px-2.5 text-center">{{ row.missions_count }}/4</td>
                                <td class="py-2 px-2.5 text-center font-bold">{{ row.best_score ?? '-' }}</td>
                                <td class="py-2 px-2.5 text-center">
                                    <span :class="[
                                        'px-2 py-0.5 rounded-md font-bold',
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
    </AuthenticatedLayout>
</template>
