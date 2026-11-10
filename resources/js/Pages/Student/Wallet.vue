<script setup>
import { ref, computed, onMounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    balance: {
        type: Number,
        default: 0,
    },
    transactions: {
        type: Array,
        default: () => [],
    },
    platformAccounts: {
        type: Array,
        default: () => [],
    },
    userRole: {
        type: String,
        default: 'STUDENT',
    },
    initialTopUpAmount: {
        type: [String, Number],
        default: null,
    },
    openTopUpModal: {
        type: Boolean,
        default: false,
    },
});

// Format Rupiah
const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};

// Filter Mutasi Transaksi
const activeFilter = ref('ALL'); // ALL, IN, OUT
const filteredTransactions = computed(() => {
    if (activeFilter.value === 'ALL') return props.transactions;
    return props.transactions.filter(t => t.direction === activeFilter.value);
});

// Copy Feedback
const copiedIndex = ref(null);
const copyText = (text, idx) => {
    navigator.clipboard.writeText(text);
    copiedIndex.value = idx;
    setTimeout(() => {
        copiedIndex.value = null;
    }, 2000);
};

// Modal Top Up
const showTopUpModal = ref(false);
const topUpForm = useForm({
    amount: '',
    payment_method: 'BANK_BCA',
    bank_name: '',
    bank_account_number: '',
    bank_account_name: '',
    proof_file: null,
});

const previewProofUrl = ref(null);
const handleProofUpload = (e) => {
    const file = e.target.files[0];
    if (file) {
        topUpForm.proof_file = file;
        previewProofUrl.value = URL.createObjectURL(file);
    }
};

const removeProofFile = () => {
    topUpForm.proof_file = null;
    previewProofUrl.value = null;
};

const presetAmounts = [50000, 100000, 200000, 500000, 1000000];
const setPresetAmount = (amt) => {
    topUpForm.amount = amt;
};

const submitTopUp = () => {
    topUpForm.post(route('student.wallet.top_up'), {
        preserveScroll: true,
        onSuccess: () => {
            showTopUpModal.value = false;
            topUpForm.reset();
            previewProofUrl.value = null;
        },
    });
};

// Modal Withdraw
const showWithdrawModal = ref(false);
const withdrawForm = useForm({
    amount: '',
    bank_name: 'BCA',
    bank_account_number: '',
    bank_account_name: '',
});

const banks = [
    'BCA',
    'Bank Mandiri',
    'BRI',
    'BNI',
    'BSI (Bank Syariah Indonesia)',
    'Bank Jago',
    'SeaBank',
];

const withdrawAll = () => {
    withdrawForm.amount = parseInt(props.balance || 0);
};

const submitWithdraw = () => {
    withdrawForm.post(route('student.wallet.withdraw'), {
        preserveScroll: true,
        onSuccess: () => {
            showWithdrawModal.value = false;
            withdrawForm.reset();
        },
    });
};

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(route('dashboard'));
    }
};

onMounted(() => {
    if (props.openTopUpModal) {
        showTopUpModal.value = true;
    }
    if (props.initialTopUpAmount) {
        topUpForm.amount = parseInt(props.initialTopUpAmount);
    }
});
</script>

<template>
    <Head title="Dompet & Saldo Belajar - TEGOH" />

    <AuthenticatedLayout :hide-navigation="true">
        <!-- TOP STICKY APP BAR WITH BACK ARROW BUTTON -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/90 shadow-xs">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="goBack"
                        class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center transition shadow-xs cursor-pointer shrink-0 focus:outline-hidden"
                        title="Kembali"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight truncate">
                            Dompet &amp; Saldo Belajar
                        </h1>
                        <p class="text-[11px] text-slate-500 hidden sm:block truncate">
                            Kelola deposit dana bimbingan dan penarikan saldo aman
                        </p>
                    </div>
                </div>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-xs font-semibold shrink-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="hidden sm:inline">Sistem Saldo Terlindungi Escrow</span>
                    <span class="sm:hidden">Escrow Aman</span>
                </div>
            </div>
        </header>

        <div class="py-6 sm:py-8 bg-[#F8FAFC] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

                <!-- SALDO HERO CARD -->
                <div class="bg-gradient-to-br from-[#355982] to-[#233f61] text-white rounded-2xl p-6 sm:p-8 shadow-sm border border-blue-900/20 relative overflow-hidden">
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-blue-200">
                                Total Saldo Dompet Anda
                            </div>
                            <div class="text-3xl sm:text-4xl font-extrabold tracking-tight mt-1 text-white">
                                {{ formatRupiah(balance) }}
                            </div>
                            <p class="text-xs text-blue-100/90 mt-2 max-w-xl leading-relaxed">
                                Saldo ini dapat langsung digunakan untuk konfirmasi sesi tentor instan tanpa perlu transfer berulang kali saat pemesanan.
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <button
                                type="button"
                                @click="showTopUpModal = true"
                                class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm rounded-lg shadow-xs transition cursor-pointer flex items-center gap-2"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Top Up Saldo (Deposit)</span>
                            </button>

                            <button
                                type="button"
                                @click="showWithdrawModal = true"
                                :disabled="balance < 50000"
                                class="px-4 py-2.5 bg-white/10 hover:bg-white/20 disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold text-xs sm:text-sm rounded-lg border border-white/20 transition cursor-pointer flex items-center gap-2"
                                title="Penarikan saldo minimal Rp 50.000"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Tarik Saldo</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- REKENING RESMI DEPOSIT TEGOH (MANUAL BANK TRANSFER / QRIS) -->
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Rekening Resmi Deposit TEGOH
                            </h2>
                            <p class="text-xs text-slate-500">
                                Lakukan transfer ke salah satu rekening resmi platform di bawah ini, lalu unggah bukti transfer.
                            </p>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-500 self-start sm:self-auto bg-slate-100 px-2.5 py-1 rounded-md">
                            Verifikasi Cepat 5-15 Menit
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                        <div
                            v-for="(acc, idx) in platformAccounts"
                            :key="acc.bank"
                            class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-white hover:border-[#355982]/40 transition space-y-2.5"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#355982] tracking-wider uppercase bg-blue-50 px-2 py-0.5 rounded border border-blue-200/50">
                                    {{ acc.bank }}
                                </span>
                                <span class="text-[11px] text-slate-400 font-medium">Bank Transfer</span>
                            </div>

                            <div>
                                <div class="text-[11px] text-slate-500 font-medium">Nomor Rekening:</div>
                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                    <span class="font-mono text-base font-bold text-slate-900 tracking-wide">
                                        {{ acc.account_number }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="copyText(acc.account_number, idx)"
                                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition cursor-pointer"
                                    >
                                        {{ copiedIndex === idx ? 'Tersalin' : 'Salin' }}
                                    </button>
                                </div>
                            </div>

                            <div class="text-[11px] text-slate-600">
                                Atas Nama: <strong class="font-semibold text-slate-800">{{ acc.account_name }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIWAYAT MUTASI DOMPET (TRANSACTIONS) -->
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">
                                Riwayat Mutasi Dompet
                            </h2>
                            <p class="text-xs text-slate-500">
                                Catatan keluar masuk dana deposit, pembayaran bimbingan, refund, dan penarikan saldo.
                            </p>
                        </div>

                        <!-- Filter Chips -->
                        <div class="grid grid-cols-3 gap-1.5 sm:flex bg-slate-100 p-1 rounded-lg self-start sm:self-auto text-xs font-semibold text-slate-600">
                            <button
                                type="button"
                                @click="activeFilter = 'ALL'"
                                :class="['px-3 py-1.5 rounded-md transition cursor-pointer text-center', activeFilter === 'ALL' ? 'bg-white text-[#355982] shadow-2xs font-bold' : 'hover:text-slate-900']"
                            >
                                Semua ({{ transactions.length }})
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'IN'"
                                :class="['px-3 py-1.5 rounded-md transition cursor-pointer text-center', activeFilter === 'IN' ? 'bg-white text-emerald-700 shadow-2xs font-bold' : 'hover:text-slate-900']"
                            >
                                Masuk (+)
                            </button>
                            <button
                                type="button"
                                @click="activeFilter = 'OUT'"
                                :class="['px-3 py-1.5 rounded-md transition cursor-pointer text-center', activeFilter === 'OUT' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'hover:text-slate-900']"
                            >
                                Keluar (-)
                            </button>
                        </div>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="filteredTransactions.length === 0" class="py-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Belum ada riwayat transaksi</p>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Riwayat top up saldo, pembayaran sesi belajar, dan mutasi lainnya akan muncul di sini.
                        </p>
                        <button
                            type="button"
                            @click="showTopUpModal = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#355982] text-white text-xs font-semibold rounded-lg hover:bg-[#284464] transition cursor-pointer"
                        >
                            <span>Top Up Saldo Sekarang</span>
                        </button>
                    </div>

                    <!-- TRANSACTIONS LIST -->
                    <div v-else class="divide-y divide-slate-100">
                        <div
                            v-for="item in filteredTransactions"
                            :key="item.id"
                            class="py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/50 rounded-lg px-2 transition"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <!-- Direction Indicator Icon -->
                                <div
                                    :class="[
                                        'w-9 h-9 rounded-lg flex items-center justify-center shrink-0 text-sm font-bold',
                                        item.direction === 'IN' ? 'bg-emerald-50 text-emerald-600 border border-emerald-200/60' : 'bg-slate-100 text-slate-700 border border-slate-200'
                                    ]"
                                >
                                    <svg v-if="item.direction === 'IN'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                    <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                                    </svg>
                                </div>

                                <div class="min-w-0">
                                    <div class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                        {{ item.type_label }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                        {{ item.description || item.type }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        {{ new Date(item.created_at).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Amount and Status Badge -->
                            <div class="text-right shrink-0">
                                <div
                                    :class="[
                                        'font-mono text-xs sm:text-sm font-extrabold tracking-tight',
                                        item.direction === 'IN' ? 'text-emerald-600' : 'text-slate-900'
                                    ]"
                                >
                                    {{ item.direction === 'IN' ? '+' : '-' }} {{ formatRupiah(item.amount) }}
                                </div>

                                <div class="mt-1">
                                    <span
                                        v-if="item.status === 'PENDING'"
                                        class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70"
                                    >
                                        Menunggu Verifikasi
                                    </span>
                                    <span
                                        v-else-if="item.status === 'COMPLETED'"
                                        class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70"
                                    >
                                        Berhasil
                                    </span>
                                    <span
                                        v-else-if="item.status === 'REJECTED'"
                                        class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70"
                                        :title="item.admin_notes || 'Ditolak admin'"
                                    >
                                        Ditolak
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200"
                                    >
                                        {{ item.status }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL TOP UP SALDO (DEPOSIT)                             -->
        <!-- ======================================================== -->
        <div v-if="showTopUpModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Top Up Saldo Dompet</h3>
                        <p class="text-xs text-slate-500">Transfer dana deposit ke rekening TEGOH dan unggah bukti transfer.</p>
                    </div>
                    <button
                        type="button"
                        @click="showTopUpModal = false"
                        class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitTopUp" class="space-y-4">
                    <!-- Preset Nominal -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pilih Nominal Deposit
                        </label>
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-1.5">
                            <button
                                v-for="preset in presetAmounts"
                                :key="preset"
                                type="button"
                                @click="setPresetAmount(preset)"
                                :class="[
                                    'py-2 text-xs font-semibold rounded-lg border transition cursor-pointer text-center',
                                    topUpForm.amount == preset ? 'border-[#355982] bg-blue-50 text-[#355982] font-bold' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                {{ preset / 1000 }}rb
                            </button>
                        </div>
                    </div>

                    <!-- Input Nominal Manual -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nominal Lainnya (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            v-model="topUpForm.amount"
                            placeholder="Contoh: 150000"
                            min="10000"
                            step="1000"
                            required
                            class="w-full text-xs sm:text-sm font-semibold border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                        />
                        <p v-if="topUpForm.errors.amount" class="text-xs text-rose-500 mt-1">{{ topUpForm.errors.amount }}</p>
                    </div>

                    <!-- Pilihan Bank Tujuan Transfer -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tujuan Transfer Bank TEGOH <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border text-xs font-semibold cursor-pointer transition',
                                    topUpForm.payment_method === 'BANK_BCA' ? 'border-[#355982] bg-blue-50/50 text-[#355982]' : 'border-slate-200 bg-white text-slate-700'
                                ]"
                            >
                                <input type="radio" value="BANK_BCA" v-model="topUpForm.payment_method" class="sr-only" />
                                <span class="w-3.5 h-3.5 rounded-full border border-slate-300 flex items-center justify-center shrink-0">
                                    <span v-if="topUpForm.payment_method === 'BANK_BCA'" class="w-2 h-2 rounded-full bg-[#355982]"></span>
                                </span>
                                <span>BCA (8720192831)</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border text-xs font-semibold cursor-pointer transition',
                                    topUpForm.payment_method === 'BANK_MANDIRI' ? 'border-[#355982] bg-blue-50/50 text-[#355982]' : 'border-slate-200 bg-white text-slate-700'
                                ]"
                            >
                                <input type="radio" value="BANK_MANDIRI" v-model="topUpForm.payment_method" class="sr-only" />
                                <span class="w-3.5 h-3.5 rounded-full border border-slate-300 flex items-center justify-center shrink-0">
                                    <span v-if="topUpForm.payment_method === 'BANK_MANDIRI'" class="w-2 h-2 rounded-full bg-[#355982]"></span>
                                </span>
                                <span>Mandiri (1370018293012)</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border text-xs font-semibold cursor-pointer transition',
                                    topUpForm.payment_method === 'BANK_BRI' ? 'border-[#355982] bg-blue-50/50 text-[#355982]' : 'border-slate-200 bg-white text-slate-700'
                                ]"
                            >
                                <input type="radio" value="BANK_BRI" v-model="topUpForm.payment_method" class="sr-only" />
                                <span class="w-3.5 h-3.5 rounded-full border border-slate-300 flex items-center justify-center shrink-0">
                                    <span v-if="topUpForm.payment_method === 'BANK_BRI'" class="w-2 h-2 rounded-full bg-[#355982]"></span>
                                </span>
                                <span>BRI (034101002345501)</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border text-xs font-semibold cursor-pointer transition',
                                    topUpForm.payment_method === 'QRIS' ? 'border-[#355982] bg-blue-50/50 text-[#355982]' : 'border-slate-200 bg-white text-slate-700'
                                ]"
                            >
                                <input type="radio" value="QRIS" v-model="topUpForm.payment_method" class="sr-only" />
                                <span class="w-3.5 h-3.5 rounded-full border border-slate-300 flex items-center justify-center shrink-0">
                                    <span v-if="topUpForm.payment_method === 'QRIS'" class="w-2 h-2 rounded-full bg-[#355982]"></span>
                                </span>
                                <span>QRIS TEGOH</span>
                            </label>
                        </div>
                    </div>

                    <!-- Nama Pengirim (Opsional tapi membantu verifikasi) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Nama Pengirim Transfer
                            </label>
                            <input
                                type="text"
                                v-model="topUpForm.bank_account_name"
                                placeholder="Nama rekening pengirim"
                                class="w-full text-xs font-medium border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Bank Pengirim
                            </label>
                            <input
                                type="text"
                                v-model="topUpForm.bank_name"
                                placeholder="Contoh: BCA, Mandiri, GoPay"
                                class="w-full text-xs font-medium border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                            />
                        </div>
                    </div>

                    <!-- Upload Bukti Transfer -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Foto Bukti Transfer (Struk / Tangkapan Layar) <span class="text-rose-500">*</span>
                        </label>

                        <div v-if="previewProofUrl" class="relative rounded-xl border border-slate-200 p-2 bg-slate-50 flex items-center justify-between">
                            <img :src="previewProofUrl" alt="Preview Bukti Transfer" class="h-20 w-24 object-cover rounded-lg border border-slate-200" />
                            <div class="flex-1 px-3 text-xs text-slate-600 truncate font-medium">
                                {{ topUpForm.proof_file?.name }}
                            </div>
                            <button
                                type="button"
                                @click="removeProofFile"
                                class="px-2.5 py-1 text-xs text-rose-600 font-semibold rounded-md border border-rose-200 bg-white hover:bg-rose-50 cursor-pointer"
                            >
                                Ganti
                            </button>
                        </div>

                        <div v-else class="border-2 border-dashed border-slate-200 rounded-xl p-4 text-center hover:border-[#355982] transition bg-slate-50/50">
                            <input
                                type="file"
                                id="proof_file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="handleProofUpload"
                                required
                                class="sr-only"
                            />
                            <label for="proof_file" class="cursor-pointer block">
                                <svg class="w-8 h-8 text-slate-400 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-xs font-semibold text-[#355982]">Pilih Foto Bukti Transfer</span>
                                <span class="block text-[11px] text-slate-400 mt-0.5">JPG, PNG, atau WEBP (Maksimal 5MB)</span>
                            </label>
                        </div>
                        <p v-if="topUpForm.errors.proof_file" class="text-xs text-rose-500 mt-1">{{ topUpForm.errors.proof_file }}</p>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showTopUpModal = false"
                            class="px-4 py-2.5 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="topUpForm.processing"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold rounded-lg transition cursor-pointer shadow-xs"
                        >
                            <span v-if="topUpForm.processing">Mengirim Permohonan...</span>
                            <span v-else>Kirim Bukti Top Up</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL TARIK SALDO (WITHDRAW)                             -->
        <!-- ======================================================== -->
        <div v-if="showWithdrawModal" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Penarikan Saldo Dompet</h3>
                        <p class="text-xs text-slate-500">Tarik dana dompet Anda ke rekening bank pribadi.</p>
                    </div>
                    <button
                        type="button"
                        @click="showWithdrawModal = false"
                        class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-3 bg-blue-50/70 border border-blue-200/60 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-slate-600 font-medium">Saldo Tersedia:</span>
                    <strong class="font-bold text-[#355982] text-sm">{{ formatRupiah(balance) }}</strong>
                </div>

                <form @submit.prevent="submitWithdraw" class="space-y-4">
                    <!-- Nominal Penarikan -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-slate-700">
                                Nominal Penarikan (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <button
                                type="button"
                                @click="withdrawAll"
                                class="text-[11px] font-bold text-[#355982] hover:underline cursor-pointer"
                            >
                                Tarik Semua Saldo
                            </button>
                        </div>
                        <input
                            type="number"
                            v-model="withdrawForm.amount"
                            placeholder="Minimal 50.000"
                            min="50000"
                            :max="balance"
                            required
                            class="w-full text-xs sm:text-sm font-semibold border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                        />
                        <p v-if="withdrawForm.errors.amount" class="text-xs text-rose-500 mt-1">{{ withdrawForm.errors.amount }}</p>
                    </div>

                    <!-- Bank Tujuan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Bank Tujuan Transfer <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="withdrawForm.bank_name"
                            required
                            class="w-full text-xs sm:text-sm font-medium border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                        >
                            <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                        </select>
                        <p v-if="withdrawForm.errors.bank_name" class="text-xs text-rose-500 mt-1">{{ withdrawForm.errors.bank_name }}</p>
                    </div>

                    <!-- Nomor Rekening -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nomor Rekening Bank <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="withdrawForm.bank_account_number"
                            placeholder="Nomor rekening tujuan transfer"
                            required
                            class="w-full text-xs sm:text-sm font-semibold border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                        />
                        <p v-if="withdrawForm.errors.bank_account_number" class="text-xs text-rose-500 mt-1">{{ withdrawForm.errors.bank_account_number }}</p>
                    </div>

                    <!-- Nama Pemilik Rekening -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nama Pemilik Rekening (Sesuai Buku Tabungan) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="withdrawForm.bank_account_name"
                            placeholder="Nama pemilik rekening lengkap"
                            required
                            class="w-full text-xs sm:text-sm font-semibold border border-slate-200 rounded-lg p-2.5 focus:border-[#355982] focus:ring-1 focus:ring-[#355982]"
                        />
                        <p v-if="withdrawForm.errors.bank_account_name" class="text-xs text-rose-500 mt-1">{{ withdrawForm.errors.bank_account_name }}</p>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showWithdrawModal = false"
                            class="px-4 py-2.5 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-50 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="withdrawForm.processing"
                            class="px-5 py-2.5 bg-[#355982] hover:bg-[#284464] disabled:opacity-50 text-white text-xs font-bold rounded-lg transition cursor-pointer shadow-xs"
                        >
                            <span v-if="withdrawForm.processing">Memproses Penarikan...</span>
                            <span v-else>Ajukan Penarikan Dana</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
