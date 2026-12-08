<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    completedMissions: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['mission-completed', 'play-tone', 'go-quiz']);

const MISSIONS = [
    {
        id: 0,
        title: 'Level 1: Sistem Kunci Brankas',
        story: 'Brankas hanya terbuka (Y=1) jika Kartu Akses (A=1) DAN Kode PIN (B=1) keduanya benar.',
        condition: 'Pasang 1 gerbang di Slot G1 agar Output Y = 1 hanya ketika A = 1 dan B = 1.',
        slots: [{ id: 'G1', label: 'Slot Gerbang G1' }],
        tray: ['AND', 'OR', 'XOR', 'NAND'],
        diagramType: 'single2in',
        validate: (slots) => slots.G1 === 'AND',
        hint: 'Jika kedua syarat harus terpenuhi bersamaan, gunakan gerbang AND.',
    },
    {
        id: 1,
        title: 'Level 2: Sensor Lampu Otomatis',
        story: 'Lampu koridor menyala (Y=1) ketika sensor cahaya mendeteksi kondisi gelap (A=0), dan mati saat terang (A=1).',
        condition: 'Pasang gerbang pembalik pada Slot G1 agar Output Y berlawanan dengan Input A.',
        slots: [{ id: 'G1', label: 'Slot Gerbang G1' }],
        tray: ['NOT', 'AND', 'OR', 'XOR'],
        diagramType: 'single1in',
        validate: (slots) => slots.G1 === 'NOT',
        hint: 'Gerbang ber-input tunggal yang membalik 0 menjadi 1 adalah NOT.',
    },
    {
        id: 2,
        title: 'Level 3: Alarm Pintu Darurat',
        story: 'Alarm menyala (Y=1) apabila tombol Lantai 1 (A) ATAU Lantai 2 (B) ditekan, DAN Saklar Master (C) aktif (1).',
        condition: 'Lengkapi Slot G1 (gabungkan A atau B) dan Slot G2 (syarat wajib bersama Master C).',
        slots: [
            { id: 'G1', label: 'Slot G1 (A & B)' },
            { id: 'G2', label: 'Slot G2 (G1 & Master C)' },
        ],
        tray: ['AND', 'OR', 'NOT', 'XOR'],
        diagramType: 'cascade2',
        validate: (slots) => slots.G1 === 'OR' && slots.G2 === 'AND',
        hint: 'Gabungkan A dan B dengan OR di G1, lalu proses bersama Master C memakai AND di G2.',
    },
    {
        id: 3,
        title: 'Level 4: Saklar Tangga Dua Arah',
        story: 'Lampu tangga menyala (Y=1) hanya jika Saklar Bawah (A) dan Saklar Atas (B) berada pada posisi BERBEDA.',
        condition: 'Pilih gerbang yang menghasilkan output 1 hanya ketika A dan B bernilai berbeda.',
        slots: [{ id: 'G1', label: 'Slot Gerbang G1' }],
        tray: ['AND', 'OR', 'NAND', 'XOR'],
        diagramType: 'single2in',
        validate: (slots) => slots.G1 === 'XOR',
        hint: 'Gerbang yang bernilai 1 hanya saat kedua inputnya berbeda adalah XOR.',
    },
];

const currentLevel = ref(0);
const slotValues = ref({});
const selectedChip = ref(null);
const dragOverSlot = ref(null);
const verifyStatus = ref(null); // null | 'success' | 'error'
const feedbackMessage = ref('');

const mission = computed(() => MISSIONS[currentLevel.value]);

const selectLevel = (idx) => {
    emit('play-tone', 'click');
    currentLevel.value = idx;
    slotValues.value = {};
    selectedChip.value = null;
    verifyStatus.value = null;
    feedbackMessage.value = '';
};

const resetSlots = () => {
    emit('play-tone', 'click');
    slotValues.value = {};
    selectedChip.value = null;
    verifyStatus.value = null;
    feedbackMessage.value = '';
};

const selectTrayChip = (gate) => {
    emit('play-tone', 'click');
    selectedChip.value = selectedChip.value === gate ? null : gate;
};

const onDragStart = (event, gate) => {
    event.dataTransfer?.setData('text/plain', gate);
    selectedChip.value = gate;
};

const onDropSlot = (event, slotId) => {
    event.preventDefault();
    dragOverSlot.value = null;
    const gate = event.dataTransfer?.getData('text/plain') || selectedChip.value;
    if (!gate) return;
    assignGate(slotId, gate);
};

const onClickSlot = (slotId) => {
    if (selectedChip.value) {
        assignGate(slotId, selectedChip.value);
        selectedChip.value = null;
    } else if (slotValues.value[slotId]) {
        emit('play-tone', 'click');
        const copy = { ...slotValues.value };
        delete copy[slotId];
        slotValues.value = copy;
        verifyStatus.value = null;
        feedbackMessage.value = '';
    }
};

const assignGate = (slotId, gate) => {
    emit('play-tone', 'click');
    slotValues.value = { ...slotValues.value, [slotId]: gate };
    verifyStatus.value = null;
    feedbackMessage.value = '';
};

const verifyCircuit = () => {
    const allFilled = mission.value.slots.every((s) => Boolean(slotValues.value[s.id]));
    if (!allFilled) {
        emit('play-tone', 'error');
        verifyStatus.value = 'error';
        feedbackMessage.value = 'Lengkapi seluruh slot gerbang terlebih dahulu sebelum menguji rangkaian.';
        return;
    }

    if (mission.value.validate(slotValues.value)) {
        emit('play-tone', 'success');
        verifyStatus.value = 'success';
        feedbackMessage.value = 'Rangkaian tepat. Susunan gerbang menghasilkan output sesuai syarat studi kasus.';
        emit('mission-completed', currentLevel.value);
    } else {
        emit('play-tone', 'error');
        verifyStatus.value = 'error';
        feedbackMessage.value = `Belum tepat. ${mission.value.hint}`;
    }
};

const nextMission = () => {
    if (currentLevel.value < MISSIONS.length - 1) {
        selectLevel(currentLevel.value + 1);
    } else {
        emit('go-quiz');
    }
};
</script>

<template>
    <div class="space-y-4">
        <!-- Level Selector Tabs -->
        <div class="flex flex-wrap gap-2">
            <button
                v-for="(item, idx) in MISSIONS"
                :key="item.id"
                type="button"
                @click="selectLevel(idx)"
                :class="[
                    'px-3.5 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer flex items-center gap-1.5',
                    currentLevel === idx
                        ? 'bg-[#355982] text-white border-[#355982]'
                        : completedMissions.includes(idx)
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                ]"
            >
                <span>Level {{ idx + 1 }}</span>
                <span v-if="completedMissions.includes(idx)">(Selesai)</span>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left: Board & Drop Zones -->
            <div class="lg:col-span-8 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <span class="px-2 py-0.5 rounded-lg bg-[#eef3f8] text-[#355982] text-[11px] font-bold">
                            Level {{ currentLevel + 1 }} dari {{ MISSIONS.length }}
                        </span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mt-1.5">{{ mission.title }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1">{{ mission.story }}</p>
                    </div>
                    <button
                        type="button"
                        @click="resetSlots"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-100 transition cursor-pointer"
                    >
                        Reset Slot
                    </button>
                </div>

                <div class="rounded-lg bg-white border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700">
                    <span class="font-bold text-slate-500 uppercase tracking-wide block text-[10px] mb-0.5">Syarat Uji Rangkaian</span>
                    <span class="font-semibold text-slate-800">{{ mission.condition }}</span>
                </div>

                <!-- Circuit Preview SVG -->
                <div class="rounded-xl bg-white border border-slate-200 p-3">
                    <svg viewBox="0 0 560 165" class="w-full h-auto block select-none" aria-label="Diagram Sirkuit Misi">
                        <template v-if="mission.diagramType === 'single1in'">
                            <path d="M 100 82 L 220 82" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 320 82 L 440 82" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <rect x="24" y="60" width="80" height="44" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="64" y="87" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Sensor A</text>
                            <rect
                                x="220"
                                y="52"
                                width="100"
                                height="60"
                                rx="10"
                                :fill="slotValues.G1 ? '#eef3f8' : '#ffffff'"
                                :stroke="verifyStatus === 'success' ? '#059669' : '#355982'"
                                stroke-width="2.5"
                                :stroke-dasharray="slotValues.G1 ? '0' : '5 4'"
                            />
                            <text x="270" y="88" text-anchor="middle" font-size="15" font-weight="800" fill="#355982">
                                {{ slotValues.G1 || '?' }}
                            </text>
                            <circle
                                cx="475"
                                cy="82"
                                r="24"
                                :fill="verifyStatus === 'success' ? '#10b981' : '#e2e8f0'"
                                :stroke="verifyStatus === 'success' ? '#047857' : '#94a3b8'"
                                stroke-width="2.5"
                            />
                            <text x="475" y="87" text-anchor="middle" font-size="13" font-weight="800" :fill="verifyStatus === 'success' ? '#ffffff' : '#475569'">Y</text>
                        </template>

                        <template v-else-if="mission.diagramType === 'cascade2'">
                            <path d="M 98 46 L 175 46" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 98 98 L 175 98" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 265 72 L 330 72" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 98 136 L 295 136 L 295 104 L 330 104" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 420 88 L 484 88" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />

                            <rect x="18" y="30" width="80" height="32" rx="7" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="58" y="50" text-anchor="middle" font-size="11" font-weight="700" fill="#334155">Lantai 1 (A)</text>

                            <rect x="18" y="82" width="80" height="32" rx="7" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="58" y="102" text-anchor="middle" font-size="11" font-weight="700" fill="#334155">Lantai 2 (B)</text>

                            <rect x="18" y="120" width="80" height="32" rx="7" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="58" y="140" text-anchor="middle" font-size="11" font-weight="700" fill="#334155">Master (C)</text>

                            <rect
                                x="175"
                                y="42"
                                width="90"
                                height="58"
                                rx="10"
                                :fill="slotValues.G1 ? '#eef3f8' : '#ffffff'"
                                :stroke="verifyStatus === 'success' ? '#059669' : '#355982'"
                                stroke-width="2.5"
                                :stroke-dasharray="slotValues.G1 ? '0' : '5 4'"
                            />
                            <text x="220" y="76" text-anchor="middle" font-size="13" font-weight="800" fill="#355982">
                                G1: {{ slotValues.G1 || '?' }}
                            </text>

                            <rect
                                x="330"
                                y="58"
                                width="90"
                                height="58"
                                rx="10"
                                :fill="slotValues.G2 ? '#eef3f8' : '#ffffff'"
                                :stroke="verifyStatus === 'success' ? '#059669' : '#355982'"
                                stroke-width="2.5"
                                :stroke-dasharray="slotValues.G2 ? '0' : '5 4'"
                            />
                            <text x="375" y="92" text-anchor="middle" font-size="13" font-weight="800" fill="#355982">
                                G2: {{ slotValues.G2 || '?' }}
                            </text>

                            <circle
                                cx="510"
                                cy="88"
                                r="22"
                                :fill="verifyStatus === 'success' ? '#10b981' : '#e2e8f0'"
                                :stroke="verifyStatus === 'success' ? '#047857' : '#94a3b8'"
                                stroke-width="2.5"
                            />
                            <text x="510" y="93" text-anchor="middle" font-size="13" font-weight="800" :fill="verifyStatus === 'success' ? '#ffffff' : '#475569'">Y</text>
                        </template>

                        <template v-else>
                            <path d="M 105 52 L 220 52" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 105 112 L 220 112" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />
                            <path d="M 320 82 L 440 82" :class="['mission-wire', { 'is-high': verifyStatus === 'success' }]" />

                            <rect x="26" y="34" width="80" height="36" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="66" y="57" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Input A</text>

                            <rect x="26" y="94" width="80" height="36" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" />
                            <text x="66" y="117" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Input B</text>

                            <rect
                                x="220"
                                y="47"
                                width="100"
                                height="70"
                                rx="10"
                                :fill="slotValues.G1 ? '#eef3f8' : '#ffffff'"
                                :stroke="verifyStatus === 'success' ? '#059669' : '#355982'"
                                stroke-width="2.5"
                                :stroke-dasharray="slotValues.G1 ? '0' : '5 4'"
                            />
                            <text x="270" y="88" text-anchor="middle" font-size="15" font-weight="800" fill="#355982">
                                {{ slotValues.G1 || '?' }}
                            </text>

                            <circle
                                cx="475"
                                cy="82"
                                r="24"
                                :fill="verifyStatus === 'success' ? '#10b981' : '#e2e8f0'"
                                :stroke="verifyStatus === 'success' ? '#047857' : '#94a3b8'"
                                stroke-width="2.5"
                            />
                            <text x="475" y="87" text-anchor="middle" font-size="13" font-weight="800" :fill="verifyStatus === 'success' ? '#ffffff' : '#475569'">Y</text>
                        </template>
                    </svg>
                </div>

                <!-- Drop Zones -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div
                        v-for="slot in mission.slots"
                        :key="slot.id"
                        @dragover.prevent="dragOverSlot = slot.id"
                        @dragleave="dragOverSlot = null"
                        @drop="onDropSlot($event, slot.id)"
                        @click="onClickSlot(slot.id)"
                        :class="[
                            'rounded-xl border-2 p-4 min-h-[86px] flex flex-col items-center justify-center text-center cursor-pointer transition',
                            verifyStatus === 'success'
                                ? 'border-emerald-500 bg-emerald-50 border-solid'
                                : verifyStatus === 'error'
                                    ? 'border-rose-400 bg-rose-50 border-solid'
                                    : dragOverSlot === slot.id
                                        ? 'border-[#355982] bg-[#eef3f8] border-dashed'
                                        : slotValues[slot.id]
                                            ? 'border-[#355982] bg-[#eef3f8] border-solid'
                                            : 'border-slate-300 bg-white border-dashed hover:border-[#355982]/60'
                        ]"
                    >
                        <span class="text-[11px] font-bold text-slate-500">{{ slot.label }}</span>
                        <strong class="text-sm sm:text-base text-[#355982] mt-1">
                            {{ slotValues[slot.id] || 'Letakkan Gerbang di Sini' }}
                        </strong>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <button
                        type="button"
                        @click="verifyCircuit"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer"
                    >
                        Uji Rangkaian
                    </button>
                    <button
                        v-if="verifyStatus === 'success'"
                        type="button"
                        @click="nextMission"
                        class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs sm:text-sm font-bold transition cursor-pointer"
                    >
                        {{ currentLevel < MISSIONS.length - 1 ? 'Lanjut Level Berikutnya' : 'Lanjut ke Kuis Evaluasi' }}
                    </button>
                </div>

                <div
                    v-if="feedbackMessage"
                    :class="[
                        'rounded-lg px-3.5 py-2.5 text-xs sm:text-sm border font-medium',
                        verifyStatus === 'success'
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                            : 'bg-rose-50 border-rose-200 text-rose-800'
                    ]"
                >
                    {{ feedbackMessage }}
                </div>
            </div>

            <!-- Right: Component Tray -->
            <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Baki Komponen</h4>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Seret gerbang ke slot target, atau ketuk kartu lalu ketuk slot tujuan.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div
                        v-for="gate in mission.tray"
                        :key="gate"
                        draggable="true"
                        @dragstart="onDragStart($event, gate)"
                        @click="selectTrayChip(gate)"
                        :class="[
                            'rounded-lg border p-3 flex flex-col items-center gap-1.5 cursor-grab active:cursor-grabbing select-none transition',
                            selectedChip === gate
                                ? 'border-[#355982] bg-[#eef3f8] ring-2 ring-[#355982]/20'
                                : 'border-slate-200 bg-white hover:border-[#355982]/60'
                        ]"
                    >
                        <span class="px-2.5 py-1 rounded-md bg-[#eef3f8] text-[#355982] text-xs font-extrabold tracking-wide border border-[#355982]/20">
                            {{ gate }}
                        </span>
                        <span class="text-[11px] font-semibold text-slate-600">Gerbang {{ gate }}</span>
                    </div>
                </div>

                <p class="text-[11px] text-slate-500 border-t border-slate-100 pt-2.5">
                    Ketuk slot yang terisi apabila ingin mengosongkannya kembali.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.mission-wire {
    fill: none;
    stroke: #cbd5e1;
    stroke-width: 4;
    stroke-linecap: round;
}

.mission-wire.is-high {
    stroke: #10b981;
    stroke-dasharray: 10 6;
    animation: missionFlow 0.8s linear infinite;
}

@keyframes missionFlow {
    from {
        stroke-dashoffset: 32;
    }
    to {
        stroke-dashoffset: 0;
    }
}
</style>
