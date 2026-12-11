<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import LogicGateLab from '@/Components/Modules/LogicGateLab.vue';
import LogicGateMissions from '@/Components/Modules/LogicGateMissions.vue';
import ModuleQuizRunner from '@/Components/Modules/ModuleQuizRunner.vue';
import LogicMascot from '@/Components/Modules/LogicMascot.vue';
import { useGameAudio } from '@/composables/useGameAudio';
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

const activeScreen = ref('map'); // 'map' | 'lab' | 'missions' | 'quiz'
const missionInitialLevel = ref(0);
const showRppModal = ref(false);
const showMonitoringModal = ref(false);
const showRankModal = ref(false);
const showGuideModal = ref(false);

const {
    soundEnabled,
    audioUnlocked,
    toggleSound,
    setBgmTrack,
    playSfx,
    unlockAudio,
    attachAutoUnlock,
} = useGameAudio();

let detachUnlock = null;

onMounted(() => {
    detachUnlock = attachAutoUnlock();
    unlockAudio();
});

onUnmounted(() => {
    if (detachUnlock) detachUnlock();
});

watch(activeScreen, (screen) => {
    setBgmTrack(screen === 'quiz' ? 'boss' : 'adventure');
});

const localProgress = ref({
    explored_gates: [...(props.progress?.explored_gates || ['AND'])],
    completed_missions: [...(props.progress?.completed_missions || [])],
    best_score: props.progress?.best_score ?? null,
    is_passed: Boolean(props.progress?.is_passed),
});
const localAttempts = ref([...(props.attempts || [])]);

const totalXp = computed(() => {
    const labXp = localProgress.value.explored_gates.length * 20;
    const missionXp = localProgress.value.completed_missions.length * 100;
    const quizXp = Math.round(Number(localProgress.value.best_score || 0) * 2);
    return labXp + missionXp + quizXp;
});

const XP_LEVELS = [
    { level: 1, minXp: 0, title: 'Teknisi Pemula', perk: 'Akses Lab & Misi Dasar' },
    { level: 2, minXp: 100, title: 'Perakit Sirkuit', perk: 'Lencana Perakit Sirkuit' },
    { level: 3, minXp: 250, title: 'Ahli Logika', perk: 'Siap Menantang Boss Sirkuit' },
    { level: 4, minXp: 450, title: 'Master Digital', perk: 'Membuka Mahkota Emas Kibo' },
    { level: 5, minXp: 650, title: 'Legenda LogicLab', perk: 'Gelar Tertinggi Bengkel Sirkuit' },
];

const rankInfo = computed(() => {
    const xp = totalXp.value;
    let current = XP_LEVELS[0];
    let next = XP_LEVELS[1];
    for (let i = 0; i < XP_LEVELS.length; i++) {
        if (xp >= XP_LEVELS[i].minXp) {
            current = XP_LEVELS[i];
            next = XP_LEVELS[i + 1] || null;
        }
    }
    const pct = next
        ? Math.min(100, Math.round(((xp - current.minXp) / (next.minXp - current.minXp)) * 100))
        : 100;
    return { current, next, pct };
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

const kiboGreeting = computed(() => {
    const doneCount = localProgress.value.completed_missions.length;
    if (localProgress.value.is_passed) {
        return 'Hebat! Semua sirkuit menyala & Prof. Konslet sudah kalah!';
    }
    if (doneCount === 4) {
        return 'Semua misi beres! Saatnya Langkah 3: lawan Prof. Konslet!';
    }
    if (localProgress.value.explored_gates.length < 2) {
        return 'Hai! Mulai dari Langkah 1: coba nyalakan gerbang di Lab dulu!';
    }
    return `Mantap! Lanjut Langkah 2: selesaikan Stage ${nextMissionIndex.value + 1}!`;
});

const primaryCta = computed(() => {
    if (localProgress.value.explored_gates.length < 2) {
        return { label: 'LANGKAH 1: COBA LAB DULU ▶', action: () => openScreen('lab') };
    }
    if (localProgress.value.completed_missions.length < 4) {
        return {
            label: `LANGKAH 2: MAIN STAGE ${nextMissionIndex.value + 1} ▶`,
            action: () => openScreen('missions', nextMissionIndex.value),
        };
    }
    return {
        label: localProgress.value.is_passed ? 'ULANGI BOSS BATTLE ▶' : 'LANGKAH 3: LAWAN BOSS ▶',
        action: () => openScreen('quiz'),
    };
});

const stageCards = computed(() => [
    {
        id: 0,
        code: 'STAGE 1',
        title: 'Brankas Emas',
        tag: 'AND',
        color: 'emerald',
        icon: 'vault',
        done: localProgress.value.completed_missions.includes(0),
        isNext: nextMissionIndex.value === 0 && !localProgress.value.completed_missions.includes(0),
    },
    {
        id: 1,
        code: 'STAGE 2',
        title: 'Lampu Taman',
        tag: 'NOT',
        color: 'orange',
        icon: 'lamp',
        done: localProgress.value.completed_missions.includes(1),
        isNext: nextMissionIndex.value === 1 && !localProgress.value.completed_missions.includes(1),
    },
    {
        id: 2,
        code: 'STAGE 3',
        title: 'Menara Alarm',
        tag: 'OR + AND',
        color: 'rose',
        icon: 'alarm',
        done: localProgress.value.completed_missions.includes(2),
        isNext: nextMissionIndex.value === 2 && !localProgress.value.completed_missions.includes(2),
    },
    {
        id: 3,
        code: 'STAGE 4',
        title: 'Lampu Tangga',
        tag: 'XOR',
        color: 'amber',
        icon: 'stair',
        done: localProgress.value.completed_missions.includes(3),
        isNext: nextMissionIndex.value === 3 && !localProgress.value.completed_missions.includes(3),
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
    unlockAudio();
    playSfx('click');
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
        <div class="relative min-h-dvh bg-gradient-to-b from-[#DFF2FF] via-[#F2FAFF] to-[#E9F9F0] text-slate-800 flex flex-col overflow-x-clip">
            <!-- Soft Cartoon Sky Clouds Backdrop -->
            <div class="pointer-events-none fixed inset-x-0 top-14 z-0 overflow-hidden opacity-75" aria-hidden="true">
                <svg class="w-full h-36" viewBox="0 0 1200 140" preserveAspectRatio="none" fill="none">
                    <g class="cloud-slow">
                        <ellipse cx="140" cy="48" rx="52" ry="22" fill="#ffffff" />
                        <ellipse cx="170" cy="40" rx="36" ry="22" fill="#ffffff" />
                        <ellipse cx="115" cy="50" rx="30" ry="18" fill="#ffffff" />
                    </g>
                    <g class="cloud-med">
                        <ellipse cx="640" cy="34" rx="56" ry="20" fill="#ffffff" />
                        <ellipse cx="672" cy="28" rx="38" ry="20" fill="#ffffff" />
                    </g>
                    <g class="cloud-slow">
                        <ellipse cx="1040" cy="54" rx="48" ry="20" fill="#ffffff" />
                        <ellipse cx="1065" cy="44" rx="32" ry="18" fill="#ffffff" />
                    </g>
                </svg>
            </div>

            <!-- CHEERFUL TOP GAME HUD -->
            <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b-2 border-sky-200 shadow-xs">
                <div class="max-w-5xl mx-auto px-3 sm:px-5 h-14 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <Link
                            v-if="activeScreen === 'map'"
                            :href="route('bank_soal.index')"
                            @click="playSfx('click')"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 border-2 border-slate-200 border-b-4 active:border-b-2 active:translate-y-0.5 text-slate-700 text-xs font-extrabold transition shrink-0"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Keluar</span>
                        </Link>
                        <button
                            v-else
                            type="button"
                            @click="openScreen('map')"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-sky-100 hover:bg-sky-200 border-2 border-sky-300 border-b-4 active:border-b-2 active:translate-y-0.5 text-sky-800 text-xs font-extrabold transition shrink-0 cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Peta</span>
                        </button>

                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="hidden sm:flex w-7 h-7 rounded-xl bg-sky-500 text-white items-center justify-center font-black text-xs border-b-2 border-sky-700 shrink-0">
                                L
                            </span>
                            <span class="text-sm sm:text-base font-gamedisplay font-bold tracking-wide text-sky-900 truncate">
                                LOGICLAB
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="px-2.5 py-1 rounded-xl bg-amber-100 border-2 border-amber-300 text-amber-800 text-[11px] sm:text-xs font-black">
                            ★ {{ totalStars }}/15
                        </span>
                        <button
                            type="button"
                            @click="playSfx('click'); showRankModal = true"
                            class="px-2.5 py-1 rounded-xl bg-indigo-100 hover:bg-indigo-200 border-2 border-indigo-300 border-b-4 active:border-b-2 active:translate-y-0.5 text-indigo-800 text-[11px] sm:text-xs font-black cursor-pointer transition"
                            :title="`Pangkat: ${rankInfo.current.title} (Ketuk untuk detail XP)`"
                        >
                            Lv.{{ rankInfo.current.level }} • {{ totalXp }} XP
                        </button>

                        <!-- Unified Audio Toggle (Music + SFX) -->
                        <button
                            type="button"
                            @click="toggleSound"
                            :class="[
                                'px-2.5 py-1.5 rounded-xl border-2 border-b-4 active:border-b-2 active:translate-y-0.5 text-[11px] font-black flex items-center gap-1.5 transition cursor-pointer',
                                soundEnabled
                                    ? 'bg-emerald-100 border-emerald-400 text-emerald-800'
                                    : 'bg-slate-100 border-slate-300 text-slate-500'
                            ]"
                            :title="soundEnabled ? 'Matikan Musik & Efek Suara' : 'Nyalakan Musik & Efek Suara'"
                        >
                            <span v-if="soundEnabled" class="flex items-end gap-0.5 h-3">
                                <span class="w-0.5 bg-emerald-600 rounded-full eq-bar-1"></span>
                                <span class="w-0.5 bg-emerald-600 rounded-full eq-bar-2"></span>
                                <span class="w-0.5 bg-emerald-600 rounded-full eq-bar-3"></span>
                            </span>
                            <svg v-else class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zM23 9l-6 6M17 9l6 6" />
                            </svg>
                            <span class="hidden sm:inline">{{ soundEnabled ? 'Suara ON' : 'Suara OFF' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="playSfx('click'); showGuideModal = true"
                            class="px-2.5 py-1.5 rounded-xl bg-sky-100 hover:bg-sky-200 border-2 border-sky-300 border-b-4 active:border-b-2 active:translate-y-0.5 text-sky-900 text-[11px] font-black cursor-pointer"
                            title="Cara Bermain"
                        >
                            ? Cara Main
                        </button>
                        <button
                            type="button"
                            @click="playSfx('click'); showRppModal = true"
                            class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 border-2 border-slate-200 border-b-4 active:border-b-2 active:translate-y-0.5 text-slate-700 text-[11px] font-extrabold cursor-pointer"
                        >
                            RPP
                        </button>
                        <button
                            v-if="$page.props.auth.user.role === 'TUTOR' || $page.props.auth.user.role === 'ADMIN'"
                            type="button"
                            @click="playSfx('click'); showMonitoringModal = true"
                            class="px-2.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 border-2 border-amber-500 border-b-4 active:border-b-2 active:translate-y-0.5 text-slate-900 text-[11px] font-black cursor-pointer"
                        >
                            Siswa
                        </button>
                    </div>
                </div>
            </header>

            <!-- Friendly Sound Unlock Banner if browser blocked initial autoplay -->
            <div v-if="soundEnabled && !audioUnlocked" class="relative z-20 max-w-5xl w-full mx-auto px-3 sm:px-5 pt-3">
                <button
                    type="button"
                    @click="unlockAudio(); playSfx('win')"
                    class="w-full rounded-2xl bg-amber-300 hover:bg-amber-200 border-2 border-amber-500 border-b-4 active:border-b-2 active:translate-y-0.5 px-4 py-2 text-xs font-black text-slate-900 flex items-center justify-center gap-2 cursor-pointer transition shadow-sm"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.1-1.3 2-3 2s-3-.9-3-2 1.3-2 3-2 3 .9 3 2z" />
                    </svg>
                    <span>Ketuk di sini untuk mengaktifkan Musik & Efek Suara Game</span>
                </button>
            </div>

            <!-- MAIN GAME STAGE -->
            <div class="relative z-10 flex-1 max-w-5xl w-full mx-auto px-3 sm:px-5 py-4 sm:py-6 space-y-5">
                <!-- SCREEN 1: PETA PETUALANGAN LOGICLAB -->
                <div v-if="activeScreen === 'map'" class="space-y-5">
                    <!-- Sunny Workshop Welcome Card with Kibo Mascot -->
                    <div class="rounded-3xl bg-white border-2 border-sky-200 shadow-[0_6px_0_0_#BAE6FD] p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-6">
                            <div class="shrink-0 bg-sky-50 rounded-3xl border-2 border-sky-200 p-3">
                                <LogicMascot
                                    variant="kibo"
                                    :mood="localProgress.completed_missions.length === 4 ? 'happy' : 'idle'"
                                    :crowned="totalXp >= 450"
                                    size-class="w-24 h-24 sm:w-28 sm:h-28"
                                />
                            </div>

                            <div class="flex-1 text-center sm:text-left space-y-2.5">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-800 text-[11px] font-black uppercase tracking-wide">
                                    Bengkel Sirkuit • Informatika {{ module.grade_level }}
                                </div>
                                <h1 class="font-gamedisplay text-xl sm:text-2xl font-bold text-slate-900 leading-tight">
                                    {{ kiboGreeting }}
                                </h1>

                                <!-- 1 -> 2 -> 3 Clear Journey Strip -->
                                <div class="grid grid-cols-3 gap-2 pt-0.5 max-w-xl mx-auto sm:mx-0">
                                    <button
                                        type="button"
                                        @click="openScreen('lab')"
                                        :class="[
                                            'rounded-2xl border-2 px-2.5 py-2 text-left transition cursor-pointer',
                                            localProgress.explored_gates.length >= 2
                                                ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
                                                : 'bg-amber-50 border-amber-400 text-amber-950'
                                        ]"
                                    >
                                        <div class="text-[10px] font-black uppercase opacity-75">1. Lab</div>
                                        <div class="text-xs font-extrabold truncate">Kenali Gerbang</div>
                                        <div class="text-[10px] font-bold mt-0.5">{{ localProgress.explored_gates.length }}/5 dicoba</div>
                                    </button>
                                    <button
                                        type="button"
                                        @click="openScreen('missions', nextMissionIndex)"
                                        :class="[
                                            'rounded-2xl border-2 px-2.5 py-2 text-left transition cursor-pointer',
                                            localProgress.completed_missions.length === 4
                                                ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
                                                : 'bg-sky-50 border-sky-300 text-sky-950'
                                        ]"
                                    >
                                        <div class="text-[10px] font-black uppercase opacity-75">2. Misi</div>
                                        <div class="text-xs font-extrabold truncate">Rangkai Alat</div>
                                        <div class="text-[10px] font-bold mt-0.5">{{ localProgress.completed_missions.length }}/4 stage</div>
                                    </button>
                                    <button
                                        type="button"
                                        @click="openScreen('quiz')"
                                        :class="[
                                            'rounded-2xl border-2 px-2.5 py-2 text-left transition cursor-pointer',
                                            localProgress.is_passed
                                                ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
                                                : 'bg-rose-50 border-rose-300 text-rose-950'
                                        ]"
                                    >
                                        <div class="text-[10px] font-black uppercase opacity-75">3. Boss</div>
                                        <div class="text-xs font-extrabold truncate">Ujian Akhir</div>
                                        <div class="text-[10px] font-bold mt-0.5">{{ localProgress.best_score !== null ? `Skor ${localProgress.best_score}` : 'Belum uji' }}</div>
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5 pt-1">
                                    <button
                                        type="button"
                                        @click="primaryCta.action"
                                        class="font-gamedisplay px-5 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-2 border-emerald-600 border-b-4 active:border-b-2 active:translate-y-0.5 text-white text-xs sm:text-sm font-bold tracking-wide transition cursor-pointer shadow-sm"
                                    >
                                        {{ primaryCta.label }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="playSfx('click'); showGuideModal = true"
                                        class="font-gamedisplay px-4 py-3 rounded-2xl bg-sky-100 hover:bg-sky-200 border-2 border-sky-300 border-b-4 active:border-b-2 active:translate-y-0.5 text-sky-900 text-xs sm:text-sm font-bold transition cursor-pointer"
                                    >
                                        Cara Main (?)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 1: LAB UJI COBA CARD -->
                    <button
                        type="button"
                        @click="openScreen('lab')"
                        class="w-full text-left rounded-3xl bg-amber-50 hover:bg-amber-100/70 border-2 border-amber-300 border-b-4 active:border-b-2 active:translate-y-0.5 p-4 sm:p-5 transition cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-black uppercase">
                                    LANGKAH 1 • LATIHAN BEBAS
                                </span>
                                <span class="text-xs font-extrabold text-amber-800">
                                    {{ localProgress.explored_gates.length }}/5 Gerbang Dicoba
                                </span>
                            </div>
                            <h2 class="font-gamedisplay text-base sm:text-lg font-bold text-slate-900">
                                Lab Uji Coba (Kenali AND, OR, NOT, NAND, XOR)
                            </h2>
                            <p class="text-xs font-semibold text-slate-600">
                                Tempat latihan bebas: klik saklar 0/1 dan lihat langsung kapan lampu menyala sebelum masuk misi!
                            </p>
                        </div>
                        <span class="px-4 py-2.5 rounded-2xl bg-amber-400 text-slate-900 border-2 border-amber-600 border-b-4 text-xs font-black shrink-0 text-center">
                            Buka Lab ▶
                        </span>
                    </button>

                    <!-- STEP 2: MISI SIRKUIT (STAGE 1-4) -->
                    <div class="rounded-3xl bg-white/90 border-2 border-sky-200 shadow-[0_6px_0_0_#BAE6FD] p-4 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black uppercase mb-1">
                                    LANGKAH 2 • MISI RANGKAIAN ({{ localProgress.completed_missions.length }}/4)
                                </span>
                                <h2 class="font-gamedisplay text-base sm:text-lg font-bold text-slate-800">
                                    Main Stage 1 – 4: Rangkai Alat Nyata
                                </h2>
                                <p class="text-xs font-semibold text-slate-500">
                                    Pasang chip gerbang yang benar ke soket supaya brankas terbuka, lampu menyala, & alarm berbunyi.
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-700 text-[11px] font-extrabold">
                                Ketuk stage untuk mulai
                            </span>
                        </div>

                        <div class="relative">
                            <!-- Dashed Winding Connector behind cards (Desktop) -->
                            <svg class="hidden lg:block pointer-events-none absolute inset-x-10 top-1/2 -translate-y-1/2 h-16 w-[calc(100%-5rem)] z-0" viewBox="0 0 800 60" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M20 35 Q150 5 270 35 T520 35 T780 35" stroke="#93C5FD" stroke-width="6" stroke-dasharray="12 10" stroke-linecap="round" />
                            </svg>

                            <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                                <button
                                    v-for="st in stageCards"
                                    :key="st.id"
                                    type="button"
                                    @click="openScreen('missions', st.id)"
                                    :class="[
                                        'relative text-left rounded-2xl border-2 border-b-4 p-3.5 sm:p-4 transition cursor-pointer flex flex-col justify-between gap-3 min-h-[155px] active:translate-y-0.5 active:border-b-2 group',
                                        st.done
                                            ? 'bg-emerald-50 border-emerald-400 hover:bg-emerald-100/70'
                                            : st.isNext
                                                ? 'bg-amber-50 border-amber-400 ring-4 ring-amber-300/40 hover:bg-amber-100/60'
                                                : 'bg-white border-sky-200 hover:border-sky-400 hover:bg-sky-50/50'
                                    ]"
                                >
                                    <!-- Bouncing Play Marker on Next Stage -->
                                    <span
                                        v-if="st.isNext"
                                        class="absolute -top-3 right-3 px-2.5 py-0.5 rounded-full bg-amber-400 border-2 border-amber-600 text-slate-900 text-[10px] font-black animate-bounce shadow-xs"
                                    >
                                        MAIN!
                                    </span>

                                    <div class="flex items-center justify-between gap-1">
                                        <span :class="[
                                            'px-2 py-0.5 rounded-lg text-[10px] font-black',
                                            st.done ? 'bg-emerald-500 text-white' : 'bg-sky-100 text-sky-800'
                                        ]">
                                            {{ st.code }}
                                        </span>
                                        <span :class="['text-xs font-black tracking-widest', st.done ? 'text-amber-500' : 'text-slate-300']">
                                            ★★★
                                        </span>
                                    </div>

                                    <!-- Cute Illustrated Station Icon -->
                                    <div class="flex items-center justify-center py-1">
                                        <!-- Vault Icon -->
                                        <svg v-if="st.icon === 'vault'" class="w-12 h-12" viewBox="0 0 64 64" fill="none">
                                            <rect x="10" y="12" width="44" height="40" rx="8" fill="#FBBF24" stroke="#B45309" stroke-width="3.5" />
                                            <rect x="16" y="18" width="32" height="28" rx="4" fill="#FEF3C7" stroke="#D97706" stroke-width="2.5" />
                                            <circle cx="32" cy="32" r="8" fill="#F59E0B" stroke="#92400E" stroke-width="2.5" />
                                            <path d="M28 32h8M32 28v8" stroke="#FFFBEB" stroke-width="2.5" stroke-linecap="round" />
                                        </svg>
                                        <!-- Lamp Icon -->
                                        <svg v-else-if="st.icon === 'lamp'" class="w-12 h-12" viewBox="0 0 64 64" fill="none">
                                            <circle cx="32" cy="26" r="16" fill="#FDE047" stroke="#CA8A04" stroke-width="3.5" />
                                            <path d="M26 42h12l-2 10h-8l-2-10z" fill="#94A3B8" stroke="#475569" stroke-width="2.5" />
                                            <path d="M27 26q5-8 10 0" stroke="#B45309" stroke-width="2.5" stroke-linecap="round" fill="none" />
                                        </svg>
                                        <!-- Alarm Icon -->
                                        <svg v-else-if="st.icon === 'alarm'" class="w-12 h-12" viewBox="0 0 64 64" fill="none">
                                            <path d="M20 44V28a12 12 0 0124 0v16H20z" fill="#FB7185" stroke="#BE123C" stroke-width="3.5" />
                                            <rect x="14" y="44" width="36" height="8" rx="4" fill="#64748B" stroke="#334155" stroke-width="2.5" />
                                            <path d="M12 24l6 4M52 24l-6 4M32 8v6" stroke="#F43F5E" stroke-width="3" stroke-linecap="round" />
                                        </svg>
                                        <!-- Stair House Icon -->
                                        <svg v-else class="w-12 h-12" viewBox="0 0 64 64" fill="none">
                                            <path d="M12 48h14V36h14V24h14v24H12z" fill="#38BDF8" stroke="#0369A1" stroke-width="3.5" stroke-linejoin="round" />
                                            <circle cx="32" cy="14" r="6" fill="#FACC15" stroke="#CA8A04" stroke-width="2.5" />
                                        </svg>
                                    </div>

                                    <div>
                                        <div class="font-gamedisplay text-sm sm:text-base font-bold text-slate-900 group-hover:text-sky-700 transition">
                                            {{ st.title }}
                                        </div>
                                        <div class="text-[11px] font-bold text-slate-500">
                                            Chip: {{ st.tag }}
                                        </div>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Playful Boss Battle Banner -->
                    <button
                        type="button"
                        @click="openScreen('quiz')"
                        class="w-full text-left rounded-3xl bg-gradient-to-r from-rose-500 via-orange-500 to-amber-500 border-2 border-rose-700 border-b-4 active:border-b-2 active:translate-y-0.5 p-4 sm:p-5 transition cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md"
                    >
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl bg-white border-2 border-rose-200 flex items-center justify-center shrink-0 p-1">
                                <LogicMascot variant="boss" mood="idle" size-class="w-14 h-14" />
                            </div>
                            <div class="text-white">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-white text-rose-600 text-[10px] font-black uppercase">
                                        LANGKAH 3 • UJIAN AKHIR (BOSS BATTLE)
                                    </span>
                                    <span v-if="localProgress.best_score !== null" class="px-2.5 py-0.5 rounded-full bg-black/20 text-amber-100 text-[11px] font-black">
                                        Skor Terbaik: {{ localProgress.best_score }}
                                    </span>
                                </div>
                                <h3 class="font-gamedisplay text-base sm:text-lg font-bold mt-1">
                                    Tantang Prof. Konslet di Kastil Boss!
                                </h3>
                                <p class="text-xs text-rose-50 font-semibold">
                                    Evaluasi akhir berbentuk duel soal logika untuk mengunci kelulusan modul (Target Skor {{ module.passing_score }}+).
                                </p>
                            </div>
                        </div>
                        <span class="px-5 py-3 rounded-2xl bg-white text-rose-600 border-b-4 border-rose-200 text-xs sm:text-sm font-black shrink-0 text-center">
                            {{ localProgress.is_passed ? 'Tantang Lagi ▶' : 'Lawan Boss ▶' }}
                        </span>
                    </button>
                </div>

                <!-- SCREEN 2: LAB SIRKUIT CERIA -->
                <div v-else-if="activeScreen === 'lab'">
                    <LogicGateLab
                        :explored-gates="localProgress.explored_gates"
                        @gate-explored="handleGateExplored"
                        @play-tone="playSfx"
                        @start-missions="openScreen('missions', nextMissionIndex)"
                    />
                </div>

                <!-- SCREEN 3: MISI RANGKAIAN -->
                <div v-else-if="activeScreen === 'missions'">
                    <LogicGateMissions
                        :initial-level="missionInitialLevel"
                        :completed-missions="localProgress.completed_missions"
                        @mission-completed="handleMissionCompleted"
                        @play-tone="playSfx"
                        @go-quiz="openScreen('quiz')"
                    />
                </div>

                <!-- SCREEN 4: BOSS BATTLE -->
                <div v-else>
                    <ModuleQuizRunner
                        :module-slug="module.slug"
                        :passing-score="module.passing_score"
                        :questions-by-type="questionsByType"
                        :attempts="localAttempts"
                        @submitted="handleQuizSubmitted"
                        @play-tone="playSfx"
                        @go-lab="openScreen('map')"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL: CARA BERMAIN LOGICLAB -->
        <div
            v-if="showGuideModal"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showGuideModal = false"
        >
            <div class="bg-white text-slate-900 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-lg w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border-2 border-sky-200">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black uppercase">
                            Panduan Singkat
                        </span>
                        <h2 class="font-gamedisplay text-lg font-bold text-slate-900 mt-1">Alur Main LogicLab (3 Langkah)</h2>
                    </div>
                    <button
                        type="button"
                        @click="showGuideModal = false"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-extrabold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="rounded-2xl bg-amber-50 border-2 border-amber-200 p-3.5 space-y-1">
                        <div class="font-gamedisplay text-sm font-bold text-amber-900">1. Lab Uji Coba (Tempat Latihan Bebas)</div>
                        <p class="text-slate-700 font-semibold">
                            Pilih 5 jenis gerbang (AND, OR, NOT, NAND, XOR) lalu tekan saklar 0/1. Di sini kamu bisa mencoba bebas tanpa takut salah agar paham cara kerja masing-masing gerbang (+20 XP tiap gerbang).
                        </p>
                    </div>
                    <div class="rounded-2xl bg-sky-50 border-2 border-sky-200 p-3.5 space-y-1">
                        <div class="font-gamedisplay text-sm font-bold text-sky-900">2. Main Stage 1 – 4 (Misi Rangkaian)</div>
                        <p class="text-slate-700 font-semibold">
                            Ini permainan utamanya! Seret atau ketuk chip gerbang yang tepat ke soket papan sirkuit, lalu tekan <strong>UJI SIRKUIT</strong> untuk membuka Brankas, menyalakan Lampu, membunyikan Alarm, dan mengatur Lampu Tangga (+100 XP & ★★★ tiap stage).
                        </p>
                    </div>
                    <div class="rounded-2xl bg-rose-50 border-2 border-rose-200 p-3.5 space-y-1">
                        <div class="font-gamedisplay text-sm font-bold text-rose-900">3. Boss Battle (Ujian Akhir)</div>
                        <p class="text-slate-700 font-semibold">
                            Setelah siap, masuk ke Kastil Boss melawan Prof. Konslet. Jawab soal pilihan ganda & biner 0/1 untuk menguras HP Boss dan menuntaskan modul (target skor {{ module.passing_score }}+).
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="showGuideModal = false; primaryCta.action()"
                    class="w-full font-gamedisplay py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 border-2 border-emerald-700 border-b-4 active:border-b-2 active:translate-y-0.5 text-white text-sm font-bold cursor-pointer"
                >
                    Siap Main Sekarang! ▶
                </button>
            </div>
        </div>

        <!-- MODAL: KARTU PANGKAT & FUNGSI XP -->
        <div
            v-if="showRankModal"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showRankModal = false"
        >
            <div class="bg-white text-slate-900 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-lg w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border-2 border-indigo-200">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <LogicMascot variant="kibo" :mood="totalXp >= 450 ? 'happy' : 'idle'" :crowned="totalXp >= 450" size-class="w-14 h-14 shrink-0" />
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-black uppercase">
                                Level {{ rankInfo.current.level }} • {{ totalXp }} XP
                            </span>
                            <h2 class="text-base sm:text-lg font-black text-slate-900 mt-1">{{ rankInfo.current.title }}</h2>
                            <p class="text-xs font-bold text-slate-500">
                                {{ rankInfo.next ? `${rankInfo.next.minXp - totalXp} XP lagi menuju ${rankInfo.next.title}` : 'Pangkat Tertinggi Tercapai!' }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showRankModal = false"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-extrabold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <!-- XP Progress Bar -->
                <div class="w-full h-3.5 rounded-full bg-indigo-100 border border-indigo-200 overflow-hidden p-0.5">
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-sky-400 transition-all duration-300"
                        :style="{ width: `${rankInfo.pct}%` }"
                    ></div>
                </div>

                <!-- Sources of XP -->
                <div class="rounded-2xl bg-sky-50 border border-sky-200 p-3 text-xs space-y-1">
                    <div class="font-black text-sky-900 uppercase text-[11px]">Cara Mengumpulkan XP</div>
                    <div class="flex justify-between font-bold text-slate-700">
                        <span>Eksplorasi Lab ({{ localProgress.explored_gates.length }}/5)</span>
                        <span class="text-indigo-700">+{{ localProgress.explored_gates.length * 20 }} XP</span>
                    </div>
                    <div class="flex justify-between font-bold text-slate-700">
                        <span>Selesaikan Misi ({{ localProgress.completed_missions.length }}/4)</span>
                        <span class="text-indigo-700">+{{ localProgress.completed_missions.length * 100 }} XP</span>
                    </div>
                    <div class="flex justify-between font-bold text-slate-700">
                        <span>Skor Boss Battle ({{ localProgress.best_score ?? 0 }})</span>
                        <span class="text-indigo-700">+{{ Math.round(Number(localProgress.best_score || 0) * 2) }} XP</span>
                    </div>
                </div>

                <!-- Level Milestones & Unlocks -->
                <div class="space-y-2">
                    <div class="text-[11px] font-black uppercase text-slate-500">Daftar Pangkat & Hadiah XP</div>
                    <div
                        v-for="lv in XP_LEVELS"
                        :key="lv.level"
                        :class="[
                            'rounded-2xl border-2 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs',
                            totalXp >= lv.minXp ? 'bg-emerald-50 border-emerald-300 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-500'
                        ]"
                    >
                        <div>
                            <div class="font-black">Lv.{{ lv.level }} {{ lv.title }} ({{ lv.minXp }} XP)</div>
                            <div class="text-[11px] font-semibold opacity-85">{{ lv.perk }}</div>
                        </div>
                        <span class="font-black text-[11px]">
                            {{ totalXp >= lv.minXp ? 'TERBUKA' : 'TERKUNCI' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: PERANGKAT AJAR RPP & DOCX -->
        <div
            v-if="showRppModal"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
            @click.self="showRppModal = false"
        >
            <div class="bg-white text-slate-900 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border-2 border-sky-200">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-black uppercase tracking-wider text-sky-700">
                            Perangkat Ajar ({{ module.grade_level }})
                        </span>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 mt-0.5">{{ module.title }}</h2>
                    </div>
                    <button
                        type="button"
                        @click="showRppModal = false"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-extrabold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('modules.rpp', module.slug)"
                        class="px-4 py-2 rounded-xl border-2 border-slate-200 bg-white text-slate-700 text-xs font-extrabold hover:bg-slate-50"
                    >
                        Pratinjau Cetak / PDF
                    </Link>
                    <a
                        :href="route('modules.rpp.docx', module.slug)"
                        class="px-4 py-2 rounded-xl bg-sky-600 text-white border-b-4 border-sky-800 text-xs font-extrabold hover:bg-sky-500"
                    >
                        Unduh Modul Lengkap (.DOCX)
                    </a>
                </div>

                <div class="space-y-2 border-t border-slate-100 pt-3">
                    <h3 class="text-xs font-black uppercase text-slate-700">Tujuan Pembelajaran (ABCD)</h3>
                    <div
                        v-for="obj in module.objectives"
                        :key="obj.code"
                        class="rounded-2xl bg-sky-50 border border-sky-200 p-3 text-xs text-slate-700"
                    >
                        <strong class="text-sky-800">{{ obj.code }} ({{ obj.level }}):</strong>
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
            <div class="bg-white text-slate-900 rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl border-2 border-sky-200">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-black text-slate-900">Pantauan Capaian Siswa</h2>
                    <button
                        type="button"
                        @click="showMonitoringModal = false"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-extrabold hover:bg-slate-200 cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>

                <div v-if="studentSummaries.length === 0" class="rounded-2xl bg-slate-50 border border-slate-200 p-5 text-center text-xs text-slate-600">
                    Belum ada siswa yang mengakses modul ini.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-sky-50 text-slate-600 border-b border-sky-200">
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

<style scoped>
.cloud-slow {
    animation: driftSlow 34s linear infinite;
}

.cloud-med {
    animation: driftSlow 24s linear infinite reverse;
}

@keyframes driftSlow {
    0%, 100% {
        transform: translateX(0px);
    }
    50% {
        transform: translateX(28px);
    }
}

.eq-bar-1 {
    height: 100%;
    animation: eqDance 0.55s ease-in-out infinite alternate;
}

.eq-bar-2 {
    height: 60%;
    animation: eqDance 0.42s ease-in-out 0.15s infinite alternate;
}

.eq-bar-3 {
    height: 85%;
    animation: eqDance 0.5s ease-in-out 0.25s infinite alternate;
}

@keyframes eqDance {
    0% {
        transform: scaleY(0.35);
    }
    100% {
        transform: scaleY(1);
    }
}
</style>
