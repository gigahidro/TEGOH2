<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    moduleSlug: {
        type: String,
        required: true,
    },
    passingScore: {
        type: Number,
        default: 75,
    },
    questionsByType: {
        type: Object,
        default: () => ({}),
    },
    attempts: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['submitted', 'play-tone', 'go-lab']);

const ASSESSMENT_TABS = [
    { key: 'DIAGNOSTIC', label: 'Pemanasan (Diagnostik)' },
    { key: 'FORMATIVE', label: 'Ronde 1 (Formatif)' },
    { key: 'SUMMATIVE', label: 'Final Boss (Sumatif)' },
];

const activeType = ref('SUMMATIVE');
const currentIndex = ref(0);
const answers = ref({});
const isSubmitting = ref(false);
const submitError = ref('');
const resultData = ref(null);
const showReviewList = ref(false);

const currentQuestions = computed(() => props.questionsByType?.[activeType.value] || []);
const currentQuestion = computed(() => currentQuestions.value[currentIndex.value] || null);
const currentTabMeta = computed(() => ASSESSMENT_TABS.find((t) => t.key === activeType.value));

const answeredCount = computed(() =>
    currentQuestions.value.filter((q) => {
        const val = answers.value[q.id];
        return val !== undefined && val !== null && String(val).trim() !== '';
    }).length
);

// Deteksi simbol gerbang dari teks soal untuk visualisasi kartu soal
const detectedGateHint = computed(() => {
    const txt = (currentQuestion.value?.question_text || '').toUpperCase();
    for (const g of ['NAND', 'XOR', 'AND', 'NOT', 'OR']) {
        if (new RegExp(`\\b${g}\\b`).test(txt)) return g;
    }
    return null;
});

const isBinaryShortQuestion = computed(() => {
    if (!currentQuestion.value || currentQuestion.value.question_type !== 'SHORT_ANSWER') return false;
    const txt = (currentQuestion.value.question_text || '').toLowerCase();
    return txt.includes('0 atau 1') || txt.includes('dilambangkan angka');
});

const rankBadge = computed(() => {
    if (!resultData.value) return null;
    const pct = Number(resultData.value.attempt?.percentage || 0);
    if (pct >= 90) return { rank: 'RANK S', title: 'Master Logika!', cls: 'bg-emerald-500 text-slate-950' };
    if (pct >= props.passingScore) return { rank: 'RANK A', title: 'Misi Tuntas!', cls: 'bg-sky-500 text-slate-950' };
    return { rank: 'RANK B', title: 'Coba Lagi!', cls: 'bg-amber-400 text-slate-950' };
});

const selectAssessmentType = (key) => {
    emit('play-tone', 'click');
    activeType.value = key;
    currentIndex.value = 0;
    answers.value = {};
    resultData.value = null;
    submitError.value = '';
    showReviewList.value = false;
};

const selectOption = (qId, optIdx) => {
    emit('play-tone', 'click');
    answers.value = { ...answers.value, [qId]: optIdx };
};

const updateShortAnswer = (qId, val) => {
    answers.value = { ...answers.value, [qId]: val };
};

const quickPickShort = (qId, val) => {
    emit('play-tone', 'click');
    answers.value = { ...answers.value, [qId]: val };
};

const prevQuestion = () => {
    if (currentIndex.value > 0) {
        emit('play-tone', 'click');
        currentIndex.value -= 1;
    }
};

const nextQuestion = () => {
    if (currentIndex.value < currentQuestions.value.length - 1) {
        emit('play-tone', 'click');
        currentIndex.value += 1;
    }
};

const submitAssessment = async () => {
    submitError.value = '';
    isSubmitting.value = true;
    try {
        const response = await axios.post(route('modules.quiz.submit', props.moduleSlug), {
            assessment_type: activeType.value,
            answers: answers.value,
        });
        resultData.value = response.data;
        showReviewList.value = false;
        emit('play-tone', response.data?.attempt?.is_passed ? 'success' : 'error');
        emit('submitted', response.data);
    } catch (error) {
        submitError.value = error.response?.data?.message || 'Gagal mengirim jawaban. Coba lagi.';
        emit('play-tone', 'error');
    } finally {
        isSubmitting.value = false;
    }
};

const restartAssessment = () => {
    emit('play-tone', 'click');
    currentIndex.value = 0;
    answers.value = {};
    resultData.value = null;
    submitError.value = '';
    showReviewList.value = false;
};
</script>

<template>
    <div class="space-y-4">
        <!-- Challenge Mode Tabs -->
        <div class="flex flex-wrap gap-1.5">
            <button
                v-for="tab in ASSESSMENT_TABS"
                :key="tab.key"
                type="button"
                @click="selectAssessmentType(tab.key)"
                :class="[
                    'px-3 py-2 rounded-lg text-xs font-extrabold border transition cursor-pointer min-h-[40px]',
                    activeType === tab.key
                        ? 'bg-[#355982] text-white border-[#355982]'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Victory / Result Console -->
        <div v-if="resultData" class="rounded-2xl bg-slate-900 border border-slate-800 p-5 sm:p-6 text-slate-100 space-y-5">
            <div class="text-center space-y-2">
                <span
                    v-if="rankBadge"
                    :class="['inline-block px-3.5 py-1 rounded-lg text-xs font-black tracking-wider', rankBadge.cls]"
                >
                    {{ rankBadge.rank }} • {{ rankBadge.title }}
                </span>
                <h3 class="text-xl sm:text-2xl font-extrabold text-white">{{ currentTabMeta?.label }}</h3>
                <p class="text-xs text-slate-400">Batas ketuntasan: {{ passingScore }} • Skor tersimpan ke akun</p>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div class="rounded-xl bg-slate-950 border border-slate-800 p-3.5 text-center">
                    <div :class="['text-2xl font-black', resultData.attempt.is_passed ? 'text-emerald-400' : 'text-amber-400']">
                        {{ resultData.attempt.percentage }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Skor Total</div>
                </div>
                <div class="rounded-xl bg-slate-950 border border-slate-800 p-3.5 text-center">
                    <div class="text-2xl font-black text-white">
                        {{ resultData.attempt.mc_correct }}/{{ resultData.attempt.mc_total }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Pilihan Ganda</div>
                </div>
                <div class="rounded-xl bg-slate-950 border border-slate-800 p-3.5 text-center">
                    <div class="text-2xl font-black text-white">
                        {{ resultData.attempt.short_correct }}/{{ resultData.attempt.short_total }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Isian Singkat</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button
                    type="button"
                    @click="showReviewList = !showReviewList"
                    class="px-4 py-2.5 rounded-xl border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold cursor-pointer min-h-[42px]"
                >
                    {{ showReviewList ? 'Tutup Pembahasan' : `Lihat Pembahasan (${resultData.review.length} Soal)` }}
                </button>
                <button
                    type="button"
                    @click="emit('go-lab')"
                    class="px-4 py-2.5 rounded-xl border border-slate-700 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold cursor-pointer min-h-[42px]"
                >
                    Ke Lab Sirkuit
                </button>
                <button
                    type="button"
                    @click="restartAssessment"
                    class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold cursor-pointer min-h-[42px]"
                >
                    Main Ulang
                </button>
            </div>

            <div v-if="showReviewList" class="space-y-2.5 pt-2 border-t border-slate-800">
                <div
                    v-for="(item, idx) in resultData.review"
                    :key="item.question_id"
                    :class="[
                        'rounded-xl border p-3.5 text-xs space-y-1',
                        item.is_correct ? 'border-emerald-500/40 bg-emerald-950/40' : 'border-rose-500/40 bg-rose-950/40'
                    ]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-400">Ronde {{ idx + 1 }}</span>
                        <span :class="['font-extrabold', item.is_correct ? 'text-emerald-400' : 'text-rose-400']">
                            {{ item.is_correct ? 'BENAR' : 'SALAH' }} ({{ item.points_earned }}/{{ item.points_max }})
                        </span>
                    </div>
                    <p class="font-semibold text-white">{{ item.question_text }}</p>
                    <p class="text-slate-300">
                        Jawaban: <strong>{{ item.user_answer_display }}</strong> • Kunci: <strong class="text-emerald-300">{{ item.correct_answer_display }}</strong>
                    </p>
                    <p v-if="item.explanation" class="text-slate-400">{{ item.explanation }}</p>
                </div>
            </div>
        </div>

        <!-- Active Arcade Question Arena -->
        <div v-else-if="currentQuestion" class="rounded-2xl bg-slate-900 border border-slate-800 p-4 sm:p-6 text-slate-100 space-y-4">
            <!-- Arena HUD -->
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-emerald-400 text-xs font-extrabold border border-slate-700">
                        RONDE {{ currentIndex + 1 }}/{{ currentQuestions.length }}
                    </span>
                    <span :class="[
                        'px-2.5 py-1 rounded-lg text-[11px] font-bold',
                        currentQuestion.question_type === 'MULTIPLE_CHOICE'
                            ? 'bg-sky-500/20 text-sky-300'
                            : 'bg-amber-500/20 text-amber-300'
                    ]">
                        {{ currentQuestion.question_type === 'MULTIPLE_CHOICE' ? 'Pilihan Ganda' : 'Isian Singkat' }}
                    </span>
                </div>
                <span class="text-xs font-bold text-slate-400">
                    Terjawab: <strong class="text-white">{{ answeredCount }}/{{ currentQuestions.length }}</strong>
                </span>
            </div>

            <!-- Round Bar -->
            <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden">
                <div
                    class="h-full bg-emerald-500 transition-all duration-200"
                    :style="{ width: `${Math.round(((currentIndex + 1) / currentQuestions.length) * 100)}%` }"
                ></div>
            </div>

            <!-- Question Prompt + Optional Gate Visual Badge -->
            <div class="rounded-xl bg-slate-950 border border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center gap-4">
                <div v-if="detectedGateHint" class="shrink-0 flex items-center justify-center rounded-lg bg-slate-900 border border-slate-700 px-3 py-2">
                    <span class="text-sm font-black tracking-wider text-sky-400">{{ detectedGateHint }}</span>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-white leading-relaxed">
                    {{ currentQuestion.question_text }}
                </h3>
            </div>

            <!-- Options (Pilihan Ganda) -->
            <div v-if="currentQuestion.question_type === 'MULTIPLE_CHOICE'" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button
                    v-for="(opt, optIdx) in currentQuestion.options"
                    :key="optIdx"
                    type="button"
                    @click="selectOption(currentQuestion.id, optIdx)"
                    :class="[
                        'w-full text-left px-3.5 py-3 rounded-xl border text-xs sm:text-sm flex items-center gap-3 transition cursor-pointer min-h-[50px]',
                        Number(answers[currentQuestion.id]) === optIdx
                            ? 'border-emerald-400 bg-emerald-950/80 text-white font-bold ring-2 ring-emerald-400/30'
                            : 'border-slate-700 bg-slate-800/80 text-slate-200 hover:border-sky-400 hover:bg-slate-800'
                    ]"
                >
                    <span :class="[
                        'w-7 h-7 rounded-lg text-xs font-black flex items-center justify-center shrink-0',
                        Number(answers[currentQuestion.id]) === optIdx
                            ? 'bg-emerald-400 text-slate-950'
                            : 'bg-slate-700 text-slate-300'
                    ]">
                        {{ ['A', 'B', 'C', 'D'][optIdx] || optIdx + 1 }}
                    </span>
                    <span>{{ opt }}</span>
                </button>
            </div>

            <!-- Short Answer (With Binary Quick Tap Chips for Mobile!) -->
            <div v-else class="space-y-2.5">
                <div v-if="isBinaryShortQuestion" class="grid grid-cols-2 gap-2.5">
                    <button
                        v-for="bit in ['0', '1']"
                        :key="bit"
                        type="button"
                        @click="quickPickShort(currentQuestion.id, bit)"
                        :class="[
                            'py-3 rounded-xl border text-base font-black transition cursor-pointer min-h-[50px]',
                            String(answers[currentQuestion.id] ?? '').trim() === bit
                                ? 'border-emerald-400 bg-emerald-500 text-slate-950'
                                : 'border-slate-700 bg-slate-800 text-white hover:border-sky-400'
                        ]"
                    >
                        {{ bit === '0' ? '0 (OFF)' : '1 (ON)' }}
                    </button>
                </div>
                <input
                    type="text"
                    :value="answers[currentQuestion.id] ?? ''"
                    @input="updateShortAnswer(currentQuestion.id, $event.target.value)"
                    placeholder="Ketik jawaban singkat..."
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-3 text-sm font-bold text-white placeholder-slate-500 focus:border-emerald-400 focus:ring-emerald-400 min-h-[46px]"
                />
            </div>

            <div v-if="submitError" class="rounded-xl bg-rose-950/70 border border-rose-500/50 px-3.5 py-2 text-xs text-rose-300 font-semibold">
                {{ submitError }}
            </div>

            <!-- Round Jump Pills -->
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-800">
                <button
                    v-for="(q, idx) in currentQuestions"
                    :key="q.id"
                    type="button"
                    @click="currentIndex = idx"
                    :class="[
                        'w-8 h-8 rounded-lg text-xs font-extrabold border cursor-pointer transition',
                        currentIndex === idx
                            ? 'bg-sky-500 text-slate-950 border-sky-400'
                            : answers[q.id] !== undefined && String(answers[q.id]).trim() !== ''
                                ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'
                                : 'bg-slate-800 text-slate-400 border-slate-700'
                    ]"
                >
                    {{ idx + 1 }}
                </button>
            </div>

            <!-- Action Controls -->
            <div class="flex items-center justify-between gap-2 pt-1">
                <button
                    type="button"
                    :disabled="currentIndex === 0"
                    @click="prevQuestion"
                    class="px-3.5 py-2.5 rounded-xl border border-slate-700 bg-slate-800 text-slate-200 text-xs font-bold hover:bg-slate-700 disabled:opacity-40 cursor-pointer min-h-[42px]"
                >
                    ← Mundur
                </button>
                <div class="flex items-center gap-2">
                    <button
                        v-if="currentIndex < currentQuestions.length - 1"
                        type="button"
                        @click="nextQuestion"
                        class="px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs font-extrabold cursor-pointer transition min-h-[42px]"
                    >
                        Lanjut →
                    </button>
                    <button
                        type="button"
                        :disabled="isSubmitting"
                        @click="submitAssessment"
                        class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold disabled:opacity-50 cursor-pointer transition min-h-[42px]"
                    >
                        {{ isSubmitting ? 'Menilai...' : 'Selesai & Nilai' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Compact Score Log -->
        <div v-if="attempts.length > 0" class="rounded-xl border border-slate-200 bg-white px-4 py-3 flex items-center justify-between gap-2 flex-wrap text-xs">
            <span class="font-bold text-slate-700">Skor Terakhir ({{ attempts[0].assessment_type }}):</span>
            <div class="flex items-center gap-2">
                <span class="font-extrabold text-slate-900">{{ attempts[0].percentage }}</span>
                <span :class="[
                    'px-2 py-0.5 rounded-md font-bold',
                    attempts[0].is_passed ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'
                ]">
                    {{ attempts[0].is_passed ? 'Tuntas' : 'Belum Tuntas' }}
                </span>
            </div>
        </div>
    </div>
</template>
