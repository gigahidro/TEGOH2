<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    booking: Object,
});

const statusLabels = {
    'PENDING_PAYMENT': { label: 'Menunggu Pembayaran', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    'PAID': { label: 'Terbayar (Escrow Ditahan)', bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200' },
    'CONFIRMED_BY_TUTOR': { label: 'Terkonfirmasi Tentor', bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    'IN_PROGRESS': { label: 'Sesi Berlangsung', bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200' },
    'COMPLETED': { label: 'Selesai', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    'CANCELLED': { label: 'Dibatalkan', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    'DISPUTED': { label: 'Dalam Dispute', bg: 'bg-red-50', text: 'text-red-700', border: 'border-red-200' },
};

const currentStatus = statusLabels[props.booking.status] || {
    label: props.booking.status,
    bg: 'bg-slate-100',
    text: 'text-slate-700',
    border: 'border-slate-200'
};

const simulatePayment = () => {
    if (confirm('Simulasikan pembayaran lunas untuk pesanan ini?')) {
        router.post(route('student.booking.mock_pay', props.booking.id));
    }
};
</script>

<template>
    <Head :title="`Detail Pesanan - ${booking.booking_code}`" />

    <AuthenticatedLayout>
        <div class="bg-[#6981A4] pt-8 pb-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('dashboard')" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-4 transition">
                    &larr; Kembali ke Dashboard
                </Link>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#E5DB91]">Kode Pemesanan</span>
                        <h1 class="text-2xl sm:text-3xl font-black text-white mt-0.5">{{ booking.booking_code }}</h1>
                    </div>
                    <div>
                        <span :class="['px-4 py-2 rounded-2xl text-xs font-black border tracking-wide uppercase', currentStatus.bg, currentStatus.text, currentStatus.border]">
                            {{ currentStatus.label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6">
            <!-- Alert Banner jika masih PENDING_PAYMENT -->
            <div v-if="booking.status === 'PENDING_PAYMENT'" class="bg-[#E5DB91]/30 border border-[#E5DB91] rounded-3xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h3 class="font-black text-slate-800 text-base">Menunggu Pembayaran</h3>
                    <p class="text-xs text-slate-600 mt-1">Selesaikan pembayaran untuk mengamankan slot belajar dengan tentor.</p>
                </div>
                <button
                    @click="simulatePayment"
                    class="px-6 py-3 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition whitespace-nowrap cursor-pointer"
                >
                    💳 Simulasikan Bayar (QRIS / Midtrans)
                </button>
            </div>

            <!-- Main Content Card -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden divide-y divide-slate-100">
                <!-- Sesi & Tentor -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Informasi Sesi Belajar</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="flex items-center gap-4">
                            <img
                                :src="'https://ui-avatars.com/api/?name=' + (booking.tutor?.user?.name || 'Tentor') + '&size=120&background=E5DB91&color=000'"
                                class="w-16 h-16 rounded-2xl shadow-sm border-2 border-white"
                            />
                            <div>
                                <h3 class="font-black text-slate-800 text-base">{{ booking.tutor?.user?.name }}</h3>
                                <p class="text-xs text-slate-500 font-medium">{{ booking.tutor?.university }}</p>
                                <p class="text-xs text-slate-400">{{ booking.tutor?.major }}</p>
                            </div>
                        </div>

                        <div class="space-y-2 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-semibold">Mata Pelajaran:</span>
                                <span class="font-black text-slate-800">{{ booking.subject_name }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-semibold">Tanggal:</span>
                                <span class="font-black text-slate-800">{{ booking.scheduled_date }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-semibold">Waktu:</span>
                                <span class="font-black text-slate-800">{{ booking.start_time?.slice(0, 5) }} - {{ booking.end_time?.slice(0, 5) }} WIB ({{ booking.total_hours }} Jam)</span>
                            </div>
                            <div v-if="booking.checkin_pin" class="flex justify-between pt-1 border-t border-slate-200">
                                <span class="text-slate-500 font-semibold">PIN Check-in Sesi:</span>
                                <span class="font-mono font-black text-[#6981A4] tracking-wider">{{ booking.checkin_pin }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lokasi Tatap Muka -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Lokasi Belajar Tatap Muka</h2>
                    <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100 space-y-3">
                        <div>
                            <div class="text-[11px] font-bold text-slate-400 uppercase">Kecamatan</div>
                            <div class="text-sm font-bold text-slate-800">{{ booking.district?.district_name || '-' }}, {{ booking.district?.city || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-400 uppercase">Alamat Lengkap</div>
                            <div class="text-sm text-slate-700 font-medium leading-relaxed">{{ booking.learning_address }}</div>
                        </div>
                        <div v-if="booking.address_notes">
                            <div class="text-[11px] font-bold text-slate-400 uppercase">Catatan Rumah / Patokan</div>
                            <div class="text-xs text-slate-600 italic">{{ booking.address_notes }}</div>
                        </div>
                        <div class="pt-2">
                            <a
                                :href="booking.gmaps_link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#6981A4] border border-[#6981A4]/30 rounded-xl text-xs font-bold hover:bg-[#6981A4]/5 transition shadow-sm"
                            >
                                🗺️ Buka Rute di Google Maps &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Rincian Biaya & Transaksi -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Rincian Pembayaran</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Belajar ({{ booking.total_hours }} Jam)</span>
                            <span class="font-bold text-slate-800">Rp {{ parseInt(booking.tutor_earnings).toLocaleString('id-ID') }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Layanan Platform (Escrow)</span>
                            <span class="font-bold text-slate-800">Rp {{ parseInt(booking.platform_fee).toLocaleString('id-ID') }}</span>
                        </div>
                        <div class="flex justify-between text-base font-black pt-3 border-t border-slate-100 text-slate-900">
                            <span>Total Pembayaran</span>
                            <span class="text-[#6981A4] text-xl">Rp {{ parseInt(booking.total_amount).toLocaleString('id-ID') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Footer -->
            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-2">
                <Link
                    :href="route('chat.show', booking.id)"
                    class="px-6 py-3.5 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition text-center flex items-center justify-center gap-2"
                >
                    💬 Buka Ruang Chat Tentor
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
