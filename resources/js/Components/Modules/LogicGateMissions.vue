<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';

const props = defineProps({
    initialLevel: {
        type: Number,
        default: 0,
    },
    completedMissions: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['mission-completed', 'play-tone', 'go-quiz']);

const evalGate = (gate, a, b = 0) => {
    switch (gate) {
        case 'AND':
            return a & b;
        case 'OR':
            return a | b;
        case 'NOT':
            return a === 1 ? 0 : 1;
        case 'NAND':
            return (a & b) === 1 ? 0 : 1;
        case 'XOR':
            return a ^ b;
        default:
            return 0;
    }
};

const MISSIONS = [
    {
        id: 0,
        code: 'M1',
        name: 'Brankas',
        objectType: 'vault',
        goalText: 'Buka brankas: Kartu (A) DAN PIN (B) harus ON.',
        slots: [{ id: 'G1', xPct: 48.2, yPct: 50, label: 'G1' }],
        tray: ['AND', 'OR', 'XOR', 'NAND'],
        diagramType: 'single2in',
        inputsCount: 2,
        validate: (slots) => slots.G1 === 'AND',
        hint: 'Gunakan gerbang perkalian logika (AND).',
    },
    {
        id: 1,
        code: 'M2',
        name: 'Lampu',
        objectType: 'lamp',
        goalText: 'Nyalakan lampu otomatis saat sensor gelap (A = 0).',
        slots: [{ id: 'G1', xPct: 48.2, yPct: 50, label: 'G1' }],
        tray: ['NOT', 'AND', 'OR', 'XOR'],
        diagramType: 'single1in',
        inputsCount: 1,
        validate: (slots) => slots.G1 === 'NOT',
        hint: 'Gunakan pembalik sinyal (NOT).',
    },
    {
        id: 2,
        code: 'M3',
        name: 'Alarm',
        objectType: 'alarm',
        goalText: 'Alarm aktif jika (A ATAU B) ditekan DAN Master (C) ON.',
        slots: [
            { id: 'G1', xPct: 39.3, yPct: 41.5, label: 'G1' },
            { id: 'G2', xPct: 67.0, yPct: 51.5, label: 'G2' },
        ],
        tray: ['AND', 'OR', 'NOT', 'XOR'],
        diagramType: 'cascade2',
        inputsCount: 3,
        validate: (slots) => slots.G1 === 'OR' && slots.G2 === 'AND',
        hint: 'G1 = OR untuk tombol A/B, G2 = AND dengan Master C.',
    },
    {
        id: 3,
        code: 'M4',
        name: 'Tangga',
        objectType: 'stair',
        goalText: 'Lampu tangga menyala hanya jika Saklar A ≠ Saklar B.',
        slots: [{ id: 'G1', xPct: 48.2, yPct: 50, label: 'G1' }],
        tray: ['AND', 'OR', 'NAND', 'XOR'],
        diagramType: 'single2in',
        inputsCount: 2,
        validate: (slots) => slots.G1 === 'XOR',
        hint: 'Gerbang yang aktif saat input berbeda adalah XOR.',
    },
];

const currentLevel = ref(props.initialLevel || 0);
const slotValues = ref({});
const selectedChip = ref(null);
const liveInputs = ref(currentLevel.value === 1 ? { A: 0, B: 0, C: 1 } : { A: 1, B: 1, C: 1 });
const verifyStatus = ref(null); // null | 'testing' | 'success' | 'error'
const feedbackMessage = ref('');
const testStepText = ref('');
const shakeBoard = ref(false);

const dragState = ref({
    active: false,
    gate: null,
    x: 0,
    y: 0,
    hoverSlotId: null,
});

watch(
    () => props.initialLevel,
    (val) => {
        if (typeof val === 'number' && val >= 0 && val < MISSIONS.length) {
            selectLevel(val);
        }
    }
);

const mission = computed(() => MISSIONS[currentLevel.value]);

const liveSignal = computed(() => {
    const { A, B, C } = liveInputs.value;
    const g1 = slotValues.value.G1;
    const g2 = slotValues.value.G2;

    if (mission.value.diagramType === 'single1in') {
        const y = g1 ? evalGate(g1, A) : 0;
        return { g1Out: y, y };
    }
    if (mission.value.diagramType === 'cascade2') {
        const g1Out = g1 ? evalGate(g1, A, B) : 0;
        const y = g1 && g2 ? evalGate(g2, g1Out, C) : 0;
        return { g1Out, y };
    }
    const y = g1 ? evalGate(g1, A, B) : 0;
    return { g1Out: y, y };
});

const toggleLiveInput = (key) => {
    if (verifyStatus.value === 'testing') return;
    emit('play-tone', 'click');
    liveInputs.value = {
        ...liveInputs.value,
        [key]: liveInputs.value[key] === 1 ? 0 : 1,
    };
};

const selectLevel = (idx) => {
    emit('play-tone', 'click');
    currentLevel.value = idx;
    slotValues.value = {};
    selectedChip.value = null;
    verifyStatus.value = null;
    feedbackMessage.value = '';
    testStepText.value = '';
    shakeBoard.value = false;
    liveInputs.value = idx === 1 ? { A: 0, B: 0, C: 1 } : { A: 1, B: 1, C: 1 };
};

const resetSlots = () => {
    emit('play-tone', 'click');
    slotValues.value = {};
    selectedChip.value = null;
    verifyStatus.value = null;
    feedbackMessage.value = '';
    testStepText.value = '';
    shakeBoard.value = false;
};

const assignGate = (slotId, gate) => {
    emit('play-tone', 'click');
    slotValues.value = { ...slotValues.value, [slotId]: gate };
    verifyStatus.value = null;
    feedbackMessage.value = '';
    shakeBoard.value = false;
};

const clearSlot = (slotId) => {
    if (!slotValues.value[slotId]) return;
    emit('play-tone', 'click');
    const copy = { ...slotValues.value };
    delete copy[slotId];
    slotValues.value = copy;
    verifyStatus.value = null;
    feedbackMessage.value = '';
};

const onSocketTap = (slotId) => {
    if (selectedChip.value) {
        assignGate(slotId, selectedChip.value);
        selectedChip.value = null;
    } else if (slotValues.value[slotId]) {
        clearSlot(slotId);
    }
};

const findSlotUnderPointer = (clientX, clientY) => {
    const els = document.querySelectorAll('[data-circuit-socket]');
    for (const el of els) {
        const rect = el.getBoundingClientRect();
        if (clientX >= rect.left - 10 && clientX <= rect.right + 10 && clientY >= rect.top - 10 && clientY <= rect.bottom + 10) {
            return el.getAttribute('data-circuit-socket');
        }
    }
    return null;
};

let startPos = { x: 0, y: 0 };
let didMove = false;

const onChipPointerDown = (event, gate) => {
    if (event.button && event.button !== 0) return;
    event.preventDefault();
    startPos = { x: event.clientX, y: event.clientY };
    didMove = false;

    dragState.value = {
        active: true,
        gate,
        x: event.clientX,
        y: event.clientY,
        hoverSlotId: null,
    };

    window.addEventListener('pointermove', onWindowPointerMove);
    window.addEventListener('pointerup', onWindowPointerUp);
    window.addEventListener('pointercancel', onWindowPointerUp);
};

const onWindowPointerMove = (event) => {
    if (!dragState.value.active) return;
    const dx = Math.abs(event.clientX - startPos.x);
    const dy = Math.abs(event.clientY - startPos.y);
    if (dx > 6 || dy > 6) didMove = true;

    dragState.value.x = event.clientX;
    dragState.value.y = event.clientY;
    dragState.value.hoverSlotId = findSlotUnderPointer(event.clientX, event.clientY);
};

const onWindowPointerUp = (event) => {
    window.removeEventListener('pointermove', onWindowPointerMove);
    window.removeEventListener('pointerup', onWindowPointerUp);
    window.removeEventListener('pointercancel', onWindowPointerUp);

    if (!dragState.value.active) return;
    const gate = dragState.value.gate;
    const droppedSlot = findSlotUnderPointer(event.clientX, event.clientY);

    dragState.value = { active: false, gate: null, x: 0, y: 0, hoverSlotId: null };

    if (droppedSlot && didMove) {
        assignGate(droppedSlot, gate);
        selectedChip.value = null;
    } else if (!didMove) {
        emit('play-tone', 'click');
        selectedChip.value = selectedChip.value === gate ? null : gate;
    }
};

let testTimers = [];
const clearTestTimers = () => {
    testTimers.forEach((t) => clearTimeout(t));
    testTimers = [];
};

const triggerShake = () => {
    shakeBoard.value = false;
    requestAnimationFrame(() => {
        shakeBoard.value = true;
        setTimeout(() => {
            shakeBoard.value = false;
        }, 450);
    });
};

const verifyMission = () => {
    clearTestTimers();
    const allFilled = mission.value.slots.every((s) => Boolean(slotValues.value[s.id]));
    if (!allFilled) {
        emit('play-tone', 'error');
        verifyStatus.value = 'error';
        feedbackMessage.value = 'Pasang gerbang ke semua soket kosong di papan.';
        triggerShake();
        return;
    }

    verifyStatus.value = 'testing';
    feedbackMessage.value = '';
    const sampleCombos =
        mission.value.inputsCount === 1
            ? [
                  { A: 0, B: 0, C: 1 },
                  { A: 1, B: 0, C: 1 },
              ]
            : mission.value.inputsCount === 3
                ? [
                      { A: 0, B: 0, C: 1 },
                      { A: 1, B: 0, C: 0 },
                      { A: 1, B: 0, C: 1 },
                  ]
                : [
                      { A: 0, B: 1, C: 1 },
                      { A: 1, B: 0, C: 1 },
                      { A: 1, B: 1, C: 1 },
                  ];

    sampleCombos.forEach((combo, idx) => {
        const t = setTimeout(() => {
            liveInputs.value = { ...combo };
            testStepText.value = `Uji ${idx + 1}/${sampleCombos.length}`;
        }, idx * 240);
        testTimers.push(t);
    });

    const finalTimer = setTimeout(() => {
        testStepText.value = '';
        if (mission.value.validate(slotValues.value)) {
            emit('play-tone', 'success');
            verifyStatus.value = 'success';
            if (mission.value.id === 1) {
                liveInputs.value = { A: 0, B: 0, C: 1 };
            } else if (mission.value.id === 3) {
                liveInputs.value = { A: 1, B: 0, C: 1 };
            } else {
                liveInputs.value = { A: 1, B: 1, C: 1 };
            }
            feedbackMessage.value = 'STAGE CLEAR! +100 XP • ★★★';
            emit('mission-completed', currentLevel.value);
        } else {
            emit('play-tone', 'error');
            verifyStatus.value = 'error';
            feedbackMessage.value = `Belum tepat! ${mission.value.hint}`;
            triggerShake();
        }
    }, sampleCombos.length * 240 + 110);
    testTimers.push(finalTimer);
};

const nextMission = () => {
    if (currentLevel.value < MISSIONS.length - 1) {
        selectLevel(currentLevel.value + 1);
    } else {
        emit('go-quiz');
    }
};

onUnmounted(() => {
    clearTestTimers();
    window.removeEventListener('pointermove', onWindowPointerMove);
    window.removeEventListener('pointerup', onWindowPointerUp);
    window.removeEventListener('pointercancel', onWindowPointerUp);
});
</script>

<template>
    <div class="space-y-3.5 select-none">
        <!-- Dark Stage Switcher -->
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="(item, idx) in MISSIONS"
                    :key="item.id"
                    type="button"
                    @click="selectLevel(idx)"
                    :class="[
                        'px-3 py-2 rounded-xl text-xs font-extrabold border transition cursor-pointer flex items-center gap-1.5 min-h-[38px]',
                        currentLevel === idx
                            ? 'bg-sky-500 text-slate-950 border-sky-400 shadow-sm'
                            : completedMissions.includes(idx)
                                ? 'bg-emerald-950/60 text-emerald-300 border-emerald-500/40'
                                : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                    ]"
                >
                    <span>{{ item.code }}</span>
                    <span
                        v-if="completedMissions.includes(idx)"
                        :class="['text-[10px]', currentLevel === idx ? 'text-slate-950' : 'text-amber-300']"
                    >★</span>
                </button>
            </div>

            <button
                type="button"
                @click="resetSlots"
                class="px-3 py-2 rounded-xl border border-slate-700 bg-slate-900 text-slate-300 text-xs font-bold hover:bg-slate-800 cursor-pointer min-h-[38px]"
            >
                Reset
            </button>
        </div>

        <!-- Main Game Arena -->
        <div :class="[
            'rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 space-y-3.5 shadow-2xl',
            { 'animate-shake': shakeBoard }
        ]">
            <!-- Short Punchy Mission Prompt -->
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-sky-500/15 text-sky-300 text-[11px] font-black border border-sky-500/30">
                        STAGE {{ currentLevel + 1 }}
                    </span>
                    <p class="text-xs sm:text-sm font-extrabold text-white">{{ mission.goalText }}</p>
                </div>
                <span v-if="testStepText" class="text-xs font-black text-amber-300 animate-pulse">
                    {{ testStepText }}
                </span>
            </div>

            <!-- Interactive Direct-on-Canvas Circuit Board -->
            <div class="relative w-full rounded-xl bg-slate-950 border border-slate-800 overflow-hidden">
                <svg viewBox="0 0 560 220" class="w-full h-auto block" aria-label="Papan Misi Sirkuit">
                    <defs>
                        <pattern id="missionGrid" width="24" height="24" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="1" fill="#1e293b" />
                        </pattern>
                    </defs>
                    <rect width="560" height="220" fill="url(#missionGrid)" />

                    <!-- Single 1-Input Layout -->
                    <template v-if="mission.diagramType === 'single1in'">
                        <path d="M 110 110 L 230 110" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 310 110 L 430 110" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect
                                x="16" y="82" width="96" height="56" rx="12"
                                :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="64" y="103" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">SENSOR A</text>
                            <text x="64" y="124" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.A === 1 ? '1 • TERANG' : '0 • GELAP' }}
                            </text>
                        </g>
                    </template>

                    <!-- Cascade 2-Gate Layout -->
                    <template v-else-if="mission.diagramType === 'cascade2'">
                        <path d="M 104 54 L 178 54 L 178 86 L 190 86" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 104 114 L 178 114 L 178 98 L 190 98" :class="['m-wire', { 'is-high': liveInputs.B === 1 }]" />
                        <path d="M 250 92 L 335 92 L 335 106 L 344 106" :class="['m-wire', { 'is-high': liveSignal.g1Out === 1 }]" />
                        <path d="M 104 174 L 315 174 L 315 122 L 344 122" :class="['m-wire', { 'is-high': liveInputs.C === 1 }]" />
                        <path d="M 405 114 L 446 114" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect x="14" y="32" width="92" height="44" rx="10" :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'" :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'" stroke-width="2.5" />
                            <text x="60" y="50" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">LT 1 (A)</text>
                            <text x="60" y="67" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">{{ liveInputs.A }}</text>
                        </g>
                        <g class="cursor-pointer" @click="toggleLiveInput('B')">
                            <rect x="14" y="92" width="92" height="44" rx="10" :fill="liveInputs.B === 1 ? '#064e3b' : '#1e293b'" :stroke="liveInputs.B === 1 ? '#10b981' : '#475569'" stroke-width="2.5" />
                            <text x="60" y="110" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">LT 2 (B)</text>
                            <text x="60" y="127" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.B === 1 ? '#34d399' : '#e2e8f0'">{{ liveInputs.B }}</text>
                        </g>
                        <g class="cursor-pointer" @click="toggleLiveInput('C')">
                            <rect x="14" y="152" width="92" height="44" rx="10" :fill="liveInputs.C === 1 ? '#064e3b' : '#1e293b'" :stroke="liveInputs.C === 1 ? '#10b981' : '#475569'" stroke-width="2.5" />
                            <text x="60" y="170" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">MASTER (C)</text>
                            <text x="60" y="187" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.C === 1 ? '#34d399' : '#e2e8f0'">{{ liveInputs.C }}</text>
                        </g>
                    </template>

                    <!-- Single 2-Input Layout -->
                    <template v-else>
                        <path d="M 110 70 L 230 70" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 110 150 L 230 150" :class="['m-wire', { 'is-high': liveInputs.B === 1 }]" />
                        <path d="M 310 110 L 430 110" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect x="16" y="42" width="96" height="56" rx="12" :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'" :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'" stroke-width="2.5" />
                            <text x="64" y="63" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">
                                {{ mission.id === 0 ? 'KARTU (A)' : 'BAWAH (A)' }}
                            </text>
                            <text x="64" y="85" text-anchor="middle" font-size="15" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.A === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>
                        <g class="cursor-pointer" @click="toggleLiveInput('B')">
                            <rect x="16" y="122" width="96" height="56" rx="12" :fill="liveInputs.B === 1 ? '#064e3b' : '#1e293b'" :stroke="liveInputs.B === 1 ? '#10b981' : '#475569'" stroke-width="2.5" />
                            <text x="64" y="143" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">
                                {{ mission.id === 0 ? 'PIN (B)' : 'ATAS (B)' }}
                            </text>
                            <text x="64" y="165" text-anchor="middle" font-size="15" font-weight="800" :fill="liveInputs.B === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.B === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>
                    </template>

                    <!-- Animated Target Objects -->
                    <!-- 1. Mechanical Sliding Vault Door -->
                    <g v-if="mission.objectType === 'vault'" transform="translate(432, 50)">
                        <rect x="0" y="0" width="112" height="118" rx="14" fill="#0f172a" :stroke="liveSignal.y === 1 ? '#10b981' : '#475569'" stroke-width="3" />
                        <!-- Inner Vault Core (Visible when door slides open!) -->
                        <circle cx="56" cy="48" r="24" :fill="liveSignal.y === 1 ? '#065f46' : '#1e293b'" />
                        <path v-if="liveSignal.y === 1" d="M 45 48 L 53 56 L 69 40" fill="none" stroke="#34d399" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                        <!-- Sliding Steel Door -->
                        <g :style="{ transform: liveSignal.y === 1 ? 'translateY(-38px) scaleY(0.35)' : 'translateY(0px) scaleY(1)', transformOrigin: '56px 14px', transition: 'transform 0.35s cubic-bezier(0.22, 1, 0.36, 1)' }">
                            <rect x="14" y="14" width="84" height="68" rx="10" fill="#1e293b" stroke="#64748b" stroke-width="2.5" />
                            <circle cx="56" cy="48" r="16" fill="#0f172a" stroke="#94a3b8" stroke-width="2.5" />
                            <line x1="46" y1="48" x2="66" y2="48" stroke="#94a3b8" stroke-width="3" stroke-linecap="round" />
                            <line x1="56" y1="38" x2="56" y2="58" stroke="#94a3b8" stroke-width="3" stroke-linecap="round" />
                        </g>
                        <text x="56" y="102" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#34d399' : '#94a3b8'">
                            {{ liveSignal.y === 1 ? 'TERBUKA!' : 'TERKUNCI' }}
                        </text>
                    </g>

                    <!-- 2. Radiant Lamp / Stair Light -->
                    <g v-else-if="mission.objectType === 'lamp' || mission.objectType === 'stair'" transform="translate(432, 50)">
                        <polygon v-if="liveSignal.y === 1" points="56,42 10,115 102,115" fill="rgba(250, 204, 21, 0.22)" />
                        <circle cx="56" cy="48" r="44" :fill="liveSignal.y === 1 ? 'rgba(250, 204, 21, 0.25)' : 'transparent'" />
                        <rect x="0" y="0" width="112" height="118" rx="14" :fill="liveSignal.y === 1 ? 'rgba(66, 32, 6, 0.65)' : '#0f172a'" :stroke="liveSignal.y === 1 ? '#facc15' : '#475569'" stroke-width="3" />
                        <circle cx="56" cy="46" r="22" :fill="liveSignal.y === 1 ? '#facc15' : '#1e293b'" :stroke="liveSignal.y === 1 ? '#fef08a' : '#64748b'" stroke-width="2.5" />
                        <path d="M 48 46 Q 56 36 64 46" fill="none" :stroke="liveSignal.y === 1 ? '#713f12' : '#475569'" stroke-width="2.5" stroke-linecap="round" />
                        <text x="56" y="102" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#fde047' : '#94a3b8'">
                            {{ liveSignal.y === 1 ? 'MENYALA!' : 'PADAM' }}
                        </text>
                    </g>

                    <!-- 3. Pulsing Emergency Alarm -->
                    <g v-else transform="translate(446, 54)">
                        <circle v-if="liveSignal.y === 1" cx="48" cy="46" r="42" fill="rgba(244, 63, 94, 0.28)" class="animate-ping" />
                        <rect x="0" y="0" width="98" height="112" rx="14" :fill="liveSignal.y === 1 ? '#4c0519' : '#0f172a'" :stroke="liveSignal.y === 1 ? '#fb7185' : '#475569'" stroke-width="3" />
                        <path d="M 32 62 L 32 42 A 16 16 0 0 1 64 42 L 64 62 Z" :fill="liveSignal.y === 1 ? '#f43f5e' : '#1e293b'" :stroke="liveSignal.y === 1 ? '#fda4af' : '#64748b'" stroke-width="2.5" />
                        <rect x="26" y="62" width="44" height="8" rx="3" fill="#475569" />
                        <text x="49" y="96" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#fda4af' : '#94a3b8'">
                            {{ liveSignal.y === 1 ? 'SIRINE ON!' : 'DIAM' }}
                        </text>
                    </g>
                </svg>

                <!-- Direct-on-Canvas Drop Sockets with Real Gate SVG Icon -->
                <div
                    v-for="slot in mission.slots"
                    :key="slot.id"
                    :data-circuit-socket="slot.id"
                    @click="onSocketTap(slot.id)"
                    :style="{ left: `${slot.xPct}%`, top: `${slot.yPct}%` }"
                    :class="[
                        'absolute -translate-x-1/2 -translate-y-1/2 rounded-xl border-2 px-1.5 py-1 sm:px-2.5 sm:py-1.5 min-w-[64px] sm:min-w-[92px] min-h-[46px] sm:min-h-[60px] flex flex-col items-center justify-center text-center cursor-pointer transition shadow-lg',
                        verifyStatus === 'success'
                            ? 'border-emerald-400 bg-emerald-950/95 text-emerald-300 border-solid'
                            : verifyStatus === 'error'
                                ? 'border-rose-400 bg-rose-950/95 text-rose-200 border-solid'
                                : dragState.hoverSlotId === slot.id
                                    ? 'border-emerald-400 bg-[#1e3a5f] text-white scale-110 border-solid'
                                    : slotValues[slot.id]
                                        ? 'border-sky-400 bg-[#1e3a5f] text-white border-solid'
                                        : selectedChip
                                            ? 'border-amber-300 bg-slate-900/95 text-amber-200 border-dashed animate-pulse'
                                            : 'border-slate-500 bg-slate-900/90 text-slate-300 border-dashed hover:border-sky-400'
                    ]"
                >
                    <template v-if="slotValues[slot.id]">
                        <svg class="w-6 h-4 sm:w-7 sm:h-5 mb-0.5" viewBox="0 0 40 24" fill="none">
                            <path v-if="slotValues[slot.id] === 'AND'" d="M8 4h11a8 8 0 010 16H8V4z" stroke="currentColor" stroke-width="2.5" />
                            <path v-else-if="slotValues[slot.id] === 'OR'" d="M8 4q5 8 0 16 14 0 22-8-8-8-22-8z" stroke="currentColor" stroke-width="2.5" />
                            <g v-else-if="slotValues[slot.id] === 'NOT'">
                                <polygon points="8,4 8,20 26,12" stroke="currentColor" stroke-width="2.5" />
                                <circle cx="30" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                            </g>
                            <g v-else-if="slotValues[slot.id] === 'NAND'">
                                <path d="M6 4h10a8 8 0 010 16H6V4z" stroke="currentColor" stroke-width="2.5" />
                                <circle cx="29" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                            </g>
                            <g v-else>
                                <path d="M5 4q4 8 0 16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                                <path d="M10 4q5 8 0 16 13 0 21-8-8-8-21-8z" stroke="currentColor" stroke-width="2.5" />
                            </g>
                        </svg>
                        <strong class="text-[11px] sm:text-xs font-black tracking-wide">{{ slotValues[slot.id] }}</strong>
                    </template>
                    <template v-else>
                        <span class="text-[9px] font-bold uppercase opacity-75">{{ slot.label }}</span>
                        <strong class="text-[10px] sm:text-xs font-extrabold">PASANG</strong>
                    </template>
                </div>
            </div>

            <!-- Component Chip Dock (With Real IEEE SVG Icons!) + Verify Button -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="gate in mission.tray"
                        :key="gate"
                        type="button"
                        @pointerdown="onChipPointerDown($event, gate)"
                        :style="{ touchAction: 'none' }"
                        :class="[
                            'px-3 py-2 rounded-xl border text-xs font-extrabold cursor-grab active:cursor-grabbing transition min-h-[48px] flex items-center gap-2',
                            selectedChip === gate
                                ? 'bg-amber-400 text-slate-950 border-amber-300 ring-2 ring-amber-300/40 scale-105'
                                : 'bg-slate-800 text-white border-slate-700 hover:border-sky-400 hover:bg-slate-700'
                        ]"
                    >
                        <svg class="w-6 h-4 shrink-0" viewBox="0 0 40 24" fill="none">
                            <path v-if="gate === 'AND'" d="M8 4h11a8 8 0 010 16H8V4z" stroke="currentColor" stroke-width="2.5" />
                            <path v-else-if="gate === 'OR'" d="M8 4q5 8 0 16 14 0 22-8-8-8-22-8z" stroke="currentColor" stroke-width="2.5" />
                            <g v-else-if="gate === 'NOT'">
                                <polygon points="8,4 8,20 26,12" stroke="currentColor" stroke-width="2.5" />
                                <circle cx="30" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                            </g>
                            <g v-else-if="gate === 'NAND'">
                                <path d="M6 4h10a8 8 0 010 16H6V4z" stroke="currentColor" stroke-width="2.5" />
                                <circle cx="29" cy="12" r="2.5" stroke="currentColor" stroke-width="2" />
                            </g>
                            <g v-else>
                                <path d="M5 4q4 8 0 16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                                <path d="M10 4q5 8 0 16 13 0 21-8-8-8-21-8z" stroke="currentColor" stroke-width="2.5" />
                            </g>
                        </svg>
                        <span>{{ gate }}</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :disabled="verifyStatus === 'testing'"
                        @click="verifyMission"
                        class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black transition cursor-pointer disabled:opacity-60 min-h-[46px]"
                    >
                        {{ verifyStatus === 'testing' ? 'MENGUJI...' : 'UJI MISI ▶' }}
                    </button>
                    <button
                        v-if="verifyStatus === 'success'"
                        type="button"
                        @click="nextMission"
                        class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs sm:text-sm font-black transition cursor-pointer min-h-[46px]"
                    >
                        {{ currentLevel < MISSIONS.length - 1 ? 'STAGE BERIKUTNYA →' : 'LAWAN BOSS →' }}
                    </button>
                </div>
            </div>

            <!-- Compact Status Strip -->
            <div v-if="feedbackMessage" :class="[
                'rounded-xl px-4 py-2.5 text-xs sm:text-sm font-extrabold border flex items-center justify-between gap-2',
                verifyStatus === 'success'
                    ? 'bg-emerald-950/70 border-emerald-500/50 text-emerald-300'
                    : 'bg-rose-950/70 border-rose-500/50 text-rose-300'
            ]">
                <span>{{ feedbackMessage }}</span>
            </div>
            <div v-else class="text-[11px] text-slate-400">
                Seret chip ke soket (atau ketuk chip lalu ketuk soket). Ketuk saklar A/B untuk uji manual.
            </div>
        </div>

        <!-- Floating Drag Ghost -->
        <Teleport to="body">
            <div
                v-if="dragState.active"
                :style="{
                    position: 'fixed',
                    left: `${dragState.x}px`,
                    top: `${dragState.y}px`,
                    transform: 'translate(-50%, -50%) scale(1.1)',
                    pointerEvents: 'none',
                    zIndex: 9999,
                }"
                class="px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-sm font-black shadow-2xl border-2 border-white"
            >
                {{ dragState.gate }}
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.m-wire {
    fill: none;
    stroke: #334155;
    stroke-width: 4.5;
    stroke-linecap: round;
    transition: stroke 0.2s ease;
}

.m-wire.is-high {
    stroke: #10b981;
    stroke-dasharray: 10 6;
    animation: mFlow 0.75s linear infinite;
}

@keyframes mFlow {
    from {
        stroke-dashoffset: 32;
    }
    to {
        stroke-dashoffset: 0;
    }
}

.animate-shake {
    animation: boardShake 0.42s ease-in-out;
}

@keyframes boardShake {
    0%, 100% { transform: translateX(0); }
    20% { transform: translateX(-7px); }
    40% { transform: translateX(7px); }
    60% { transform: translateX(-5px); }
    80% { transform: translateX(5px); }
}
</style>
