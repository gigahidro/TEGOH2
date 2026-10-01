<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    booking: Object,
    isTutor: Boolean,
    snapToken: String,
    midtransClientKey: String,
    midtransIsProduction: Boolean,
});

const statusLabels = {
    'PENDING_PAYMENT': { label: 'Menunggu Pembayaran', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    'PAID': { label: 'Terbayar (Escrow Ditahan)', bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200' },
    'CONFIRMED_BY_TUTOR': { label: 'Terkonfirmasi Tentor', bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    'IN_PROGRESS': { label: 'Sesi Berlangsung', bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200' },
    'COMPLETED': { label: 'Selesai (Escrow Dicairkan)', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    'CANCELLED': { label: 'Dibatalkan', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    'DISPUTED': { label: 'Dalam Dispute', bg: 'bg-red-50', text: 'text-red-700', border: 'border-red-200' },
};

const currentStatus = statusLabels[props.booking.status] || {
    label: props.booking.status,
    bg: 'bg-slate-100',
    text: 'text-slate-700',
    border: 'border-slate-200'
};

const tutorPinInput = ref('');
const isPaying = ref(false);

const loadSnapScript = () => {
    return new Promise((resolve) => {
        if (window.snap) {
            resolve();
            return;
        }
        const snapUrl = props.midtransIsProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        const script = document.createElement('script');
        script.src = snapUrl;
        if (props.midtransClientKey) {
            script.setAttribute('data-client-key', props.midtransClientKey);
        }
        script.onload = () => resolve();
        script.onerror = () => resolve();
        document.head.appendChild(script);
    });
};

const payWithMidtrans = async () => {
    isPaying.value = true;
    try {
        await loadSnapScript();

        let token = props.snapToken;
        if (!token) {
            const res = await window.axios.post(route('student.booking.snap_token', props.booking.id));
            token = res.data.snap_token;
        }

        if (!token || !window.snap) {
            // Jika token belum terkonfigurasi (misal server key belum diset)
            if (confirm('Konfigurasi Midtrans server key belum aktif atau token belum tersedia. Apakah ingin menyimulasikan pembayaran lunas?')) {
                simulatePayment();
            }
            return;
        }

        window.snap.pay(token, {
            onSuccess: function (result) {
                router.reload({ preserveScroll: true });
            },
            onPending: function (result) {
                router.reload({ preserveScroll: true });
            },
            onError: function (result) {
                alert('Pembayaran Midtrans tidak berhasil atau dibatalkan.');
            },
            onClose: function () {
                isPaying.value = false;
            }
        });
    } catch (err) {
        console.error(err);
        alert('Terjadi kesalahan memuat pembayaran Midtrans.');
    } finally {
        isPaying.value = false;
    }
};

const simulatePayment = () => {
    if (confirm('Simulasikan pembayaran lunas untuk pesanan ini?')) {
        router.post(route('student.booking.mock_pay', props.booking.id));
    }
};

const checkinByTutor = () => {
    if (confirm('Tandai bahwa Anda telah tiba di lokasi murid dan memulai sesi?')) {
        router.post(route('booking.checkin', props.booking.id));
    }
};

const confirmByStudent = () => {
    if (confirm('Konfirmasi bahwa sesi bimbingan telah selesai dengan baik?')) {
        router.post(route('booking.confirm', props.booking.id));
    }
};

const confirmByTutor = () => {
    if (!tutorPinInput.value) {
        alert('Masukkan 6 digit PIN dari murid terlebih dahulu!');
        return;
    }
    router.post(route('booking.confirm', props.booking.id), {
        pin: tutorPinInput.value
    });
};

// Form Review
const reviewForm = useForm({
    rating: 5,
    comment: '',
});

const submitReview = () => {
    reviewForm.post(route('booking.review', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset('comment'),
    });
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
            <div v-if="booking.status === 'PENDING_PAYMENT'" class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-[#355982]/20 rounded-3xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xl">💳</span>
                        <h3 class="font-black text-slate-900 text-base">Menunggu Pembayaran</h3>
                    </div>
                    <p class="text-xs text-slate-600 mt-1">
                        Selesaikan pembayaran dengan Midtrans (QRIS, GoPay, ShopeePay, Virtual Account BCA/Mandiri/BRI) untuk mengamankan slot belajar.
                    </p>
                </div>
                <div v-if="!isTutor" class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="payWithMidtrans"
                        :disabled="isPaying"
                        class="px-6 py-3 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md shadow-[#355982]/25 hover:bg-[#284464] disabled:opacity-50 transition whitespace-nowrap cursor-pointer flex items-center gap-2"
                    >
                        <span v-if="isPaying" class="inline-block animate-spin">⏳</span>
                        <span>Bayar Sekarang via Midtrans</span>
                    </button>
                    <button
                        type="button"
                        @click="simulatePayment"
                        class="px-3.5 py-3 bg-white border border-slate-200 text-slate-600 font-bold text-xs rounded-xl hover:bg-slate-50 transition whitespace-nowrap cursor-pointer"
                        title="Simulasi pelunasan instan khusus testing"
                    >
                        ⚡ Simulasi Bayar
                    </button>
                </div>
            </div>

            <!-- Handshake / Check-in & PIN Banner -->
            <div v-if="['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'].includes(booking.status)" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                    <div>
                        <div class="text-xs font-black uppercase tracking-wider text-slate-400">Verifikasi Kehadiran &amp; Selesai Sesi</div>
                        <h3 class="text-lg font-black text-slate-800 mt-1">Konfirmasi Dua Pihak (Escrow Safe)</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed max-w-lg">
                            PIN ini digunakan untuk memastikan sesi tatap muka benar-benar terlaksana. Dana baru akan dicairkan ke dompet tentor begitu kedua pihak mengonfirmasi.
                        </p>
                        
                        <!-- Status konfirmasi badge -->
                        <div class="flex flex-wrap gap-2 mt-3">
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.checked_in_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                📍 Check-in Tentor: {{ booking.checked_in_at ? 'Sudah' : 'Belum' }}
                            </span>
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.student_confirmed_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                🙋 Konfirmasi Murid: {{ booking.student_confirmed_at ? 'Selesai' : 'Menunggu' }}
                            </span>
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.tutor_confirmed_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                🧑‍🏫 Konfirmasi Tentor: {{ booking.tutor_confirmed_at ? 'Selesai' : 'Menunggu' }}
                            </span>
                        </div>
                    </div>

                    <!-- PIN Box & Actions -->
                    <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200 flex flex-col items-center justify-center text-center sm:min-w-[220px]">
                        <div class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">6-Digit PIN Murid</div>
                        <div class="text-3xl font-black font-mono tracking-widest text-[#6981A4] my-2 bg-white px-4 py-1.5 rounded-xl border border-slate-200 shadow-sm">
                            {{ booking.checkin_pin }}
                        </div>
                        <div class="text-[10px] text-slate-500">Tunjukkan PIN ini ke tentor setelah selesai belajar.</div>
                    </div>
                </div>

                <!-- Action Controls depending on role -->
                <div class="mt-6 pt-6 border-t border-slate-100 flex flex-col sm:flex-row gap-3 justify-end items-center">
                    <!-- Sisi Tentor: Tombol Check-in -->
                    <div v-if="isTutor && !booking.checked_in_at">
                        <button
                            @click="checkinByTutor"
                            class="px-5 py-2.5 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition"
                        >
                            📍 Saya Sudah Tiba (Check-in)
                        </button>
                    </div>

                    <!-- Sisi Tentor: Input PIN Murid & Konfirmasi -->
                    <div v-if="isTutor && !booking.tutor_confirmed_at" class="flex gap-2 w-full sm:w-auto">
                        <input
                            type="text"
                            v-model="tutorPinInput"
                            placeholder="Input 6 digit PIN murid"
                            maxlength="6"
                            class="text-xs font-mono font-bold tracking-wider rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] py-2 px-3 w-44"
                        />
                        <button
                            @click="confirmByTutor"
                            class="px-5 py-2.5 bg-[#E5DB91] text-[#7a6e17] font-black text-xs rounded-xl shadow-md hover:bg-[#d8cd70] transition whitespace-nowrap"
                        >
                            Verifikasi Selesai &amp; Cairkan
                        </button>
                    </div>

                    <!-- Sisi Murid: Konfirmasi Selesai -->
                    <div v-if="!isTutor && !booking.student_confirmed_at">
                        <button
                            @click="confirmByStudent"
                            class="px-6 py-3 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition"
                        >
                            ✅ Konfirmasi Sesi Selesai
                        </button>
                    </div>
                </div>
            </div>

            <!-- COMPLETED: Review Section (Khusus Murid) -->
            <div v-if="booking.status === 'COMPLETED' && !isTutor" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-100 shadow-sm">
                <div v-if="booking.review">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-2">Ulasan Anda untuk Sesi Ini</h2>
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="flex items-center gap-1 text-amber-400 mb-2">
                            <span v-for="star in 5" :key="star" :class="star <= booking.review.rating ? 'text-amber-400' : 'text-slate-200'">★</span>
                            <span class="text-xs font-bold text-slate-700 ml-2">{{ booking.review.rating }}.0 / 5.0</span>
                        </div>
                        <p class="text-xs text-slate-600 italic">"{{ booking.review.comment || 'Tidak ada komentar tertulis.' }}"</p>
                    </div>
                </div>
                <div v-else>
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Beri Penilaian &amp; Ulasan</h2>
                    <h3 class="text-lg font-black text-slate-800 mb-4">Bagaimana pengalaman belajar dengan {{ booking.tutor?.user?.name }}?</h3>

                    <form @submit.prevent="submitReview" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Rating Bintang</label>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    v-for="r in [1, 2, 3, 4, 5]"
                                    :key="r"
                                    @click="reviewForm.rating = r"
                                    :class="[
                                        'w-10 h-10 rounded-xl font-black text-sm border flex items-center justify-center transition',
                                        reviewForm.rating >= r ? 'bg-amber-400 text-white border-amber-400 shadow-sm' : 'bg-slate-50 text-slate-400 border-slate-200'
                                    ]"
                                >
                                    {{ r }}★
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Ulasan / Masukan</label>
                            <textarea
                                v-model="reviewForm.comment"
                                rows="2"
                                placeholder="Ceritakan bagaimana cara mengajar tentor, ketepatan waktu, dan pemahaman materi..."
                                class="w-full text-xs rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            :disabled="reviewForm.processing"
                            class="px-6 py-2.5 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md hover:bg-[#586e8d] transition disabled:opacity-50"
                        >
                            Kirim Ulasan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Main Content Card -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden divide-y divide-slate-100">
                <!-- Sesi & Tentor -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Informasi Sesi Belajar</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="flex items-center gap-4">
                            <UserAvatar
                                :src="booking.tutor?.user?.avatar_full_url"
                                :name="booking.tutor?.user?.name || 'Tentor'"
                                size="lg"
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
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Rincian Pembayaran &amp; Escrow</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Belajar ({{ booking.total_hours }} Jam)</span>
                            <span class="font-bold text-slate-800">Rp {{ parseInt(booking.tutor_earnings).toLocaleString('id-ID') }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Layanan Platform</span>
                            <span class="font-bold text-slate-800">Rp {{ parseInt(booking.platform_fee).toLocaleString('id-ID') }}</span>
                        </div>
                        <div class="flex justify-between text-base font-black pt-3 border-t border-slate-100 text-slate-900">
                            <span>Total Pembayaran</span>
                            <span class="text-[#6981A4] text-xl">Rp {{ parseInt(booking.total_amount).toLocaleString('id-ID') }}</span>
                        </div>
                        <div class="flex justify-between text-xs pt-2 border-t border-slate-100">
                            <span class="text-slate-500">Status Dana Escrow:</span>
                            <span :class="booking.transaction?.escrow_status === 'DISBURSED' ? 'text-green-600 font-bold' : 'text-blue-600 font-bold'">
                                {{ booking.transaction?.escrow_status === 'DISBURSED' ? 'Tercairkan ke Dompet Tentor' : 'Ditahan Aman (HELD)' }}
                            </span>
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
                    💬 Buka Ruang Chat {{ isTutor ? 'Murid' : 'Tentor' }}
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
