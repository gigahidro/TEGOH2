<script setup>
import { ref, computed, onUnmounted } from 'vue';

const props = defineProps({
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

const currentLevel = ref(0);
const slotValues = ref({});
const selectedChip = ref(null);
const liveInputs = ref({ A: 1, B: 1, C: 1 });
const verifyStatus = ref(null); // null | 'testing' | 'success' | 'error'
const feedbackMessage = ref('');
const testStepText = ref('');

// Unified Pointer Drag State (works on mouse AND touch mobile!)
const dragState = ref({
    active: false,
    gate: null,
    x: 0,
    y: 0,
    hoverSlotId: null,
});

const mission = computed(() => MISSIONS[currentLevel.value]);

// Live Output Calculation based on currently placed gates & liveInputs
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
    liveInputs.value = idx === 1 ? { A: 0, B: 0, C: 1 } : { A: 1, B: 1, C: 1 };
};

const resetSlots = () => {
    emit('play-tone', 'click');
    slotValues.value = {};
    selectedChip.value = null;
    verifyStatus.value = null;
    feedbackMessage.value = '';
    testStepText.value = '';
};

const assignGate = (slotId, gate) => {
    emit('play-tone', 'click');
    slotValues.value = { ...slotValues.value, [slotId]: gate };
    verifyStatus.value = null;
    feedbackMessage.value = '';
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

// Pointer drag handlers for smooth desktop + mobile touchscreen drag & drop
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
        // Tap mode fallback
        emit('play-tone', 'click');
        selectedChip.value = selectedChip.value === gate ? null : gate;
    }
};

let testTimers = [];
const clearTestTimers = () => {
    testTimers.forEach((t) => clearTimeout(t));
    testTimers = [];
};

const verifyMission = () => {
    clearTestTimers();
    const allFilled = mission.value.slots.every((s) => Boolean(slotValues.value[s.id]));
    if (!allFilled) {
        emit('play-tone', 'error');
        verifyStatus.value = 'error';
        feedbackMessage.value = 'Pasang gerbang ke semua soket kosong di papan sirkuit.';
        return;
    }

    // Animated signal sweep across test cases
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
            testStepText.value = `Uji sinyal ${idx + 1}/${sampleCombos.length}...`;
        }, idx * 280);
        testTimers.push(t);
    });

    const finalTimer = setTimeout(() => {
        testStepText.value = '';
        if (mission.value.validate(slotValues.value)) {
            emit('play-tone', 'success');
            verifyStatus.value = 'success';
            // Set showcase active output state on success
            if (mission.value.id === 1) {
                liveInputs.value = { A: 0, B: 0, C: 1 };
            } else if (mission.value.id === 3) {
                liveInputs.value = { A: 1, B: 0, C: 1 };
            } else {
                liveInputs.value = { A: 1, B: 1, C: 1 };
            }
            feedbackMessage.value = 'Misi berhasil! Rangkaian bekerja sesuai target.';
            emit('mission-completed', currentLevel.value);
        } else {
            emit('play-tone', 'error');
            verifyStatus.value = 'error';
            feedbackMessage.value = `Belum tepat. ${mission.value.hint}`;
        }
    }, sampleCombos.length * 280 + 120);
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
    <div class="space-y-4 select-none">
        <!-- Stage Pills -->
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="(item, idx) in MISSIONS"
                    :key="item.id"
                    type="button"
                    @click="selectLevel(idx)"
                    :class="[
                        'px-3 py-2 rounded-lg text-xs font-extrabold border transition cursor-pointer flex items-center gap-1.5 min-h-[40px]',
                        currentLevel === idx
                            ? 'bg-[#355982] text-white border-[#355982]'
                            : completedMissions.includes(idx)
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <span>{{ item.code }}: {{ item.name }}</span>
                    <span
                        v-if="completedMissions.includes(idx)"
                        :class="['w-2 h-2 rounded-full', currentLevel === idx ? 'bg-emerald-300' : 'bg-emerald-500']"
                    ></span>
                </button>
            </div>

            <button
                type="button"
                @click="resetSlots"
                class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer min-h-[40px]"
            >
                Reset Papan
            </button>
        </div>

        <!-- Main Game Board (Dark Control Console) -->
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-3.5 sm:p-5 space-y-4">
            <!-- Mission Goal Strip -->
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-emerald-400 text-xs font-extrabold border border-slate-700">
                        MISI {{ currentLevel + 1 }}/{{ MISSIONS.length }}
                    </span>
                    <p class="text-xs sm:text-sm font-bold text-slate-100">{{ mission.goalText }}</p>
                </div>
                <span v-if="testStepText" class="text-xs font-bold text-amber-300 animate-pulse">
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

                    <!-- Single 1-Input Layout (Sensor Lampu) -->
                    <template v-if="mission.diagramType === 'single1in'">
                        <path d="M 110 110 L 230 110" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 310 110 L 430 110" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <!-- Interactive Sensor Switch A -->
                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect
                                x="16"
                                y="82"
                                width="96"
                                height="56"
                                rx="12"
                                :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="64" y="103" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">SENSOR A</text>
                            <text x="64" y="124" text-anchor="middle" font-size="14" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.A === 1 ? '1 • TERANG' : '0 • GELAP' }}
                            </text>
                        </g>
                    </template>

                    <!-- Cascade 2-Gate Layout (Alarm Darurat) -->
                    <template v-else-if="mission.diagramType === 'cascade2'">
                        <path d="M 104 54 L 178 54 L 178 86 L 190 86" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 104 114 L 178 114 L 178 98 L 190 98" :class="['m-wire', { 'is-high': liveInputs.B === 1 }]" />
                        <path d="M 250 92 L 335 92 L 335 106 L 344 106" :class="['m-wire', { 'is-high': liveSignal.g1Out === 1 }]" />
                        <path d="M 104 174 L 315 174 L 315 122 L 344 122" :class="['m-wire', { 'is-high': liveInputs.C === 1 }]" />
                        <path d="M 405 114 L 446 114" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <!-- Switch A -->
                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect
                                x="14"
                                y="32"
                                width="92"
                                height="44"
                                rx="10"
                                :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="60" y="50" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">LT 1 (A)</text>
                            <text x="60" y="67" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.A }}
                            </text>
                        </g>

                        <!-- Switch B -->
                        <g class="cursor-pointer" @click="toggleLiveInput('B')">
                            <rect
                                x="14"
                                y="92"
                                width="92"
                                height="44"
                                rx="10"
                                :fill="liveInputs.B === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.B === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="60" y="110" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">LT 2 (B)</text>
                            <text x="60" y="127" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.B === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.B }}
                            </text>
                        </g>

                        <!-- Switch C -->
                        <g class="cursor-pointer" @click="toggleLiveInput('C')">
                            <rect
                                x="14"
                                y="152"
                                width="92"
                                height="44"
                                rx="10"
                                :fill="liveInputs.C === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.C === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="60" y="170" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">MASTER (C)</text>
                            <text x="60" y="187" text-anchor="middle" font-size="13" font-weight="800" :fill="liveInputs.C === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.C }}
                            </text>
                        </g>
                    </template>

                    <!-- Single 2-Input Layout (Brankas / Saklar Tangga) -->
                    <template v-else>
                        <path d="M 110 70 L 230 70" :class="['m-wire', { 'is-high': liveInputs.A === 1 }]" />
                        <path d="M 110 150 L 230 150" :class="['m-wire', { 'is-high': liveInputs.B === 1 }]" />
                        <path d="M 310 110 L 430 110" :class="['m-wire', { 'is-high': liveSignal.y === 1 }]" />

                        <g class="cursor-pointer" @click="toggleLiveInput('A')">
                            <rect
                                x="16"
                                y="42"
                                width="96"
                                height="56"
                                rx="12"
                                :fill="liveInputs.A === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.A === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="64" y="63" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">
                                {{ mission.id === 0 ? 'KARTU (A)' : 'BAWAH (A)' }}
                            </text>
                            <text x="64" y="85" text-anchor="middle" font-size="16" font-weight="800" :fill="liveInputs.A === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.A === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>

                        <g class="cursor-pointer" @click="toggleLiveInput('B')">
                            <rect
                                x="16"
                                y="122"
                                width="96"
                                height="56"
                                rx="12"
                                :fill="liveInputs.B === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="liveInputs.B === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="64" y="143" text-anchor="middle" font-size="10" font-weight="700" fill="#94a3b8">
                                {{ mission.id === 0 ? 'PIN (B)' : 'ATAS (B)' }}
                            </text>
                            <text x="64" y="165" text-anchor="middle" font-size="16" font-weight="800" :fill="liveInputs.B === 1 ? '#34d399' : '#e2e8f0'">
                                {{ liveInputs.B === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>
                    </template>

                    <!-- Animated Target Object on Right Side -->
                    <!-- 1. Vault Door -->
                    <g v-if="mission.objectType === 'vault'" transform="translate(432, 52)">
                        <rect
                            x="0"
                            y="0"
                            width="110"
                            height="112"
                            rx="14"
                            :fill="liveSignal.y === 1 ? '#064e3b' : '#1e293b'"
                            :stroke="liveSignal.y === 1 ? '#10b981' : '#64748b'"
                            stroke-width="3"
                        />
                        <circle
                            cx="55"
                            cy="50"
                            r="24"
                            fill="#0f172a"
                            :stroke="liveSignal.y === 1 ? '#34d399' : '#94a3b8'"
                            stroke-width="3"
                        />
                        <path
                            v-if="liveSignal.y === 1"
                            d="M 45 50 L 52 57 L 67 42"
                            fill="none"
                            stroke="#34d399"
                            stroke-width="3.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <line v-else x1="43" y1="50" x2="67" y2="50" stroke="#94a3b8" stroke-width="3.5" stroke-linecap="round" />
                        <text x="55" y="96" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#34d399' : '#cbd5e1'">
                            {{ liveSignal.y === 1 ? 'TERBUKA (1)' : 'TERKUNCI (0)' }}
                        </text>
                    </g>

                    <!-- 2. Corridor Lamp / Stair Lamp -->
                    <g v-else-if="mission.objectType === 'lamp' || mission.objectType === 'stair'" transform="translate(432, 52)">
                        <circle cx="55" cy="48" r="46" :fill="liveSignal.y === 1 ? 'rgba(250, 204, 21, 0.25)' : 'transparent'" />
                        <rect
                            x="0"
                            y="0"
                            width="110"
                            height="112"
                            rx="14"
                            :fill="liveSignal.y === 1 ? '#422006' : '#1e293b'"
                            :stroke="liveSignal.y === 1 ? '#facc15' : '#64748b'"
                            stroke-width="3"
                        />
                        <circle
                            cx="55"
                            cy="48"
                            r="22"
                            :fill="liveSignal.y === 1 ? '#facc15' : '#334155'"
                            :stroke="liveSignal.y === 1 ? '#fef08a' : '#64748b'"
                            stroke-width="2.5"
                        />
                        <text x="55" y="96" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#fde047' : '#cbd5e1'">
                            {{ liveSignal.y === 1 ? 'MENYALA (1)' : 'PADAM (0)' }}
                        </text>
                    </g>

                    <!-- 3. Alarm Beacon -->
                    <g v-else transform="translate(446, 58)">
                        <circle cx="48" cy="46" r="44" :fill="liveSignal.y === 1 ? 'rgba(244, 63, 94, 0.28)' : 'transparent'" />
                        <rect
                            x="0"
                            y="0"
                            width="98"
                            height="108"
                            rx="14"
                            :fill="liveSignal.y === 1 ? '#4c0519' : '#1e293b'"
                            :stroke="liveSignal.y === 1 ? '#fb7185' : '#64748b'"
                            stroke-width="3"
                        />
                        <path
                            d="M 32 60 L 32 42 A 16 16 0 0 1 64 42 L 64 60 Z"
                            :fill="liveSignal.y === 1 ? '#f43f5e' : '#334155'"
                            :stroke="liveSignal.y === 1 ? '#fda4af' : '#64748b'"
                            stroke-width="2.5"
                        />
                        <text x="49" y="92" text-anchor="middle" font-size="11" font-weight="800" :fill="liveSignal.y === 1 ? '#fda4af' : '#cbd5e1'">
                            {{ liveSignal.y === 1 ? 'BUNYI (1)' : 'DIAM (0)' }}
                        </text>
                    </g>
                </svg>

                <!-- Direct-on-Canvas Drop Sockets (Positioned right on the board!) -->
                <div
                    v-for="slot in mission.slots"
                    :key="slot.id"
                    :data-circuit-socket="slot.id"
                    @click="onSocketTap(slot.id)"
                    :style="{ left: `${slot.xPct}%`, top: `${slot.yPct}%` }"
                    :class="[
                        'absolute -translate-x-1/2 -translate-y-1/2 rounded-xl border-2 px-1.5 py-1 sm:px-2 sm:py-1.5 min-w-[62px] sm:min-w-[92px] min-h-[44px] sm:min-h-[60px] flex flex-col items-center justify-center text-center cursor-pointer transition shadow-md',
                        verifyStatus === 'success'
                            ? 'border-emerald-400 bg-emerald-950/95 text-emerald-300 border-solid'
                            : verifyStatus === 'error'
                                ? 'border-rose-400 bg-rose-950/95 text-rose-200 border-solid'
                                : dragState.hoverSlotId === slot.id
                                    ? 'border-emerald-400 bg-[#1e3a5f] text-white scale-105 border-solid'
                                    : slotValues[slot.id]
                                        ? 'border-sky-400 bg-[#1e3a5f] text-white border-solid'
                                        : selectedChip
                                            ? 'border-amber-300 bg-slate-900/95 text-amber-200 border-dashed animate-pulse'
                                            : 'border-slate-500 bg-slate-900/90 text-slate-300 border-dashed hover:border-sky-400'
                    ]"
                >
                    <span class="text-[9px] sm:text-[10px] font-bold uppercase opacity-75">{{ slot.label }}</span>
                    <strong class="text-xs sm:text-sm font-extrabold tracking-wide">
                        {{ slotValues[slot.id] || 'PASANG' }}
                    </strong>
                </div>
            </div>

            <!-- Component Dock + Action Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <!-- Draggable / Tappable Gate Chips -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-400 uppercase mr-1">Komponen:</span>
                    <button
                        v-for="gate in mission.tray"
                        :key="gate"
                        type="button"
                        @pointerdown="onChipPointerDown($event, gate)"
                        :style="{ touchAction: 'none' }"
                        :class="[
                            'px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-extrabold cursor-grab active:cursor-grabbing transition min-h-[44px]',
                            selectedChip === gate
                                ? 'bg-amber-400 text-slate-950 border-amber-300 ring-2 ring-amber-300/40'
                                : 'bg-slate-800 text-white border-slate-700 hover:border-sky-400 hover:bg-slate-700'
                        ]"
                    >
                        {{ gate }}
                    </button>
                </div>

                <!-- Verify / Next Buttons -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :disabled="verifyStatus === 'testing'"
                        @click="verifyMission"
                        class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-extrabold transition cursor-pointer disabled:opacity-60 min-h-[44px]"
                    >
                        {{ verifyStatus === 'testing' ? 'Menguji...' : 'Uji Rangkaian' }}
                    </button>
                    <button
                        v-if="verifyStatus === 'success'"
                        type="button"
                        @click="nextMission"
                        class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs sm:text-sm font-extrabold transition cursor-pointer min-h-[44px]"
                    >
                        {{ currentLevel < MISSIONS.length - 1 ? 'Misi Berikutnya →' : 'Boss Challenge →' }}
                    </button>
                </div>
            </div>

            <!-- Compact Live Feedback / Mobile Instruction -->
            <div class="flex items-center justify-between gap-2 flex-wrap text-xs">
                <span v-if="!feedbackMessage" class="text-slate-400">
                    Seret komponen langsung ke soket papan (atau ketuk komponen lalu ketuk soket). Klik saklar A/B untuk uji manual.
                </span>
                <div
                    v-else
                    :class="[
                        'w-full rounded-xl px-3.5 py-2.5 font-bold border',
                        verifyStatus === 'success'
                            ? 'bg-emerald-950/70 border-emerald-500/50 text-emerald-300'
                            : 'bg-rose-950/70 border-rose-500/50 text-rose-300'
                    ]"
                >
                    {{ feedbackMessage }}
                </div>
            </div>
        </div>

        <!-- Floating Drag Ghost (follows finger / mouse smoothly) -->
        <Teleport to="body">
            <div
                v-if="dragState.active"
                :style="{
                    position: 'fixed',
                    left: `${dragState.x}px`,
                    top: `${dragState.y}px`,
                    transform: 'translate(-50%, -50%) scale(1.08)',
                    pointerEvents: 'none',
                    zIndex: 9999,
                }"
                class="px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-sm font-extrabold shadow-2xl border-2 border-white"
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
</style>
