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

// Full-screen game state: 'map' (Peta Misi) | 'lab' | 'missions' | 'quiz'
const activeScreen = ref('map');
const missionInitialLevel = ref(0);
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
        osc.frequency.setValueAtTime(540, now);
        osc.frequency.exponentialRampToValueAtTime(360, now + 0.05);
        gain.gain.setValueAtTime(0.06, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.06);
        osc.start(now);
        osc.stop(now + 0.06);
    } else if (type === 'success') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(523.25, now);
        osc.frequency.setValueAtTime(659.25, now + 0.08);
        osc.frequency.setValueAtTime(783.99, now + 0.16);
        osc.frequency.setValueAtTime(1046.5, now + 0.24);
        gain.gain.setValueAtTime(0.09, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.36);
        osc.start(now);
        osc.stop(now + 0.36);
    } else {
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(210, now);
        osc.frequency.linearRampToValueAtTime(140, now + 0.18);
        gain.gain.setValueAtTime(0.05, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.2);
        osc.start(now);
        osc.stop(now + 0.2);
    }
};

const totalXp = computed(() => {
    const labXp = localProgress.value.explored_gates.length * 20;
    const missionXp = localProgress.value.completed_missions.length * 100;
    const quizXp = Math.round(Number(localProgress.value.best_score || 0) * 2);
    return labXp + missionXp + quizXp;
});

const totalStars = computed(() => {
    const missionStars = localProgress.value.completed_missions.length * 3;
    const bossStars = localProgress.value.is_passed ? 3 : (localProgress.value.best_score >= 50 ? 1 : 0);
    return missionStars + bossStars;
});

const nextMissionIndex = computed(() => {
    for (let i = 0; i < 4; i++) {
        if (!localProgress.value.completed_missions.includes(i)) return i;
    }
    return 0;
});

const stageCards = computed(() => [
    {
        id: 0,
        code: 'STAGE 1',
        title: 'Kunci Brankas',
        tag: 'AND',
        done: localProgress.value.completed_missions.includes(0),
    },
    {
        id: 1,
        code: 'STAGE 2',
        title: 'Lampu Sensor',
        tag: 'NOT',
        done: localProgress.value.completed_missions.includes(1),
    },
    {
        id: 2,
        code: 'STAGE 3',
        title: 'Alarm Darurat',
        tag: 'OR + AND',
        done: localProgress.value.completed_missions.includes(2),
    },
    {
        id: 3,
        code: 'STAGE 4',
        title: 'Saklar Tangga',
        tag: 'XOR',
        done: localProgress.value.completed_missions.includes(3),
    },
]);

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

const openScreen = (screen, missionIdx = null) => {
    playTone('click');
    if (missionIdx !== null) {
        missionInitialLevel.value = missionIdx;
    }
    activeScreen.value = screen;
    if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};
</script>

<template>
    <Head :title="`LogicLab Game - ${module.subject_name}`" />

    <AuthenticatedLayout>
        <div class="min-h-dvh bg-slate-950 text-slate-100 flex flex-col">
            <!-- SLIM FULL-SCREEN GAME TOP BAR (Replaces Website Navbar!) -->
            <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800">
                <div class="max-w-5xl mx-auto px-3 sm:px-5 h-14 flex items-center justify-between gap-2">
                    <!-- Left: Exit / Back to Map -->
                    <div class="flex items-center gap-2 min-w-0">
                        <Link
                            v-if="activeScreen === 'map'"
                            :href="route('bank_soal.index')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition shrink-0"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Keluar</span>
                        </Link>
                        <button
                            v-else
                            type="button"
                            @click="openScreen('map')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition shrink-0 cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Peta</span>
                        </button>

                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="hidden sm:inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                            <span class="text-sm font-black tracking-wide text-white truncate">LOGICLAB</span>
                        </div>
                    </div>

                    <!-- Right: Game HUD Stats & Compact Tools -->
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="px-2 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 text-[11px] sm:text-xs font-black">
                            ★ {{ totalStars }}/15
                        </span>
                        <span class="px-2 py-1 rounded-lg bg-sky-500/15 border border-sky-500/30 text-sky-300 text-[11px] sm:text-xs font-black">
                            {{ totalXp }} XP
                        </span>
                        <button
                            type="button"
                            @click="soundEnabled = !soundEnabled"
                            class="p-1.5 sm:px-2.5 sm:py-1 rounded-lg bg-slate-800 border border-slate-700 text-slate-300 text-xs font-bold hover:bg-slate-700 cursor-pointer"
                            :title="soundEnabled ? 'Matikan Suara' : 'Nyalakan Suara'"
                        >
                            <svg v-if="soundEnabled" class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zM15.54 8.46a5 5 0 010 7.07" />
                            </svg>
                            <svg v-else class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zM23 9l-6 6M17 9l6 6" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="showRppModal = true"
                            class="px-2 py-1 rounded-lg bg-slate-800 border border-slate-700 text-slate-300 text-[11px] font-bold hover:bg-slate-700 cursor-pointer"
                        >
                            RPP
                        </button>
                        <button
                            v-if="$page.props.auth.user.role === 'TUTOR' || $page.props.auth.user.role === 'ADMIN'"
                            type="button"
                            @click="showMonitoringModal = true"
                            class="px-2 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold hover:bg-emerald-500/25 cursor-pointer"
                        >
                            Siswa
                        </button>
                    </div>
                </div>
            </header>

            <!-- GAME STAGE AREA -->
            <div class="flex-1 max-w-5xl w-full mx-auto px-3 sm:px-5 py-4 sm:py-6 space-y-4">
                <!-- SCREEN 1: PETA MISI / GAME LOBBY -->
                <div v-if="activeScreen === 'map'" class="space-y-5">
                    <!-- Hero Arena Card -->
                    <div class="relative overflow-hidden rounded-2xl border border-slate-800 bg-gradient-to-br from-slate-900 via-[#16273d] to-slate-900 p-5 sm:p-7">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                            <div class="space-y-2 max-w-xl">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-extrabold uppercase tracking-wider">
                                    Misi Sistem Digital • Kelas X
                                </span>
                                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                                    Aktifkan Seluruh Sirkuit!
                                </h1>
                                <p class="text-xs sm:text-sm text-slate-300">
                                    Rangkai gerbang logika, nyalakan sistem keamanan, dan kalahkan Boss Sirkuit.
                                </p>
                                <div class="flex flex-wrap gap-2.5 pt-2">
                                    <button
                                        type="button"
                                        @click="openScreen('missions', nextMissionIndex)"
                                        class="px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black tracking-wide transition cursor-pointer shadow-lg shadow-emerald-500/20"
                                    >
                                        {{ localProgress.completed_missions.length < 4 ? `MAIN STAGE ${nextMissionIndex + 1} ▶` : 'ULANGI MISI ▶' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="openScreen('lab')"
                                        class="px-4 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 text-xs sm:text-sm font-bold transition cursor-pointer"
                                    >
                                        Lab Uji Bebas ({{ localProgress.explored_gates.length }}/5)
                                    </button>
                                </div>
                            </div>

                            <!-- Mini Animated Core Graphic -->
                            <div class="shrink-0 self-center sm:self-auto">
                                <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl bg-slate-950/90 border border-sky-500/30 flex flex-col items-center justify-center gap-1.5 shadow-xl">
                                    <svg class="w-14 h-14 text-emerald-400" viewBox="0 0 64 64" fill="none">
                                        <path d="M6 22h14M6 42h14M44 32h14" stroke="#38bdf8" stroke-width="3.5" stroke-linecap="round"/>
                                        <path d="M20 14h12a18 18 0 0 1 0 36H20V14z" fill="#064e3b" stroke="#10b981" stroke-width="3.5"/>
                                        <circle cx="33" cy="32" r="4" fill="#34d399"/>
                                    </svg>
                                    <span class="text-[11px] font-extrabold text-slate-300">
                                        {{ localProgress.completed_missions.length }}/4 MISI
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stage Campaign Grid -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                Peta Level Misi Sirkuit
                            </h2>
                            <span class="text-xs text-slate-400">Ketuk stage untuk bermain</span>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <button
                                v-for="st in stageCards"
                                :key="st.id"
                                type="button"
                                @click="openScreen('missions', st.id)"
                                :class="[
                                    'text-left rounded-2xl border p-4 transition cursor-pointer flex flex-col justify-between gap-3 min-h-[132px] group',
                                    st.done
                                        ? 'bg-emerald-950/40 border-emerald-500/40 hover:border-emerald-400'
                                        : 'bg-slate-900 border-slate-800 hover:border-sky-400'
                                ]"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span :class="[
                                        'px-2 py-0.5 rounded-md text-[10px] font-black',
                                        st.done ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-800 text-sky-300'
                                    ]">
                                        {{ st.code }}
                                    </span>
                                    <span :class="['text-xs font-black tracking-widest', st.done ? 'text-amber-300' : 'text-slate-700']">
                                        ★★★
                                    </span>
                                </div>
                                <div>
                                    <div class="text-sm sm:text-base font-extrabold text-white group-hover:text-sky-300 transition">
                                        {{ st.title }}
                                    </div>
                                    <div class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                        Gerbang: {{ st.tag }}
                                    </div>
                                </div>
                                <div class="text-[11px] font-bold" :class="st.done ? 'text-emerald-400' : 'text-sky-400'">
                                    {{ st.done ? 'Selesai • Main Lagi →' : 'Mulai Misi →' }}
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Final Boss Card -->
                    <button
                        type="button"
                        @click="openScreen('quiz')"
                        :class="[
                            'w-full text-left rounded-2xl border p-5 transition cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-4',
                            localProgress.is_passed
                                ? 'bg-emerald-950/35 border-emerald-500/40 hover:border-emerald-400'
                                : 'bg-gradient-to-r from-slate-900 to-[#251b38] border-rose-500/30 hover:border-rose-400'
                        ]"
                    >
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-500/15 border border-rose-500/30 flex items-center justify-center shrink-0">
                                <svg class="w-7 h-7 text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2l3 5h5l-4 4 1.5 6L12 14l-5.5 3L8 11 4 7h5l3-5z" />
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-rose-500/20 text-rose-300 text-[10px] font-black uppercase">
                                        FINAL BOSS
                                    </span>
                                    <span v-if="localProgress.best_score !== null" class="text-xs font-bold text-amber-300">
                                        Skor Terbaik: {{ localProgress.best_score }}
                                    </span>
                                </div>
                                <h3 class="text-base sm:text-lg font-black text-white mt-0.5">
                                    Tantangan Boss Sirkuit (Evaluasi Akhir)
                                </h3>
                                <p class="text-xs text-slate-300">
                                    Uji ketangkasan logikamu untuk mengalahkan Boss dan meraih Rank S!
                                </p>
                            </div>
                        </div>
                        <span class="px-4 py-2.5 rounded-xl bg-rose-500 text-white text-xs font-black shrink-0 text-center">
                            {{ localProgress.is_passed ? 'Tantang Lagi →' : 'Lawan Boss →' }}
                        </span>
                    </button>
                </div>

                <!-- SCREEN 2: LAB SIRKUIT (SANDBOX) -->
                <div v-else-if="activeScreen === 'lab'">
                    <LogicGateLab
                        :explored-gates="localProgress.explored_gates"
                        @gate-explored="handleGateExplored"
                        @play-tone="playTone"
                        @start-missions="openScreen('missions', nextMissionIndex)"
                    />
                </div>

                <!-- SCREEN 3: MISI RANGKAIAN 1-4 -->
                <div v-else-if="activeScreen === 'missions'">
                    <LogicGateMissions
                        :initial-level="missionInitialLevel"
                        :completed-missions="localProgress.completed_missions"
                        @mission-completed="handleMissionCompleted"
                        @play-tone="playTone"
                        @go-quiz="openScreen('quiz')"
                    />
                </div>

                <!-- SCREEN 4: BOSS BATTLE (KUIS EVALUASI) -->
                <div v-else>
                    <ModuleQuizRunner
                        :module-slug="module.slug"
                        :passing-score="module.passing_score"
                        :questions-by-type="questionsByType"
                        :attempts="localAttempts"
                        @submitted="handleQuizSubmitted"
                        @play-tone="playTone"
                        @go-lab="openScreen('map')"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL: PERANGKAT AJAR RPP & DOCX -->
        <div
            v-if="showRppModal"
            class="fixed inset-0 z-[100] bg-slate-950/75 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showRppModal = false"
        >
            <div class="bg-white text-slate-900 rounded-t-2xl sm:rounded-2xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border border-slate-200">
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
            class="fixed inset-0 z-[100] bg-slate-950/75 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showMonitoringModal = false"
        >
            <div class="bg-white text-slate-900 rounded-t-2xl sm:rounded-2xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border border-slate-200">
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
