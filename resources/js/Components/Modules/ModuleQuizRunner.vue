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
    { key: 'DIAGNOSTIC', label: 'Asesmen Awal (Diagnostik)', desc: 'Cek kesiapan prasyarat IPO & biner.' },
    { key: 'FORMATIVE', label: 'Kuis Formatif (Pertemuan 1)', desc: 'Evaluasi TP 1: IPO, AND, OR, NOT.' },
    { key: 'SUMMATIVE', label: 'Asesmen Sumatif (Lengkap)', desc: '8 Pilihan Ganda + 4 Isian Singkat (batas tuntas 75).' },
];

const activeType = ref('SUMMATIVE');
const currentIndex = ref(0);
const answers = ref({});
const isSubmitting = ref(false);
const submitError = ref('');
const resultData = ref(null);

const currentQuestions = computed(() => props.questionsByType?.[activeType.value] || []);
const currentQuestion = computed(() => currentQuestions.value[currentIndex.value] || null);
const currentTabMeta = computed(() => ASSESSMENT_TABS.find((t) => t.key === activeType.value));

const answeredCount = computed(() =>
    currentQuestions.value.filter((q) => {
        const val = answers.value[q.id];
        return val !== undefined && val !== null && String(val).trim() !== '';
    }).length
);

const selectAssessmentType = (key) => {
    emit('play-tone', 'click');
    activeType.value = key;
    currentIndex.value = 0;
    answers.value = {};
    resultData.value = null;
    submitError.value = '';
};

const selectOption = (qId, optIdx) => {
    emit('play-tone', 'click');
    answers.value = { ...answers.value, [qId]: optIdx };
};

const updateShortAnswer = (qId, val) => {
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
        emit('play-tone', response.data?.attempt?.is_passed ? 'success' : 'error');
        emit('submitted', response.data);
    } catch (error) {
        submitError.value = error.response?.data?.message || 'Gagal mengirim jawaban evaluasi. Silakan coba lagi.';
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
};
</script>

<template>
    <div class="space-y-5">
        <!-- Assessment Mode Switcher -->
        <div class="flex flex-wrap gap-2">
            <button
                v-for="tab in ASSESSMENT_TABS"
                :key="tab.key"
                type="button"
                @click="selectAssessmentType(tab.key)"
                :class="[
                    'px-3.5 py-2 rounded-lg text-xs font-bold border transition cursor-pointer',
                    activeType === tab.key
                        ? 'bg-[#355982] text-white border-[#355982]'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                ]"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Quiz Result View -->
        <div v-if="resultData" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6 space-y-5">
            <div class="text-center space-y-2">
                <span :class="[
                    'inline-block px-3 py-1 rounded-lg text-xs font-bold',
                    resultData.attempt.is_passed
                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                        : 'bg-amber-50 text-amber-800 border border-amber-200'
                ]">
                    {{ resultData.attempt.is_passed ? 'Tujuan Pembelajaran Tercapai' : 'Perlu Latihan / Remedial' }}
                </span>
                <h3 class="text-xl font-extrabold text-slate-900">Hasil {{ currentTabMeta?.label }}</h3>
                <p class="text-xs sm:text-sm text-slate-600">
                    Batas ketuntasan modul adalah {{ passingScore }}. Skor otomatis tersimpan ke akun Anda.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                    <div :class="['text-2xl font-extrabold', resultData.attempt.is_passed ? 'text-emerald-600' : 'text-amber-600']">
                        {{ resultData.attempt.percentage }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">Nilai Akhir (0–100)</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                    <div class="text-2xl font-extrabold text-slate-900">
                        {{ resultData.attempt.mc_correct }}/{{ resultData.attempt.mc_total }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">Pilihan Ganda Benar</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                    <div class="text-2xl font-extrabold text-slate-900">
                        {{ resultData.attempt.short_correct }}/{{ resultData.attempt.short_total }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">Isian Singkat Benar</div>
                </div>
            </div>

            <!-- Per-Question Review -->
            <div class="space-y-2.5 border-t border-slate-100 pt-4">
                <h4 class="text-sm font-bold text-slate-900">Pembahasan Soal</h4>
                <div
                    v-for="(item, idx) in resultData.review"
                    :key="item.question_id"
                    :class="[
                        'rounded-xl border p-3.5 text-xs sm:text-sm space-y-1',
                        item.is_correct ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-200 bg-rose-50/40'
                    ]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-slate-500">
                            Soal {{ idx + 1 }} • {{ item.question_type === 'MULTIPLE_CHOICE' ? 'Pilihan Ganda' : 'Isian Singkat' }}
                            <template v-if="item.tp_code"> ({{ item.tp_code }})</template>
                        </span>
                        <span :class="[
                            'px-2 py-0.5 rounded-md text-[11px] font-bold',
                            item.is_correct ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'
                        ]">
                            {{ item.is_correct ? 'Benar' : 'Salah' }} ({{ item.points_earned }}/{{ item.points_max }})
                        </span>
                    </div>
                    <p class="font-semibold text-slate-900">{{ item.question_text }}</p>
                    <p class="text-xs text-slate-600">
                        Jawaban Anda: <strong>{{ item.user_answer_display }}</strong> • Kunci: <strong>{{ item.correct_answer_display }}</strong>
                    </p>
                    <p v-if="item.explanation" class="text-xs text-slate-700 pt-0.5">{{ item.explanation }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
                <button
                    type="button"
                    @click="emit('go-lab')"
                    class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs sm:text-sm font-semibold hover:bg-slate-50 transition cursor-pointer"
                >
                    Kembali ke Lab Simulasi
                </button>
                <button
                    type="button"
                    @click="restartAssessment"
                    class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs sm:text-sm font-bold transition cursor-pointer"
                >
                    Ulangi Asesmen Ini
                </button>
            </div>
        </div>

        <!-- Active Quiz Runner -->
        <div v-else-if="currentQuestion" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div class="flex items-center gap-2">
                    <span :class="[
                        'px-2.5 py-1 rounded-lg text-[11px] font-bold',
                        currentQuestion.question_type === 'MULTIPLE_CHOICE'
                            ? 'bg-[#eef3f8] text-[#355982]'
                            : 'bg-amber-50 text-amber-800'
                    ]">
                        {{ currentQuestion.question_type === 'MULTIPLE_CHOICE' ? 'Pilihan Ganda' : 'Isian Singkat' }}
                    </span>
                    <span v-if="currentQuestion.tp_code" class="text-xs font-semibold text-slate-500">
                        {{ currentQuestion.tp_code }}
                    </span>
                </div>
                <span class="text-xs font-bold text-slate-600">
                    Soal {{ currentIndex + 1 }} dari {{ currentQuestions.length }} ({{ answeredCount }} terjawab)
                </span>
            </div>

            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div
                    class="h-full bg-[#355982] transition-all duration-200"
                    :style="{ width: `${Math.round(((currentIndex + 1) / currentQuestions.length) * 100)}%` }"
                ></div>
            </div>

            <h3 class="text-base font-bold text-slate-900 leading-relaxed">
                {{ currentQuestion.question_text }}
            </h3>

            <!-- Pilihan Ganda -->
            <div v-if="currentQuestion.question_type === 'MULTIPLE_CHOICE'" class="space-y-2.5">
                <button
                    v-for="(opt, optIdx) in currentQuestion.options"
                    :key="optIdx"
                    type="button"
                    @click="selectOption(currentQuestion.id, optIdx)"
                    :class="[
                        'w-full text-left px-4 py-3 rounded-lg border text-sm flex items-center gap-3 transition cursor-pointer',
                        Number(answers[currentQuestion.id]) === optIdx
                            ? 'border-[#355982] bg-[#eef3f8] text-slate-900 font-semibold'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-[#355982]/50 hover:bg-slate-50'
                    ]"
                >
                    <span :class="[
                        'w-6 h-6 rounded-md text-xs font-bold flex items-center justify-center shrink-0',
                        Number(answers[currentQuestion.id]) === optIdx
                            ? 'bg-[#355982] text-white'
                            : 'bg-slate-100 text-slate-600'
                    ]">
                        {{ ['A', 'B', 'C', 'D'][optIdx] || optIdx + 1 }}
                    </span>
                    <span>{{ opt }}</span>
                </button>
            </div>

            <!-- Isian Singkat -->
            <div v-else>
                <input
                    type="text"
                    :value="answers[currentQuestion.id] ?? ''"
                    @input="updateShortAnswer(currentQuestion.id, $event.target.value)"
                    placeholder="Ketik jawaban singkat Anda..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#355982] focus:ring-[#355982]"
                />
            </div>

            <div v-if="submitError" class="rounded-lg bg-rose-50 border border-rose-200 px-3.5 py-2 text-xs text-rose-700 font-medium">
                {{ submitError }}
            </div>

            <!-- Question Navigation Dots -->
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                <button
                    v-for="(q, idx) in currentQuestions"
                    :key="q.id"
                    type="button"
                    @click="currentIndex = idx"
                    :class="[
                        'w-7 h-7 rounded-md text-xs font-bold border cursor-pointer transition',
                        currentIndex === idx
                            ? 'bg-[#355982] text-white border-[#355982]'
                            : answers[q.id] !== undefined && String(answers[q.id]).trim() !== ''
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-white text-slate-600 border-slate-200'
                    ]"
                >
                    {{ idx + 1 }}
                </button>
            </div>

            <div class="flex items-center justify-between gap-2 pt-2">
                <button
                    type="button"
                    :disabled="currentIndex === 0"
                    @click="prevQuestion"
                    class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                >
                    Sebelumnya
                </button>
                <div class="flex items-center gap-2">
                    <button
                        v-if="currentIndex < currentQuestions.length - 1"
                        type="button"
                        @click="nextQuestion"
                        class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#25405f] text-white text-xs font-bold cursor-pointer transition"
                    >
                        Soal Berikutnya
                    </button>
                    <button
                        type="button"
                        :disabled="isSubmitting"
                        @click="submitAssessment"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold disabled:opacity-50 cursor-pointer transition"
                    >
                        {{ isSubmitting ? 'Menilai...' : 'Kirim & Nilai Jawaban' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Attempts History -->
        <div v-if="attempts.length > 0" class="rounded-xl border border-slate-200 bg-white p-4 space-y-2.5">
            <h4 class="text-sm font-bold text-slate-900">Riwayat Nilai Evaluasi Anda</h4>
            <div class="divide-y divide-slate-100">
                <div
                    v-for="att in attempts"
                    :key="att.id"
                    class="py-2 flex items-center justify-between gap-3 text-xs"
                >
                    <div>
                        <span class="font-bold text-slate-800">{{ att.assessment_type }}</span>
                        <span class="text-slate-500 ml-2">
                            PG: {{ att.mc_correct }}/{{ att.mc_total }} • Isian: {{ att.short_correct }}/{{ att.short_total }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-slate-900">{{ att.percentage }}</span>
                        <span :class="[
                            'px-2 py-0.5 rounded-md text-[11px] font-bold',
                            att.is_passed ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'
                        ]">
                            {{ att.is_passed ? 'Tuntas' : 'Belum Tuntas' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
