<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    payouts: Array,
});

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
        form.amount = parseInt(props.profile.wallet_balance);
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
    <Head title="Tarik Dana Dompet Tentor" />

    <AuthenticatedLayout>
        <div class="bg-[#6981A4] pt-8 pb-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('dashboard')" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-4 transition">
                    &larr; Kembali ke Dashboard
                </Link>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black text-white">Dompet &amp; Penarikan Dana</h1>
                        <p class="text-white/80 text-sm mt-1">Cairkan pendapatan hasil mengajar Anda ke rekening bank lokal.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6">
            <!-- Balance Banner -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-6 relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-36 h-36 bg-green-500/5 rounded-full pointer-events-none"></div>
                <div class="relative z-10">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Saldo Dompet Tersedia</span>
                    <div class="text-3xl sm:text-4xl font-black text-slate-800 mt-1">
                        Rp {{ parseInt(profile.wallet_balance).toLocaleString('id-ID') }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5 flex items-center gap-1.5">
                        <span class="inline-block w-2 h-2 rounded-full bg-green-500"></span>
                        Dana otomatis bertambah setiap kali murid &amp; Anda menyelesaikan sesi bimbingan.
                    </p>
                </div>
                <div class="relative z-10 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-xs text-slate-600 max-w-xs">
                    <div class="font-bold text-slate-700 mb-1">Informasi Penarikan:</div>
                    <ul class="space-y-1 list-disc list-inside text-slate-500">
                        <li>Minimal penarikan: <strong>Rp 50.000</strong></li>
                        <li>Bebas biaya transfer platform</li>
                        <li>Diproses dalam 1x24 jam kerja</li>
                    </ul>
                </div>
            </div>

            <!-- Form Penarikan Dana -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-100 shadow-sm">
                <h2 class="text-lg font-black text-slate-800 mb-2">Form Pengajuan Penarikan Saldo</h2>
                <p class="text-xs text-slate-500 mb-6">Pastikan nama pemilik rekening sesuai dengan identitas Anda.</p>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Bank Tujuan</label>
                            <select
                                v-model="form.bank_name"
                                class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 py-2.5"
                                required
                            >
                                <option v-for="b in banks" :key="b" :value="b">{{ b }}</option>
                            </select>
                            <p v-if="form.errors.bank_name" class="text-red-500 text-xs mt-1">{{ form.errors.bank_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Rekening</label>
                            <input
                                type="text"
                                v-model="form.bank_account_number"
                                placeholder="Contoh: 1234567890"
                                class="w-full text-xs font-bold font-mono rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 py-2.5"
                                required
                            />
                            <p v-if="form.errors.bank_account_number" class="text-red-500 text-xs mt-1">{{ form.errors.bank_account_number }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Pemilik Rekening</label>
                            <input
                                type="text"
                                v-model="form.bank_account_name"
                                placeholder="Sesuai buku tabungan"
                                class="w-full text-xs font-semibold rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 py-2.5"
                                required
                            />
                            <p v-if="form.errors.bank_account_name" class="text-red-500 text-xs mt-1">{{ form.errors.bank_account_name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nominal Penarikan (Rp)</label>
                            <input
                                type="number"
                                v-model="form.amount"
                                :max="parseInt(profile.wallet_balance)"
                                min="50000"
                                step="10000"
                                placeholder="Min. 50.000"
                                class="w-full text-xs font-bold rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 py-2.5"
                                required
                            />
                            <!-- Quick amount chips -->
                            <div class="flex gap-2 mt-2">
                                <button
                                    type="button"
                                    @click="setAmount(50000)"
                                    class="px-2.5 py-1 bg-slate-100 text-slate-600 font-bold text-[11px] rounded-lg hover:bg-slate-200 transition"
                                >
                                    Rp 50.000
                                </button>
                                <button
                                    type="button"
                                    @click="setAmount(100000)"
                                    class="px-2.5 py-1 bg-slate-100 text-slate-600 font-bold text-[11px] rounded-lg hover:bg-slate-200 transition"
                                >
                                    Rp 100.000
                                </button>
                                <button
                                    type="button"
                                    @click="setAmount('ALL')"
                                    class="px-2.5 py-1 bg-[#E5DB91]/50 text-[#7a6e17] font-bold text-[11px] rounded-lg hover:bg-[#E5DB91]/70 transition"
                                >
                                    Tarik Semua
                                </button>
                            </div>
                            <p v-if="form.errors.amount" class="text-red-500 text-xs mt-1">{{ form.errors.amount }}</p>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing || parseInt(profile.wallet_balance) < 50000"
                            class="px-8 py-3 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition disabled:opacity-50 cursor-pointer"
                        >
                            <span v-if="form.processing">Memproses Pengajuan...</span>
                            <span v-else>Kirim Permintaan Tarik Dana</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Riwayat Penarikan Dana -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-800">Riwayat Penarikan Dana</h2>
                </div>

                <div v-if="payouts.length === 0" class="p-8 text-center text-xs text-slate-400">
                    Belum ada riwayat penarikan dana.
                </div>

                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="payout in payouts"
                        :key="payout.id"
                        class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    >
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-black text-slate-800 text-base">
                                    Rp {{ parseInt(payout.amount).toLocaleString('id-ID') }}
                                </span>
                                <span :class="['px-2.5 py-0.5 rounded-lg text-[10px] font-bold border uppercase', statusBadge(payout.status).bg, statusBadge(payout.status).text, statusBadge(payout.status).border]">
                                    {{ statusBadge(payout.status).label }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Transfer ke <strong>{{ payout.bank_name }}</strong> ({{ payout.bank_account_number }} a.n {{ payout.bank_account_name }})
                            </p>
                            <p v-if="payout.rejection_note" class="text-xs text-rose-600 mt-1 font-semibold">
                                Catatan Admin: "{{ payout.rejection_note }}"
                            </p>
                        </div>
                        <div class="text-xs text-slate-400 sm:text-right">
                            <div>Diajukan: {{ new Date(payout.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}</div>
                            <div v-if="payout.processed_at" class="text-green-600 font-semibold mt-0.5">
                                Diproses: {{ new Date(payout.processed_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
