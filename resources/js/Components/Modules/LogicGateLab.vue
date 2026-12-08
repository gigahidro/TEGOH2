<script setup>
import { ref, computed, onUnmounted } from 'vue';

const props = defineProps({
    exploredGates: {
        type: Array,
        default: () => ['AND'],
    },
    soundEnabled: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['gate-explored', 'play-tone']);

const GATES_INFO = {
    AND: {
        title: 'Gerbang AND',
        formula: 'Y = A · B',
        inputs: 2,
        desc: 'Menghasilkan output 1 hanya jika kedua input A dan B bernilai 1.',
        eval: (a, b) => a & b,
    },
    OR: {
        title: 'Gerbang OR',
        formula: 'Y = A + B',
        inputs: 2,
        desc: 'Menghasilkan output 1 apabila salah satu atau kedua input bernilai 1.',
        eval: (a, b) => a | b,
    },
    NOT: {
        title: 'Gerbang NOT (Inverter)',
        formula: "Y = A'",
        inputs: 1,
        desc: 'Membalik nilai input A: jika input 0 menjadi 1, dan jika 1 menjadi 0.',
        eval: (a) => (a === 1 ? 0 : 1),
    },
    NAND: {
        title: 'Gerbang NAND',
        formula: "Y = (A · B)'",
        inputs: 2,
        desc: 'Kebalikan AND: output bernilai 0 hanya jika kedua input bernilai 1.',
        eval: (a, b) => ((a & b) === 1 ? 0 : 1),
    },
    XOR: {
        title: 'Gerbang XOR (Exclusive OR)',
        formula: 'Y = A ⊕ B',
        inputs: 2,
        desc: 'Menghasilkan output 1 hanya ketika nilai input A dan B saling berbeda.',
        eval: (a, b) => a ^ b,
    },
};

const gateKeys = Object.keys(GATES_INFO);
const activeGate = ref('AND');
const inputA = ref(0);
const inputB = ref(0);
const pulseTimer = ref(null);
const pulseStep = ref(0);

const currentInfo = computed(() => GATES_INFO[activeGate.value]);
const outputY = computed(() => currentInfo.value.eval(inputA.value, inputB.value));

const truthRows = computed(() => {
    const info = currentInfo.value;
    if (info.inputs === 1) {
        return [0, 1].map((a) => ({
            a,
            b: null,
            y: info.eval(a),
            active: a === inputA.value,
        }));
    }
    return [
        [0, 0],
        [0, 1],
        [1, 0],
        [1, 1],
    ].map(([a, b]) => ({
        a,
        b,
        y: info.eval(a, b),
        active: a === inputA.value && b === inputB.value,
    }));
});

const selectGate = (gate) => {
    emit('play-tone', 'click');
    activeGate.value = gate;
    emit('gate-explored', gate);
};

const toggleInput = (which) => {
    emit('play-tone', 'click');
    if (which === 'A') {
        inputA.value = inputA.value === 1 ? 0 : 1;
    } else {
        inputB.value = inputB.value === 1 ? 0 : 1;
    }
};

const stopPulse = () => {
    if (pulseTimer.value) {
        clearInterval(pulseTimer.value);
        pulseTimer.value = null;
    }
};

const toggleAutoPulse = () => {
    if (pulseTimer.value) {
        stopPulse();
        return;
    }
    emit('play-tone', 'click');
    pulseStep.value = 0;

    const runStep = () => {
        if (currentInfo.value.inputs === 1) {
            inputA.value = pulseStep.value % 2;
        } else {
            const combos = [
                [0, 0],
                [0, 1],
                [1, 0],
                [1, 1],
            ];
            const [a, b] = combos[pulseStep.value % 4];
            inputA.value = a;
            inputB.value = b;
        }
        pulseStep.value += 1;
    };

    runStep();
    pulseTimer.value = setInterval(runStep, 1100);
};

onUnmounted(() => {
    stopPulse();
});
</script>

<template>
    <div class="space-y-5">
        <!-- Pipeline Input - Process (ALU) - Output -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-[#355982]">
                    Alur Von Neumann (Input – Process – Output)
                </span>
                <span class="text-[11px] font-semibold text-slate-500">
                    Simulasi sinyal biner di dalam ALU
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <div class="rounded-lg bg-white border border-slate-200 px-3.5 py-2.5">
                    <div class="font-bold text-slate-800">1. Input (Masukan)</div>
                    <div class="text-slate-600 mt-0.5">
                        Saklar A = <strong class="text-slate-900">{{ inputA }}</strong>
                        <template v-if="currentInfo.inputs === 2">
                            , B = <strong class="text-slate-900">{{ inputB }}</strong>
                        </template>
                    </div>
                </div>
                <div class="rounded-lg bg-white border border-[#355982]/30 px-3.5 py-2.5">
                    <div class="font-bold text-[#355982]">2. Process (CPU / ALU)</div>
                    <div class="text-slate-600 mt-0.5">
                        Gerbang <strong>{{ activeGate }}</strong> ({{ currentInfo.formula }})
                    </div>
                </div>
                <div :class="[
                    'rounded-lg border px-3.5 py-2.5 transition',
                    outputY === 1
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                        : 'bg-white border-slate-200 text-slate-700'
                ]">
                    <div class="font-bold">3. Output (Keluaran)</div>
                    <div class="mt-0.5">
                        Hasil Y = <strong>{{ outputY }}</strong> ({{ outputY === 1 ? 'Aktif / ON' : 'Mati / OFF' }})
                    </div>
                </div>
            </div>
        </div>

        <!-- Gate Selector -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="gate in gateKeys"
                    :key="gate"
                    type="button"
                    @click="selectGate(gate)"
                    :class="[
                        'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold border transition cursor-pointer flex items-center gap-1.5',
                        activeGate === gate
                            ? 'bg-[#355982] text-white border-[#355982]'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-[#355982]/50'
                    ]"
                >
                    <span>{{ gate }}</span>
                    <span
                        v-if="exploredGates.includes(gate)"
                        :class="[
                            'w-1.5 h-1.5 rounded-full',
                            activeGate === gate ? 'bg-emerald-300' : 'bg-emerald-500'
                        ]"
                    ></span>
                </button>
            </div>

            <button
                type="button"
                @click="toggleAutoPulse"
                :class="[
                    'px-3 py-2 rounded-lg text-xs font-semibold border transition cursor-pointer',
                    pulseTimer
                        ? 'bg-[#355982] text-white border-[#355982]'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
            >
                {{ pulseTimer ? 'Hentikan Pulsa Otomatis' : 'Tes Pulsa Otomatis' }}
            </button>
        </div>

        <!-- Circuit + Truth Table -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ currentInfo.title }}</h3>
                        <span class="px-2 py-0.5 rounded-lg bg-[#eef3f8] text-[#355982] text-xs font-bold">
                            {{ currentInfo.formula }}
                        </span>
                    </div>
                    <span :class="[
                        'px-2.5 py-0.5 rounded-lg text-xs font-bold',
                        outputY === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'
                    ]">
                        Output: {{ outputY }}
                    </span>
                </div>

                <svg viewBox="0 0 560 230" class="w-full h-auto block select-none" aria-label="Simulasi Sirkuit Gerbang Logika">
                    <!-- Wires -->
                    <path
                        :d="currentInfo.inputs === 1 ? 'M 112 115 L 235 115' : 'M 112 75 L 235 75'"
                        :class="['logic-wire', { 'is-high': inputA === 1 }]"
                    />
                    <path
                        v-if="currentInfo.inputs === 2"
                        d="M 112 155 L 235 155"
                        :class="['logic-wire', { 'is-high': inputB === 1 }]"
                    />
                    <path
                        d="M 330 115 L 446 115"
                        :class="['logic-wire', { 'is-high': outputY === 1 }]"
                    />

                    <!-- Switch A -->
                    <g
                        class="cursor-pointer"
                        :transform="currentInfo.inputs === 1 ? 'translate(0, 40)' : 'translate(0, 0)'"
                        @click="toggleInput('A')"
                    >
                        <rect
                            x="24"
                            y="51"
                            width="88"
                            height="48"
                            rx="10"
                            :fill="inputA === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="inputA === 1 ? '#10b981' : '#cbd5e1'"
                            stroke-width="2.5"
                        />
                        <text x="68" y="70" text-anchor="middle" font-size="11" font-weight="700" fill="#64748b">INPUT A</text>
                        <text
                            x="68"
                            y="90"
                            text-anchor="middle"
                            font-size="15"
                            font-weight="800"
                            :fill="inputA === 1 ? '#047857' : '#0f172a'"
                        >
                            {{ inputA === 1 ? '1 (ON)' : '0 (OFF)' }}
                        </text>
                    </g>

                    <!-- Switch B -->
                    <g v-if="currentInfo.inputs === 2" class="cursor-pointer" @click="toggleInput('B')">
                        <rect
                            x="24"
                            y="131"
                            width="88"
                            height="48"
                            rx="10"
                            :fill="inputB === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="inputB === 1 ? '#10b981' : '#cbd5e1'"
                            stroke-width="2.5"
                        />
                        <text x="68" y="150" text-anchor="middle" font-size="11" font-weight="700" fill="#64748b">INPUT B</text>
                        <text
                            x="68"
                            y="170"
                            text-anchor="middle"
                            font-size="15"
                            font-weight="800"
                            :fill="inputB === 1 ? '#047857' : '#0f172a'"
                        >
                            {{ inputB === 1 ? '1 (ON)' : '0 (OFF)' }}
                        </text>
                    </g>

                    <!-- Gate Symbol -->
                    <g v-if="activeGate === 'AND'">
                        <path
                            d="M 235 61 L 282 61 A 54 54 0 0 1 282 169 L 235 169 Z"
                            :fill="outputY === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="outputY === 1 ? '#059669' : '#355982'"
                            stroke-width="3.5"
                        />
                        <text x="275" y="121" text-anchor="middle" font-size="15" font-weight="800" :fill="outputY === 1 ? '#059669' : '#355982'">AND</text>
                    </g>
                    <g v-else-if="activeGate === 'OR'">
                        <path
                            d="M 230 61 Q 252 115 230 169 Q 290 167 330 115 Q 290 63 230 61 Z"
                            :fill="outputY === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="outputY === 1 ? '#059669' : '#355982'"
                            stroke-width="3.5"
                        />
                        <text x="276" y="121" text-anchor="middle" font-size="15" font-weight="800" :fill="outputY === 1 ? '#059669' : '#355982'">OR</text>
                    </g>
                    <g v-else-if="activeGate === 'NOT'">
                        <polygon
                            points="235,65 235,165 315,115"
                            :fill="outputY === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="outputY === 1 ? '#059669' : '#355982'"
                            stroke-width="3.5"
                            stroke-linejoin="round"
                        />
                        <circle cx="323" cy="115" r="8" fill="#ffffff" :stroke="outputY === 1 ? '#059669' : '#355982'" stroke-width="3" />
                        <text x="266" y="120" text-anchor="middle" font-size="14" font-weight="800" :fill="outputY === 1 ? '#059669' : '#355982'">NOT</text>
                    </g>
                    <g v-else-if="activeGate === 'NAND'">
                        <path
                            d="M 235 61 L 274 61 A 54 54 0 0 1 274 169 L 235 169 Z"
                            :fill="outputY === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="outputY === 1 ? '#059669' : '#355982'"
                            stroke-width="3.5"
                        />
                        <circle cx="334" cy="115" r="7" fill="#ffffff" :stroke="outputY === 1 ? '#059669' : '#355982'" stroke-width="3" />
                        <text x="272" y="121" text-anchor="middle" font-size="14" font-weight="800" :fill="outputY === 1 ? '#059669' : '#355982'">NAND</text>
                    </g>
                    <g v-else>
                        <path d="M 222 61 Q 242 115 222 169" fill="none" :stroke="outputY === 1 ? '#059669' : '#355982'" stroke-width="3.5" stroke-linecap="round" />
                        <path
                            d="M 235 61 Q 256 115 235 169 Q 292 167 330 115 Q 292 63 235 61 Z"
                            :fill="outputY === 1 ? '#ecfdf5' : '#ffffff'"
                            :stroke="outputY === 1 ? '#059669' : '#355982'"
                            stroke-width="3.5"
                        />
                        <text x="280" y="121" text-anchor="middle" font-size="15" font-weight="800" :fill="outputY === 1 ? '#059669' : '#355982'">XOR</text>
                    </g>

                    <!-- Output Lamp -->
                    <circle cx="482" cy="115" r="36" :fill="outputY === 1 ? 'rgba(16, 185, 129, 0.2)' : 'transparent'" />
                    <circle
                        cx="482"
                        cy="115"
                        r="26"
                        :fill="outputY === 1 ? '#10b981' : '#e2e8f0'"
                        :stroke="outputY === 1 ? '#047857' : '#94a3b8'"
                        stroke-width="3"
                    />
                    <text
                        x="482"
                        y="121"
                        text-anchor="middle"
                        font-size="17"
                        font-weight="800"
                        :fill="outputY === 1 ? '#ffffff' : '#475569'"
                    >
                        {{ outputY }}
                    </text>
                    <text x="482" y="162" text-anchor="middle" font-size="11" font-weight="700" fill="#64748b">OUTPUT Y</text>
                </svg>

                <p class="text-xs text-slate-700 bg-white border border-slate-200 rounded-lg px-3.5 py-2.5">
                    {{ currentInfo.desc }} Klik kotak <strong>INPUT A</strong> atau <strong>INPUT B</strong> di atas untuk mengubah sinyal.
                </p>
            </div>

            <!-- Truth Table -->
            <div class="lg:col-span-5 rounded-xl border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-sm font-bold text-slate-900">Tabel Kebenaran</h4>
                    <span class="text-[11px] text-slate-500">Baris aktif disorot</span>
                </div>
                <table class="w-full text-xs sm:text-sm text-center border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                            <th class="py-2 font-bold">A</th>
                            <th v-if="currentInfo.inputs === 2" class="py-2 font-bold">B</th>
                            <th class="py-2 font-bold">Output Y</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(row, rIdx) in truthRows"
                            :key="rIdx"
                            :class="[
                                'border-b border-slate-100 transition',
                                row.active ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-slate-700'
                            ]"
                        >
                            <td class="py-2">{{ row.a }}</td>
                            <td v-if="currentInfo.inputs === 2" class="py-2">{{ row.b }}</td>
                            <td class="py-2">{{ row.y }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<style scoped>
.logic-wire {
    fill: none;
    stroke: #cbd5e1;
    stroke-width: 4;
    stroke-linecap: round;
    transition: stroke 0.2s ease;
}

.logic-wire.is-high {
    stroke: #10b981;
    stroke-dasharray: 10 6;
    animation: flowPulse 0.8s linear infinite;
}

@keyframes flowPulse {
    from {
        stroke-dashoffset: 32;
    }
    to {
        stroke-dashoffset: 0;
    }
}
</style>
