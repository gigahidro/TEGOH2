<script setup>
import { ref, computed, onUnmounted } from 'vue';

const props = defineProps({
    exploredGates: {
        type: Array,
        default: () => ['AND'],
    },
});

const emit = defineEmits(['gate-explored', 'play-tone', 'start-missions']);

const GATES_INFO = {
    AND: {
        formula: 'A · B',
        inputs: 2,
        shortRule: 'Output 1 hanya jika A=1 DAN B=1',
        eval: (a, b) => a & b,
    },
    OR: {
        formula: 'A + B',
        inputs: 2,
        shortRule: 'Output 1 jika A=1 ATAU B=1',
        eval: (a, b) => a | b,
    },
    NOT: {
        formula: "A'",
        inputs: 1,
        shortRule: 'Membalik sinyal: 0 → 1, 1 → 0',
        eval: (a) => (a === 1 ? 0 : 1),
    },
    NAND: {
        formula: "(A · B)'",
        inputs: 2,
        shortRule: 'Kebalikan AND: mati (0) hanya jika A=1 & B=1',
        eval: (a, b) => ((a & b) === 1 ? 0 : 1),
    },
    XOR: {
        formula: 'A ⊕ B',
        inputs: 2,
        shortRule: 'Output 1 hanya jika input A ≠ B',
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
    pulseTimer.value = setInterval(runStep, 1000);
};

onUnmounted(() => {
    stopPulse();
});
</script>

<template>
    <div class="space-y-4">
        <!-- Gate Pills + Auto Pulse -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="gate in gateKeys"
                    :key="gate"
                    type="button"
                    @click="selectGate(gate)"
                    :class="[
                        'px-3 py-2 rounded-lg text-xs sm:text-sm font-extrabold border transition cursor-pointer flex items-center gap-1.5 min-h-[40px]',
                        activeGate === gate
                            ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-[#355982]/50'
                    ]"
                >
                    <span>{{ gate }}</span>
                    <span
                        v-if="exploredGates.includes(gate)"
                        :class="['w-1.5 h-1.5 rounded-full', activeGate === gate ? 'bg-emerald-300' : 'bg-emerald-500']"
                    ></span>
                </button>
            </div>

            <button
                type="button"
                @click="toggleAutoPulse"
                :class="[
                    'px-3 py-2 rounded-lg text-xs font-bold border transition cursor-pointer min-h-[40px]',
                    pulseTimer
                        ? 'bg-emerald-600 text-white border-emerald-600'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
            >
                {{ pulseTimer ? 'Stop Auto-Uji' : 'Auto-Uji Sinyal' }}
            </button>
        </div>

        <!-- Dark Tactical Game Circuit Board + Compact Truth Table -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <!-- Game Circuit Stage -->
            <div class="lg:col-span-8 rounded-2xl bg-slate-900 border border-slate-800 p-4 sm:p-5 flex flex-col justify-between gap-3 shadow-inner">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-emerald-400 text-xs font-extrabold tracking-wide border border-slate-700">
                            {{ activeGate }} • {{ currentInfo.formula }}
                        </span>
                        <span class="text-xs text-slate-300 font-medium">{{ currentInfo.shortRule }}</span>
                    </div>
                    <span :class="[
                        'px-2.5 py-1 rounded-lg text-xs font-extrabold',
                        outputY === 1 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-slate-800 text-slate-400 border border-slate-700'
                    ]">
                        Y = {{ outputY }}
                    </span>
                </div>

                <!-- Interactive Circuit Canvas -->
                <div class="relative rounded-xl bg-slate-950/80 border border-slate-800/90 p-2 sm:p-4">
                    <svg viewBox="0 0 560 220" class="w-full h-auto block select-none" aria-label="Papan Sirkuit Interaktif">
                        <!-- Subtle Grid Dots -->
                        <defs>
                            <pattern id="labGrid" width="24" height="24" patternUnits="userSpaceOnUse">
                                <circle cx="2" cy="2" r="1" fill="#1e293b" />
                            </pattern>
                        </defs>
                        <rect width="560" height="220" fill="url(#labGrid)" rx="8" />

                        <!-- Wires -->
                        <path
                            :d="currentInfo.inputs === 1 ? 'M 118 110 L 235 110' : 'M 118 70 L 235 70'"
                            :class="['game-wire', { 'is-high': inputA === 1 }]"
                        />
                        <path
                            v-if="currentInfo.inputs === 2"
                            d="M 118 150 L 235 150"
                            :class="['game-wire', { 'is-high': inputB === 1 }]"
                        />
                        <path
                            d="M 332 110 L 442 110"
                            :class="['game-wire', { 'is-high': outputY === 1 }]"
                        />

                        <!-- Tactile Switch A -->
                        <g
                            class="cursor-pointer"
                            :transform="currentInfo.inputs === 1 ? 'translate(0, 40)' : 'translate(0, 0)'"
                            @click="toggleInput('A')"
                        >
                            <rect
                                x="16"
                                y="42"
                                width="102"
                                height="56"
                                rx="12"
                                :fill="inputA === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="inputA === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="67" y="63" text-anchor="middle" font-size="11" font-weight="700" fill="#94a3b8">SAKLAR A</text>
                            <text
                                x="67"
                                y="85"
                                text-anchor="middle"
                                font-size="16"
                                font-weight="800"
                                :fill="inputA === 1 ? '#34d399' : '#e2e8f0'"
                            >
                                {{ inputA === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>

                        <!-- Tactile Switch B -->
                        <g v-if="currentInfo.inputs === 2" class="cursor-pointer" @click="toggleInput('B')">
                            <rect
                                x="16"
                                y="122"
                                width="102"
                                height="56"
                                rx="12"
                                :fill="inputB === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="inputB === 1 ? '#10b981' : '#475569'"
                                stroke-width="2.5"
                            />
                            <text x="67" y="143" text-anchor="middle" font-size="11" font-weight="700" fill="#94a3b8">SAKLAR B</text>
                            <text
                                x="67"
                                y="165"
                                text-anchor="middle"
                                font-size="16"
                                font-weight="800"
                                :fill="inputB === 1 ? '#34d399' : '#e2e8f0'"
                            >
                                {{ inputB === 1 ? '1 • ON' : '0 • OFF' }}
                            </text>
                        </g>

                        <!-- Gate Symbol -->
                        <g v-if="activeGate === 'AND'">
                            <path
                                d="M 235 56 L 282 56 A 54 54 0 0 1 282 164 L 235 164 Z"
                                :fill="outputY === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="outputY === 1 ? '#10b981' : '#60a5fa'"
                                stroke-width="3.5"
                            />
                            <text x="275" y="116" text-anchor="middle" font-size="15" font-weight="800" fill="#f8fafc">AND</text>
                        </g>
                        <g v-else-if="activeGate === 'OR'">
                            <path
                                d="M 230 56 Q 252 110 230 164 Q 290 162 330 110 Q 290 58 230 56 Z"
                                :fill="outputY === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="outputY === 1 ? '#10b981' : '#60a5fa'"
                                stroke-width="3.5"
                            />
                            <text x="276" y="116" text-anchor="middle" font-size="15" font-weight="800" fill="#f8fafc">OR</text>
                        </g>
                        <g v-else-if="activeGate === 'NOT'">
                            <polygon
                                points="235,60 235,160 315,110"
                                :fill="outputY === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="outputY === 1 ? '#10b981' : '#60a5fa'"
                                stroke-width="3.5"
                                stroke-linejoin="round"
                            />
                            <circle cx="323" cy="110" r="8" fill="#0f172a" :stroke="outputY === 1 ? '#10b981' : '#60a5fa'" stroke-width="3" />
                            <text x="266" y="115" text-anchor="middle" font-size="14" font-weight="800" fill="#f8fafc">NOT</text>
                        </g>
                        <g v-else-if="activeGate === 'NAND'">
                            <path
                                d="M 235 56 L 274 56 A 54 54 0 0 1 274 164 L 235 164 Z"
                                :fill="outputY === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="outputY === 1 ? '#10b981' : '#60a5fa'"
                                stroke-width="3.5"
                            />
                            <circle cx="334" cy="110" r="7" fill="#0f172a" :stroke="outputY === 1 ? '#10b981' : '#60a5fa'" stroke-width="3" />
                            <text x="272" y="116" text-anchor="middle" font-size="14" font-weight="800" fill="#f8fafc">NAND</text>
                        </g>
                        <g v-else>
                            <path d="M 222 56 Q 242 110 222 164" fill="none" :stroke="outputY === 1 ? '#10b981' : '#60a5fa'" stroke-width="3.5" stroke-linecap="round" />
                            <path
                                d="M 235 56 Q 256 110 235 164 Q 292 162 330 110 Q 292 58 235 56 Z"
                                :fill="outputY === 1 ? '#064e3b' : '#1e293b'"
                                :stroke="outputY === 1 ? '#10b981' : '#60a5fa'"
                                stroke-width="3.5"
                            />
                            <text x="280" y="116" text-anchor="middle" font-size="15" font-weight="800" fill="#f8fafc">XOR</text>
                        </g>

                        <!-- Output Lamp -->
                        <circle cx="486" cy="110" r="44" :fill="outputY === 1 ? 'rgba(16, 185, 129, 0.25)' : 'transparent'" />
                        <circle
                            cx="486"
                            cy="110"
                            r="30"
                            :fill="outputY === 1 ? '#10b981' : '#1e293b'"
                            :stroke="outputY === 1 ? '#6ee7b7' : '#475569'"
                            stroke-width="3"
                        />
                        <text
                            x="486"
                            y="117"
                            text-anchor="middle"
                            font-size="20"
                            font-weight="800"
                            :fill="outputY === 1 ? '#052e16' : '#94a3b8'"
                        >
                            {{ outputY }}
                        </text>
                        <text x="486" y="162" text-anchor="middle" font-size="11" font-weight="700" fill="#94a3b8">OUTPUT Y</text>
                    </svg>
                </div>

                <!-- Mobile-Friendly Switch Quick Controls -->
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="toggleInput('A')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs font-extrabold border transition cursor-pointer min-h-[40px]',
                                inputA === 1
                                    ? 'bg-emerald-500 text-slate-950 border-emerald-400'
                                    : 'bg-slate-800 text-slate-200 border-slate-700 hover:bg-slate-700'
                            ]"
                        >
                            Toggle A ({{ inputA }})
                        </button>
                        <button
                            v-if="currentInfo.inputs === 2"
                            type="button"
                            @click="toggleInput('B')"
                            :class="[
                                'px-3.5 py-2 rounded-lg text-xs font-extrabold border transition cursor-pointer min-h-[40px]',
                                inputB === 1
                                    ? 'bg-emerald-500 text-slate-950 border-emerald-400'
                                    : 'bg-slate-800 text-slate-200 border-slate-700 hover:bg-slate-700'
                            ]"
                        >
                            Toggle B ({{ inputB }})
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="emit('start-missions')"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold cursor-pointer transition min-h-[40px]"
                    >
                        Mainkan Misi Rangkaian
                    </button>
                </div>
            </div>

            <!-- Compact Truth Table + IPO Indicator -->
            <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-4 flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Tabel Kebenaran</h4>
                        <span class="text-[11px] font-semibold text-emerald-700">Live Sync</span>
                    </div>
                    <table class="w-full text-xs sm:text-sm text-center border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                <th class="py-2 font-bold">A</th>
                                <th v-if="currentInfo.inputs === 2" class="py-2 font-bold">B</th>
                                <th class="py-2 font-bold">Y</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(row, rIdx) in truthRows"
                                :key="rIdx"
                                :class="[
                                    'border-b border-slate-100 transition',
                                    row.active ? 'bg-emerald-50 text-emerald-800 font-extrabold' : 'text-slate-600'
                                ]"
                            >
                                <td class="py-2">{{ row.a }}</td>
                                <td v-if="currentInfo.inputs === 2" class="py-2">{{ row.b }}</td>
                                <td class="py-2">{{ row.y }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Compact IPO Micro Badge -->
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1">
                    <div class="font-bold text-[#355982]">Alur Von Neumann (IPO)</div>
                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-700">
                        <span>Input ({{ inputA }}<template v-if="currentInfo.inputs === 2">,{{ inputB }}</template>)</span>
                        <span>→</span>
                        <span class="text-[#355982]">ALU ({{ activeGate }})</span>
                        <span>→</span>
                        <span :class="outputY === 1 ? 'text-emerald-600 font-extrabold' : ''">Out ({{ outputY }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.game-wire {
    fill: none;
    stroke: #334155;
    stroke-width: 4.5;
    stroke-linecap: round;
    transition: stroke 0.2s ease;
}

.game-wire.is-high {
    stroke: #10b981;
    stroke-dasharray: 10 6;
    animation: pulseWire 0.75s linear infinite;
}

@keyframes pulseWire {
    from {
        stroke-dashoffset: 32;
    }
    to {
        stroke-dashoffset: 0;
    }
}
</style>
