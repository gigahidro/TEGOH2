<script setup>
import { ref, watch, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    payouts: Array,
});

const showProofModal = ref(false);
const activeProof = ref(null);

watch(showProofModal, (isOpen) => {
    if (typeof document !== 'undefined') {
        if (isOpen) {
            document.body.style.overflow = 'hidden';
            document.documentElement.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
            document.documentElement.style.overflow = '';
        }
    }
});

onUnmounted(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
        document.documentElement.style.overflow = '';
    }
});

const openProofModal = (payout) => {
    activeProof.value = payout;
    showProofModal.value = true;
};

const closeProofModal = () => {
    showProofModal.value = false;
    activeProof.value = null;
};

const form = useForm({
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

const setAmount = (val) => {
    if (val === 'ALL') {
        form.amount = parseInt(props.profile?.wallet_balance || 0);
    } else {
        form.amount = val;
    }
};

const submit = () => {
    form.post(route('tutor.payouts.request'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('amount', 'bank_account_number');
        }
    });
};

const statusBadge = (status) => {
    switch (status) {
        case 'PENDING':
            return { label: 'Menunggu Verifikasi Admin', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' };
        case 'COMPLETED':
            return { label: 'Berhasil Ditransfer', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' };
        case 'REJECTED':
            return { label: 'Ditolak', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' };
        default:
            return { label: status, bg: 'bg-slate-100', text: 'text-slate-700', border: 'border-slate-200' };
    }
};
</script>

<template>
    <Head title="Dompet & Penarikan Dana - TEGOH" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('profile.show')"
                    class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0 inline-flex items-center justify-center cursor-pointer focus:outline-hidden"
                    title="Kembali ke Profil"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-bold leading-tight text-slate-800">
                        Dompet &amp; Penarikan Dana
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelola saldo dompet bimbingan Anda dan ajukan pencairan ke rekening bank lokal
                    </p>
                </div>
            </div>
        </template>

        <div class="min-h-screen bg-[#F8FAFC] pb-24 text-slate-800 font-sans">
            <div class="max-w-4xl mx-auto px-4 pt-6 sm:px-6 lg:px-8 space-y-6">

                <!-- Alert Feedback -->
                <div
                    v-if="$page.props.flash?.success"
                    class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center gap-3"
                >
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $page.props.flash.success }}</span>
                </div>

                <!-- Balance Summary & Payout Policy -->
                <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                        <!-- Left: Balance Info -->
                        <div class="md:col-span-7">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Saldo Dompet Tersedia
                            </span>
                            <div class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-1 tracking-tight">
                                Rp {{ parseInt(profile?.wallet_balance || 0).toLocaleString('id-ID') }}
                            </div>
                            <div class="flex items-center gap-2 mt-2.5 text-xs text-slate-500">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>Dana otomatis bertambah setiap kali sesi bimbingan diselesaikan oleh Anda dan murid.</span>
                            </div>
                            <div class="mt-3 flex items-center gap-2">
                                <Link
                                    :href="route('student.wallet', { topup: 1 })"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Top Up Deposit</span>
                                </Link>
                                <Link
                                    :href="route('student.wallet')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition"
                                >
                                    <span>Riwayat Mutasi Lengkap</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Right: Withdrawal Rules Strip -->
                        <div class="md:col-span-5 border-t md:border-t-0 md:border-l border-slate-200 pt-4 md:pt-0 md:pl-6 text-xs text-slate-600 space-y-2">
                            <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-[#355982] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Ketentuan Penarikan Dana
                            </div>
                            <ul class="space-y-1.5 text-slate-500">
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>Minimal penarikan <strong class="text-slate-700">Rp 50.000</strong></span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>Bebas biaya transfer platform</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span>Diproses dalam waktu <strong class="text-slate-700">1x24 jam kerja</strong></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Form Penarikan Dana -->
                <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs">
                    <div class="mb-5 pb-4 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Form Pengajuan Penarikan Saldo</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pastikan rekening tujuan atas nama Anda sesuai dengan identitas profil tentor.</p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bank Tujuan</label>
                                <select
                                    v-model="form.bank_name"
                                    class="w-full text-xs sm:text-sm font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] bg-white py-2.5 transition-colors"
                                    required
                                >
                                    <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                                </select>
                                <p v-if="form.errors.bank_name" class="text-rose-600 text-xs mt-1.5">{{ form.errors.bank_name }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Rekening</label>
                                <input
                                    type="text"
                                    v-model="form.bank_account_number"
                                    placeholder="Contoh: 1234567890"
                                    class="w-full text-xs sm:text-sm font-mono font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] bg-white py-2.5 transition-colors"
                                    required
                                />
                                <p v-if="form.errors.bank_account_number" class="text-rose-600 text-xs mt-1.5">{{ form.errors.bank_account_number }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Pemilik Rekening</label>
                                <input
                                    type="text"
                                    v-model="form.bank_account_name"
                                    placeholder="Sesuai buku rekening"
                                    class="w-full text-xs sm:text-sm font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] bg-white py-2.5 transition-colors"
                                    required
                                />
                                <p v-if="form.errors.bank_account_name" class="text-rose-600 text-xs mt-1.5">{{ form.errors.bank_account_name }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Penarikan (Rp)</label>
                                <input
                                    type="number"
                                    v-model="form.amount"
                                    :max="parseInt(profile?.wallet_balance || 0)"
                                    min="50000"
                                    step="10000"
                                    placeholder="Min. 50.000"
                                    class="w-full text-xs sm:text-sm font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] bg-white py-2.5 transition-colors"
                                    required
                                />
                                
                                <!-- Quick Amount Chips -->
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <button
                                        type="button"
                                        @click="setAmount(50000)"
                                        class="px-2.5 py-1 text-[11px] font-medium rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer"
                                    >
                                        Rp 50.000
                                    </button>
                                    <button
                                        type="button"
                                        @click="setAmount(100000)"
                                        class="px-2.5 py-1 text-[11px] font-medium rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer"
                                    >
                                        Rp 100.000
                                    </button>
                                    <button
                                        type="button"
                                        @click="setAmount('ALL')"
                                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md bg-blue-50 text-[#355982] border border-blue-200 hover:bg-blue-100/70 transition-colors cursor-pointer"
                                    >
                                        Tarik Semua Saldo
                                    </button>
                                </div>
                                <p v-if="form.errors.amount" class="text-rose-600 text-xs mt-1.5">{{ form.errors.amount }}</p>
                            </div>
                        </div>

                        <div class="pt-3 flex justify-end">
                            <button
                                type="submit"
                                :disabled="form.processing || parseInt(profile?.wallet_balance || 0) < 50000"
                                class="px-6 py-2.5 bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm rounded-lg shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-2 cursor-pointer"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="animate-spin -ml-0.5 mr-1.5 h-4 w-4 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>{{ form.processing ? 'Memproses Pengajuan...' : 'Kirim Pengajuan Penarikan' }}</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Riwayat Penarikan Dana -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="p-5 sm:px-6 border-b border-slate-200 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Riwayat Penarikan Dana</h2>
                        <span class="text-xs text-slate-500 font-medium">
                            {{ payouts?.length || 0 }} Transaksi
                        </span>
                    </div>

                    <div v-if="!payouts || payouts.length === 0" class="p-10 text-center">
                        <svg class="w-10 h-10 text-slate-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <p class="text-xs text-slate-500">Belum ada riwayat penarikan dana.</p>
                    </div>

                    <div v-else class="divide-y divide-slate-100">
                        <div
                            v-for="payout in payouts"
                            :key="payout.id"
                            class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/50 transition-colors"
                        >
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <span class="font-bold text-slate-900 text-base">
                                        Rp {{ parseInt(payout.amount).toLocaleString('id-ID') }}
                                    </span>
                                    <span :class="['px-2.5 py-0.5 rounded-md text-[11px] font-semibold border', statusBadge(payout.status).bg, statusBadge(payout.status).text, statusBadge(payout.status).border]">
                                        {{ statusBadge(payout.status).label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">
                                    Tujuan: <span class="font-semibold text-slate-800">{{ payout.bank_name }}</span> &bull; {{ payout.bank_account_number }} a.n {{ payout.bank_account_name }}
                                </p>
                                <div v-if="payout.rejection_note" class="mt-2 text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg p-2.5">
                                    <strong class="font-semibold">Catatan Admin:</strong> {{ payout.rejection_note }}
                                </div>
                            </div>
                            <div class="text-xs text-slate-500 sm:text-right shrink-0 space-y-1">
                                <div>Diajukan: {{ new Date(payout.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}</div>
                                <div v-if="payout.processed_at" class="text-emerald-700 font-medium">
                                    Diproses: {{ new Date(payout.processed_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                                </div>
                                <div v-if="payout.reference_number" class="text-[11px] text-slate-600 font-mono">
                                    Ref: {{ payout.reference_number }}
                                </div>
                                <div v-if="payout.proof_full_url || payout.proof_url" class="pt-1">
                                    <button
                                        type="button"
                                        @click="openProofModal(payout)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 transition shadow-2xs cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Lihat Bukti Transfer</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- MODAL BUKTI TRANSFER PENCAIRAN -->
        <div
            v-if="showProofModal && activeProof"
            @click.self="closeProofModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 border border-slate-100">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Bukti Transfer Pencairan Dana</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Transfer resmi dari Admin TEGOH ke rekening Anda
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeProofModal"
                        class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Info Ringkas -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Nominal:</span>
                        <strong class="text-emerald-700 font-bold text-sm">Rp {{ parseInt(activeProof.amount).toLocaleString('id-ID') }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tujuan:</span>
                        <span class="font-medium text-slate-800">{{ activeProof.bank_name }} - {{ activeProof.bank_account_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Penerima:</span>
                        <span class="font-medium text-slate-800">{{ activeProof.bank_account_name }}</span>
                    </div>
                    <div v-if="activeProof.reference_number" class="flex justify-between">
                        <span class="text-slate-500">No. Referensi / TRX:</span>
                        <span class="font-mono font-semibold text-slate-800">{{ activeProof.reference_number }}</span>
                    </div>
                </div>

                <!-- Foto Bukti Transfer -->
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100 flex items-center justify-center p-2 min-h-48 max-h-[60vh]">
                    <img
                        :src="activeProof.proof_full_url || ('/storage/' + activeProof.proof_url)"
                        alt="Bukti Transfer Pencairan"
                        class="max-h-[55vh] w-auto max-w-full object-contain rounded-lg shadow-2xs"
                    />
                </div>

                <!-- Footer Tombol -->
                <div class="flex items-center justify-end gap-2 pt-2">
                    <a
                        :href="activeProof.proof_full_url || ('/storage/' + activeProof.proof_url)"
                        target="_blank"
                        class="px-3.5 py-2 text-xs font-semibold rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 transition"
                    >
                        Buka Gambar Penuh ↗
                    </a>
                    <button
                        type="button"
                        @click="closeProofModal"
                        class="px-4 py-2 bg-[#355982] hover:bg-[#284464] text-white text-xs font-semibold rounded-lg transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
