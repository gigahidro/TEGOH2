<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Fix Leaflet default icon issue
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

const props = defineProps({
    booking: Object,
    isTutor: Boolean,
    snapToken: String,
    snapRedirectUrl: String,
    expiresAt: String,
    invoiceNumber: String,
    midtransClientKey: String,
    midtransIsProduction: Boolean,
});

const statusLabels = {
    'PENDING_PAYMENT': { label: 'Menunggu Pembayaran', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    'PAID': { label: 'Lunas (Escrow Ditahan)', bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200' },
    'CONFIRMED_BY_TUTOR': { label: 'Terkonfirmasi Tentor', bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    'IN_PROGRESS': { label: 'Sesi Berlangsung', bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200' },
    'COMPLETED': { label: 'Selesai (Escrow Dicairkan)', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    'CANCELLED': { label: 'Dibatalkan / Kedaluwarsa', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    'DISPUTED': { label: '⚠️ Sengketa Aktif', bg: 'bg-amber-50', text: 'text-amber-800', border: 'border-amber-300' },
};

const currentStatus = computed(() => {
    return statusLabels[props.booking.status] || {
        label: props.booking.status,
        bg: 'bg-slate-100',
        text: 'text-slate-700',
        border: 'border-slate-200'
    };
});

const isPaidOrHigher = computed(() => {
    return ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'COMPLETED'].includes(props.booking.status);
});

// Format Rupiah Helper
const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};

// Countdown Timer logic
const countdownText = ref('');
const isExpired = ref(false);
let timerInterval = null;

const updateCountdown = () => {
    if (!props.expiresAt || props.booking.status !== 'PENDING_PAYMENT') {
        countdownText.value = '';
        return;
    }

    const expiryTime = new Date(props.expiresAt).getTime();
    const now = new Date().getTime();
    const diff = expiryTime - now;

    if (diff <= 0) {
        countdownText.value = 'Waktu Habis';
        isExpired.value = true;
        if (timerInterval) clearInterval(timerInterval);
    } else {
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);
        countdownText.value = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    }
};

const miniMapRef = ref(null);
let miniMap = null;

const bookingCoordinates = computed(() => {
    if (props.booking.latitude && props.booking.longitude) {
        return [Number(props.booking.latitude), Number(props.booking.longitude)];
    }
    if (props.booking.gmaps_link) {
        const match = props.booking.gmaps_link.match(/q=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || props.booking.gmaps_link.match(/@(-?\d+\.\d+),\s*(-?\d+\.\d+)/);
        if (match) {
            return [Number(match[1]), Number(match[2])];
        }
    }
    return null;
});

const initMiniMap = () => {
    if (!miniMapRef.value || !bookingCoordinates.value) return;
    const [lat, lng] = bookingCoordinates.value;

    if (miniMap) {
        miniMap.remove();
        miniMap = null;
    }

    miniMap = L.map(miniMapRef.value, {
        zoomControl: false,
        attributionControl: false,
        dragging: true,
        scrollWheelZoom: false,
    }).setView([lat, lng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(miniMap);

    L.marker([lat, lng]).addTo(miniMap);
};

onMounted(() => {
    if (props.booking.status === 'PENDING_PAYMENT') {
        updateCountdown();
        timerInterval = setInterval(updateCountdown, 1000);
        // Preload Snap script di background
        loadSnapScript();
    }
    initMiniMap();
});

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
    if (miniMap) {
        miniMap.remove();
        miniMap = null;
    }
});

// PIN Input & Verification
const tutorPinInput = ref('');
const isPaying = ref(false);
const isCheckingStatus = ref(false);
const statusCheckMessage = ref('');

// Load Midtrans Snap SDK
const loadSnapScript = () => {
    return new Promise((resolve) => {
        if (window.snap) {
            resolve();
            return;
        }
        const snapUrl = props.midtransIsProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        // Cek jika script sudah ada di DOM
        const existingScript = document.querySelector(`script[src*="snap.js"]`);
        if (existingScript) {
            existingScript.addEventListener('load', () => resolve());
            setTimeout(resolve, 500);
            return;
        }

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

// Pay via Midtrans Snap (with direct fallback redirection)
const payWithMidtrans = async () => {
    isPaying.value = true;
    statusCheckMessage.value = '';

    try {
        await loadSnapScript();

        let token = props.snapToken;
        let redirectUrl = props.snapRedirectUrl;

        if (!token) {
            const res = await window.axios.post(route('student.booking.snap_token', props.booking.id));
            token = res.data.snap_token;
            redirectUrl = res.data.redirect_url;
        }

        if (!token) {
            alert('Token pembayaran belum siap. Silakan klik tombol Cek Status atau muat ulang halaman.');
            isPaying.value = false;
            return;
        }

        if (!redirectUrl) {
            const isProd = props.midtransIsProduction;
            redirectUrl = isProd
                ? `https://app.midtrans.com/snap/v4/redirection/${token}`
                : `https://app.sandbox.midtrans.com/snap/v4/redirection/${token}`;
        }

        // Coba buka via Snap Popup
        if (window.snap && typeof window.snap.pay === 'function') {
            window.snap.pay(token, {
                onSuccess: function () {
                    checkPaymentStatus();
                },
                onPending: function () {
                    checkPaymentStatus();
                },
                onError: function () {
                    alert('Pembayaran Midtrans tidak berhasil atau dibatalkan.');
                },
                onClose: function () {
                    isPaying.value = false;
                }
            });
        } else {
            // Fallback otomatis jika script Snap diblokir adblocker
            console.warn('Snap SDK tidak terdeteksi, mengalihkan ke halaman pembayaran langsung...');
            window.open(redirectUrl, '_blank') || (window.location.href = redirectUrl);
        }
    } catch (err) {
        console.error('Midtrans pay error:', err);
        const fallbackUrl = props.snapRedirectUrl || (props.snapToken ? `https://app.sandbox.midtrans.com/snap/v4/redirection/${props.snapToken}` : null);
        if (fallbackUrl) {
            window.open(fallbackUrl, '_blank') || (window.location.href = fallbackUrl);
        } else {
            alert('Terjadi kendala saat memuat pembayaran Midtrans. Coba beberapa saat lagi.');
        }
    } finally {
        setTimeout(() => {
            isPaying.value = false;
        }, 1200);
    }
};

// Real-time Status Check to Server
const checkPaymentStatus = async () => {
    isCheckingStatus.value = true;
    statusCheckMessage.value = '';
    try {
        const res = await window.axios.post(route('booking.check_status', props.booking.id));
        statusCheckMessage.value = res.data.message || 'Status berhasil diperiksa.';
        if (res.data.status !== props.booking.status) {
            router.reload({ preserveScroll: true });
        }
    } catch (err) {
        statusCheckMessage.value = 'Gagal memeriksa status pembayaran.';
    } finally {
        isCheckingStatus.value = false;
    }
};

// Cancel Booking by Student
const cancelBooking = () => {
    if (confirm('Apakah Anda yakin ingin membatalkan pesanan bimbingan ini? Slot jadwal tentor akan dibebaskan kembali.')) {
        router.post(route('booking.cancel', props.booking.id));
    }
};

// Mock Payment for Staging / Dev Testing
const simulatePayment = () => {
    if (confirm('Simulasikan pembayaran lunas instan untuk pesanan ini?')) {
        router.post(route('student.booking.mock_pay', props.booking.id));
    }
};

// Actions during session
const checkinByTutor = () => {
    if (confirm('Tandai bahwa Anda telah tiba di lokasi murid dan memulai sesi belajar?')) {
        router.post(route('booking.checkin', props.booking.id));
    }
};

const confirmByStudent = () => {
    if (confirm('Konfirmasi bahwa sesi bimbingan tatap muka telah selesai dengan baik?')) {
        router.post(route('booking.confirm', props.booking.id));
    }
};

const confirmByTutor = () => {
    if (!tutorPinInput.value || tutorPinInput.value.trim().length !== 6) {
        alert('Masukkan 6 digit PIN verifikasi yang diberikan oleh murid!');
        return;
    }
    router.post(route('booking.confirm', props.booking.id), {
        pin: tutorPinInput.value.trim()
    });
};

// Print E-Receipt
const printReceipt = () => {
    window.print();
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

// ========================================================
// Dispute Modal & Form Logic
// ========================================================
const showDisputeModal = ref(false);
const disputeForm = useForm({
    category: 'Tentor Tidak Hadir (No-Show)',
    reason: '',
});

const disputeCategoryOptions = [
    'Tentor Tidak Hadir (No-Show)',
    'Terlambat >30 Menit',
    'Materi Bimbingan Tidak Sesuai',
    'Lainnya',
];

const isEligibleForDispute = computed(() => {
    if (props.isTutor) return false;
    if (props.booking.dispute) return false;
    const status = props.booking.status;
    const eligibleStatuses = ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'];
    if (eligibleStatuses.includes(status)) return true;
    if (status === 'COMPLETED' && !props.booking.review) return true;
    return false;
});

const openDisputeModal = () => {
    disputeForm.reset();
    disputeForm.category = 'Tentor Tidak Hadir (No-Show)';
    showDisputeModal.value = true;
};

const closeDisputeModal = () => {
    showDisputeModal.value = false;
};

const submitDispute = () => {
    disputeForm.post(route('booking.dispute', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDisputeModal.value = false;
            disputeForm.reset();
        },
    });
};

const formatDisputeDate = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WIB';
    } catch (e) {
        return dateStr;
    }
};

const isDisputeResolved = computed(() => {
    if (!props.booking.dispute) return false;
    return ['RESOLVED_REFUND', 'RESOLVED_RELEASE', 'REJECTED'].includes(props.booking.dispute.status) || Boolean(props.booking.dispute.resolved_at);
});

const disputeStatusLabel = computed(() => {
    if (!props.booking.dispute) return '';
    switch (props.booking.dispute.status) {
        case 'OPEN':
            return 'Menunggu Tinjauan Admin';
        case 'UNDER_REVIEW':
            return 'Sedang Ditinjau Admin';
        case 'RESOLVED_REFUND':
            return 'Selesai (Refund Disetujui)';
        case 'RESOLVED_RELEASE':
            return 'Selesai (Pencairan Disetujui)';
        case 'REJECTED':
            return 'Selesai (Sengketa Ditolak)';
        default:
            return props.booking.dispute.status;
    }
});

const disputeConclusion = computed(() => {
    if (!props.booking.dispute) return null;
    if (props.booking.dispute.status === 'RESOLVED_REFUND') {
        return 'Dana dikembalikan ke murid';
    }
    if (props.booking.dispute.status === 'RESOLVED_RELEASE') {
        return 'Dana diteruskan ke tentor';
    }
    return null;
});
</script>

<template>
    <Head :title="`Detail Pesanan - ${booking.booking_code}`" />

    <AuthenticatedLayout>
        <!-- Print Header Only (Visible on Print) -->
        <div class="hidden print:block p-8 border-b border-slate-300">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-2xl font-black text-[#355982] tracking-tight">TEGOH.ID</h1>
                    <p class="text-xs text-slate-500">Platform Bimbingan Belajar Tatap Muka Terpercaya</p>
                </div>
                <div class="text-right">
                    <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-black rounded-lg">
                        BUKTI PEMBAYARAN RESMI
                    </span>
                    <p class="text-xs font-mono text-slate-600 mt-1">{{ invoiceNumber }}</p>
                </div>
            </div>
        </div>

        <!-- Banner Atas (Hidden on Print) -->
        <div class="bg-[#355982] pt-8 pb-20 print:hidden">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('dashboard')" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-4 transition">
                    &larr; Kembali ke Dashboard
                </Link>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#E5DB91]">Kode Pemesanan</span>
                        <h1 class="text-2xl sm:text-3xl font-black text-white mt-0.5 tracking-tight">{{ booking.booking_code }}</h1>
                    </div>
                    <div class="flex items-center gap-3">
                        <span :class="['px-4 py-2 rounded-2xl text-xs font-black border tracking-wide uppercase', currentStatus.bg, currentStatus.text, currentStatus.border]">
                            {{ currentStatus.label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6 print:m-0 print:p-6 print:max-w-full">
            <!-- ======================================================== -->
            <!-- SECTION 1: MENUNGGU PEMBAYARAN (PENDING_PAYMENT)        -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'PENDING_PAYMENT'" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:hidden">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 pb-6 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg">⏳</span>
                            <div>
                                <h3 class="font-black text-slate-900 text-lg">Menunggu Pembayaran</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Selesaikan pembayaran sebelum slot jadwal tentor dilepas.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Countdown Box -->
                    <div v-if="countdownText" class="bg-amber-50/80 border border-amber-200 px-5 py-3 rounded-2xl flex items-center gap-3">
                        <span class="text-xs font-bold text-amber-800">Sisa Waktu Bayar:</span>
                        <span class="font-mono text-xl font-black text-amber-900 tracking-wider animate-pulse">{{ countdownText }}</span>
                    </div>
                </div>

                <!-- Payment Channels & Protection Info -->
                <div class="my-6 p-4 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs text-slate-600 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🛡️</span>
                        <span><strong>Garansi Escrow TEGOH:</strong> Dana baru akan dicairkan ke tentor setelah sesi tatap muka selesai dilaksanakan.</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-bold text-slate-500">
                        <span>Mendukung QRIS, GoPay, ShopeePay &amp; VA Bank</span>
                    </div>
                </div>

                <!-- Action Buttons Sisi Murid -->
                <div v-if="!isTutor" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                        <button
                            type="button"
                            @click="payWithMidtrans"
                            :disabled="isPaying"
                            class="flex-1 sm:flex-none px-7 py-3.5 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md shadow-[#355982]/25 hover:bg-[#284464] disabled:opacity-50 transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <span v-if="isPaying" class="inline-block animate-spin">⌛</span>
                            <span>💳 Bayar Sekarang via Midtrans</span>
                        </button>

                        <a
                            v-if="props.snapRedirectUrl || props.snapToken"
                            :href="props.snapRedirectUrl || `https://app.sandbox.midtrans.com/snap/v4/redirection/${props.snapToken}`"
                            target="_blank"
                            class="px-4 py-3.5 bg-emerald-50 border border-emerald-300 text-emerald-800 font-bold text-xs rounded-xl hover:bg-emerald-100 transition flex items-center gap-1.5 shadow-sm"
                            title="Buka halaman pembayaran Midtrans di tab baru"
                        >
                            <span>↗️ Buka Tab Pembayaran</span>
                        </a>

                        <button
                            type="button"
                            @click="checkPaymentStatus"
                            :disabled="isCheckingStatus"
                            class="px-4 py-3.5 bg-white border border-slate-200 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-50 transition cursor-pointer flex items-center gap-1.5"
                            title="Periksa konfirmasi pembayaran terbaru"
                        >
                            <span :class="{'animate-spin': isCheckingStatus}">🔄</span>
                            <span>Cek Status</span>
                        </button>

                        <button
                            type="button"
                            @click="simulatePayment"
                            class="px-3.5 py-3.5 bg-slate-100 text-slate-600 font-bold text-xs rounded-xl hover:bg-slate-200 transition cursor-pointer"
                            title="Khusus pengujian staging: set lunas seketika"
                        >
                            ⚡ Simulasi Lunas (Dev)
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="cancelBooking"
                        class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline py-2 px-3 transition cursor-pointer"
                    >
                        Batalkan Pesanan
                    </button>
                </div>

                <!-- Status Check Feedback -->
                <div v-if="statusCheckMessage" class="mt-4 p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs font-medium">
                    ℹ️ {{ statusCheckMessage }}
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 2: BUKTI PEMBAYARAN & ESCROW (E-RECEIPT RESMI)    -->
            <!-- ======================================================== -->
            <div v-if="isPaidOrHigher" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:shadow-none print:border-none print:p-0">
                <!-- Receipt Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-black">✓</span>
                            <span class="text-xs font-black uppercase tracking-wider text-emerald-700">Pembayaran Terverifikasi (Escrow Aktif)</span>
                        </div>
                        <h2 class="text-xl font-black text-slate-900 mt-1">Kwitansi Resmi Bimbingan Tatap Muka</h2>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">No. Faktur: {{ invoiceNumber }}</p>
                    </div>

                    <div class="flex items-center gap-2 print:hidden">
                        <button
                            type="button"
                            @click="printReceipt"
                            class="px-4 py-2.5 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl transition cursor-pointer flex items-center gap-1.5 shadow-2xs"
                        >
                            <span>🖨️</span>
                            <span>Cetak Kwitansi</span>
                        </button>
                    </div>
                </div>

                <!-- Escrow Callout Badge -->
                <div class="my-6 p-4 bg-gradient-to-r from-blue-50/90 to-indigo-50/90 border border-blue-200/80 rounded-2xl flex items-start gap-3">
                    <span class="text-2xl shrink-0">🛡️</span>
                    <div>
                        <h4 class="text-xs font-black text-[#355982] uppercase tracking-wider">Jaminan Perlindungan Escrow TEGOH</h4>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Dana bimbingan sebesar <strong>{{ formatRupiah(booking.total_amount) }}</strong> tersimpan aman di rekening penampung resmi TEGOH. Dana <strong>hanya akan dicairkan</strong> ke dompet tentor setelah sesi tatap muka selesai dan kedua belah pihak mengonfirmasi PIN verifikasi.
                        </p>
                    </div>
                </div>

                <!-- Transaction Meta Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100 text-xs mb-6">
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Metode Pembayaran</span>
                        <span class="font-black text-slate-800">{{ booking.transaction?.payment_method || 'Midtrans Snap' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Waktu Pembayaran</span>
                        <span class="font-bold text-slate-700">{{ booking.transaction?.paid_at ? new Date(booking.transaction.paid_at).toLocaleString('id-ID') : 'Terkonfirmasi' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Ref Gateway</span>
                        <span class="font-mono text-slate-700 text-[11px]">{{ booking.transaction?.payment_gateway_ref || booking.booking_code }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Status Dana</span>
                        <span :class="['font-black', booking.transaction?.escrow_status === 'DISBURSED' ? 'text-emerald-600' : 'text-blue-600']">
                            {{ booking.transaction?.escrow_status === 'DISBURSED' ? 'Tercairkan ke Tentor' : 'Ditahan Aman (HELD)' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 3: PIN TATAP MUKA & VERIFIKASI KEHADIRAN          -->
            <!-- ======================================================== -->
            <div v-if="['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'].includes(booking.status)" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-[#355982]">Validasi Tatap Muka</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Wajib Sesi Selesai</span>
                        </div>
                        <h3 class="text-lg font-black text-slate-800">Verifikasi Dua Pihak (Selesai Bimbingan)</h3>
                        <p class="text-xs text-slate-500 leading-relaxed max-w-lg">
                            PIN 6 digit ini adalah kunci pencairan dana escrow. Murid memberikan PIN ini kepada tentor hanya setelah kegiatan bimbingan belajar tatap muka di rumah benar-benar selesai.
                        </p>

                        <!-- Status konfirmasi badge -->
                        <div class="flex flex-wrap gap-2 pt-2">
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.checked_in_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                📍 Check-in Tentor: {{ booking.checked_in_at ? 'Sudah Tiba' : 'Menunggu Tiba' }}
                            </span>
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.student_confirmed_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                🙋 Konfirmasi Murid: {{ booking.student_confirmed_at ? 'Selesai' : 'Menunggu' }}
                            </span>
                            <span :class="['px-2.5 py-1 rounded-lg text-xs font-bold border', booking.tutor_confirmed_at ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                🧑‍🏫 Verifikasi Tentor: {{ booking.tutor_confirmed_at ? 'Selesai' : 'Menunggu' }}
                            </span>
                        </div>
                    </div>

                    <!-- PIN Box Murid -->
                    <div class="bg-gradient-to-b from-blue-50 to-indigo-50 p-5 rounded-2xl border border-[#355982]/20 flex flex-col items-center justify-center text-center md:min-w-[240px]">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-widest">6-Digit PIN Murid</span>
                        <div class="text-3xl font-black font-mono tracking-widest text-[#355982] my-2 bg-white px-5 py-2 rounded-xl border border-slate-200/80 shadow-xs">
                            {{ booking.checkin_pin }}
                        </div>
                        <span class="text-[10px] text-slate-500 max-w-[200px]">Berikan ke tentor setelah selesai belajar di rumah.</span>
                    </div>
                </div>

                <!-- Action Controls Sesuai Peran -->
                <div class="mt-6 pt-6 border-t border-slate-100 flex flex-col sm:flex-row gap-3 justify-end items-center">
                    <!-- Sisi Tentor: Tombol Check-in -->
                    <div v-if="isTutor && !booking.checked_in_at">
                        <button
                            type="button"
                            @click="checkinByTutor"
                            class="px-5 py-2.5 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md shadow-[#355982]/20 hover:bg-[#284464] transition cursor-pointer flex items-center gap-1.5"
                        >
                            <span>📍</span>
                            <span>Saya Sudah Tiba di Lokasi (Check-in)</span>
                        </button>
                    </div>

                    <!-- Sisi Tentor: Input PIN Murid & Konfirmasi Pencairan -->
                    <div v-if="isTutor && !booking.tutor_confirmed_at" class="flex gap-2 w-full sm:w-auto">
                        <input
                            type="text"
                            v-model="tutorPinInput"
                            placeholder="6 digit PIN murid"
                            maxlength="6"
                            class="text-xs font-mono font-bold tracking-wider rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] py-2 px-3 w-44"
                        />
                        <button
                            type="button"
                            @click="confirmByTutor"
                            class="px-5 py-2.5 bg-[#E5DB91] text-[#6b6013] font-black text-xs rounded-xl shadow-md hover:bg-[#d8cd70] transition whitespace-nowrap cursor-pointer"
                        >
                            Verifikasi PIN &amp; Cairkan
                        </button>
                    </div>

                    <!-- Sisi Murid: Konfirmasi Selesai -->
                    <div v-if="!isTutor && !booking.student_confirmed_at">
                        <button
                            type="button"
                            @click="confirmByStudent"
                            class="px-6 py-3 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md shadow-[#355982]/20 hover:bg-[#284464] transition cursor-pointer flex items-center gap-2"
                        >
                            <span>✅</span>
                            <span>Konfirmasi Sesi Selesai</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION: DISPUTE / KENDALA (SENGKETA)                    -->
            <!-- ======================================================== -->
            <!-- 1. JIKA ADA SENGKETA (DISPUTE TELAH DIAJUKAN) -->
            <div
                v-if="booking.dispute"
                :class="[
                    'rounded-3xl p-6 sm:p-8 border shadow-sm print:hidden',
                    ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)
                        ? 'bg-amber-50/90 border-amber-300 text-amber-950'
                        : (booking.dispute.status === 'RESOLVED_REFUND' ? 'bg-rose-50 border-rose-300 text-rose-950' : 'bg-emerald-50 border-emerald-300 text-emerald-950')
                ]"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-black/10">
                    <div class="flex items-center gap-3">
                        <span class="text-3xl shrink-0">
                            {{ ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status) ? '⚠️' : '⚖️' }}
                        </span>
                        <div>
                            <span
                                :class="[
                                    'inline-block px-3 py-1 rounded-xl text-xs font-black tracking-wider uppercase border',
                                    ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)
                                        ? 'bg-amber-100 text-amber-900 border-amber-300'
                                        : (booking.dispute.status === 'RESOLVED_REFUND' ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300')
                                ]"
                            >
                                {{ ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status) ? 'SESI DALAM PROSES SENGKETA' : 'SENGKETA DISELESAIKAN' }}
                            </span>
                            <h3 class="text-lg font-black mt-1">Laporan Kendala / Sengketa Sesi</h3>
                        </div>
                    </div>

                    <div class="text-xs font-bold">
                        <span class="text-slate-500">Status Sengketa:</span>
                        <span class="ml-1.5 px-2.5 py-1 rounded-lg bg-white/80 border border-slate-200 shadow-2xs font-extrabold">
                            {{ disputeStatusLabel }}
                        </span>
                    </div>
                </div>

                <div class="mt-5 space-y-4 text-xs">
                    <!-- Reason and Date -->
                    <div class="bg-white/90 p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-2">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-slate-500 border-b border-slate-100 pb-2">
                            <span class="font-bold uppercase tracking-wider text-[11px] text-slate-700">Rincian Kendala / Alasan:</span>
                            <span class="text-[11px] font-medium">Tanggal Pengajuan: <strong class="text-slate-700">{{ formatDisputeDate(booking.dispute.created_at) }}</strong></span>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 leading-relaxed pt-1 whitespace-pre-wrap">
                            {{ booking.dispute.reason }}
                        </p>
                    </div>

                    <!-- Escrow Notice if under review -->
                    <div v-if="['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)" class="p-4 bg-amber-100/70 border border-amber-200/80 text-amber-900 rounded-2xl flex items-start gap-3">
                        <span class="text-lg shrink-0">🛡️</span>
                        <p class="leading-relaxed">
                            <strong>Perlindungan Escrow:</strong> Dana pemesanan sesi ini telah dibekukan sementara di sistem penampung TEGOH hingga tim mediasi Admin menyelesaikan pemeriksaan kronologi kendala.
                        </p>
                    </div>

                    <!-- Admin Resolution Note & Conclusion if resolved -->
                    <div v-if="isDisputeResolved" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                        <div>
                            <div class="flex items-center gap-2 text-slate-900 font-bold mb-1">
                                <span>📋</span>
                                <span class="uppercase tracking-wider text-[11px]">Catatan Resolusi Admin:</span>
                            </div>
                            <p class="text-xs text-slate-700 italic bg-slate-50 p-3.5 rounded-xl border border-slate-200 leading-relaxed">
                                "{{ booking.dispute.resolution_note || 'Pemeriksaan sengketa telah selesai dan diverifikasi oleh Admin TEGOH.' }}"
                            </p>
                        </div>

                        <div v-if="disputeConclusion" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-700">Kesimpulan / Keputusan:</span>
                                <span :class="[
                                    'px-3 py-1 rounded-xl text-xs font-black border',
                                    booking.dispute.status === 'RESOLVED_REFUND' ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300'
                                ]">
                                    {{ disputeConclusion }}
                                </span>
                            </div>
                            <span v-if="booking.dispute.resolved_at" class="text-[11px] text-slate-400">
                                Diselesaikan pada: {{ formatDisputeDate(booking.dispute.resolved_at) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. JIKA BELUM ADA DISPUTE & STATUS MEMENUHI SYARAT -->
            <div
                v-else-if="isEligibleForDispute"
                class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/90 shadow-sm print:hidden flex flex-col sm:flex-row items-center justify-between gap-4"
            >
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg">⚠️</span>
                        <h3 class="font-black text-slate-800 text-base">Mengalami Kendala pada Sesi Bimbingan?</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 max-w-xl">
                        Jika tentor tidak hadir, terlambat lebih dari 30 menit, atau materi tidak sesuai, Anda berhak mengajukan penengahan sengketa resmi ke Admin TEGOH.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openDisputeModal"
                    class="px-5 py-3 bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100 font-black text-xs rounded-xl shadow-2xs transition whitespace-nowrap cursor-pointer flex items-center gap-2 shrink-0"
                >
                    <span>⚠️</span>
                    <span>Laporkan Kendala / Ajukan Sengketa</span>
                </button>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 4: PESANAN DIBATALKAN / EXPIRED                  -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'CANCELLED'" class="bg-rose-50 border border-rose-200 rounded-3xl p-6 sm:p-8 print:hidden">
                <div class="flex items-start gap-4">
                    <span class="text-3xl">⚠️</span>
                    <div>
                        <h3 class="font-black text-rose-900 text-lg">Pesanan Dibatalkan</h3>
                        <p class="text-xs text-rose-700 mt-1 leading-relaxed">
                            Pesanan ini telah dibatalkan atau melewati batas waktu pembayaran 60 menit. Slot jadwal tentor telah dibebaskan kembali. Anda dapat membuat pesanan baru kapan saja.
                        </p>
                        <div class="mt-4">
                            <Link
                                :href="route('tutor.show', booking.tutor_id)"
                                class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-600 text-white font-black text-xs rounded-xl hover:bg-rose-700 transition"
                            >
                                Pesan Ulang Sesi Belajar &rarr;
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 5: REVIEW & ULASAN (JIKA SUDAH COMPLETED)         -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'COMPLETED' && !isTutor" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:hidden">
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
                                        'w-10 h-10 rounded-xl font-black text-sm border flex items-center justify-center transition cursor-pointer',
                                        reviewForm.rating >= r ? 'bg-amber-400 text-white border-amber-400 shadow-xs' : 'bg-slate-50 text-slate-400 border-slate-200'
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
                                class="w-full text-xs rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            :disabled="reviewForm.processing"
                            class="px-6 py-2.5 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md hover:bg-[#284464] transition disabled:opacity-50 cursor-pointer"
                        >
                            Kirim Ulasan
                        </button>
                    </form>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 6: INFORMASI SESI & RINCIAN BIAYA               -->
            <!-- ======================================================== -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 overflow-hidden divide-y divide-slate-100 print:shadow-none print:border-none">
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
                        <!-- Leaflet Mini Map -->
                        <div v-if="bookingCoordinates" class="w-full h-[200px] rounded-2xl overflow-hidden border border-slate-200 relative shadow-2xs z-10 mb-4">
                            <div ref="miniMapRef" class="w-full h-full"></div>
                            <div class="absolute bottom-2.5 left-2.5 z-20 bg-slate-900/80 backdrop-blur-md text-white px-2.5 py-1 rounded-lg text-[10px] font-mono flex items-center gap-1.5 pointer-events-none">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>{{ bookingCoordinates[0] }}, {{ bookingCoordinates[1] }}</span>
                            </div>
                        </div>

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
                        <div class="pt-2 print:hidden">
                            <a
                                :href="booking.gmaps_link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#355982] border border-[#355982]/30 rounded-xl text-xs font-bold hover:bg-[#355982]/5 transition shadow-2xs"
                            >
                                🗺️ Buka Rute di Google Maps &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Rincian Biaya & Transaksi -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Rincian Pembayaran &amp; Escrow</h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Honor Sesi Belajar ({{ booking.total_hours }} Jam)</span>
                            <span class="font-bold text-slate-800">{{ formatRupiah(booking.tutor_earnings) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Layanan &amp; Asuransi Platform TEGOH</span>
                            <span class="font-bold text-slate-800">{{ formatRupiah(booking.platform_fee) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-black pt-3 border-t border-slate-100 text-slate-900">
                            <span>Total Pembayaran</span>
                            <span class="text-[#355982] text-xl font-mono">{{ formatRupiah(booking.total_amount) }}</span>
                        </div>
                        <div class="flex justify-between text-xs pt-2 border-t border-slate-100">
                            <span class="text-slate-500">Status Dana Escrow:</span>
                            <span :class="booking.transaction?.escrow_status === 'DISBURSED' ? 'text-emerald-600 font-bold' : 'text-blue-600 font-bold'">
                                {{ booking.transaction?.escrow_status === 'DISBURSED' ? 'Tercairkan ke Dompet Tentor' : 'Ditahan Aman (HELD)' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Footer (Hidden on Print) -->
            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-2 print:hidden">
                <Link
                    :href="route('chat.show', booking.id)"
                    class="px-6 py-3.5 bg-[#355982] text-white font-black text-xs rounded-xl shadow-md shadow-[#355982]/20 hover:bg-[#284464] transition text-center flex items-center justify-center gap-2"
                >
                    💬 Buka Ruang Chat {{ isTutor ? 'Murid' : 'Tentor' }}
                </Link>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: AJUKAN SENGKETA / KENDALA                         -->
        <!-- ======================================================== -->
        <Modal :show="showDisputeModal" @close="closeDisputeModal" maxWidth="lg">
            <div class="p-6 sm:p-8">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg">⚠️</span>
                        <div>
                            <h3 class="font-black text-slate-900 text-lg">Laporkan Kendala / Ajukan Sengketa</h3>
                            <p class="text-xs text-slate-500">Pusat Mediasi &amp; Resolusi Escrow TEGOH</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeDisputeModal"
                        class="text-slate-400 hover:text-slate-700 font-bold text-lg p-1 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Kendala</label>
                        <select
                            v-model="disputeForm.category"
                            class="w-full text-xs font-bold rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 py-2.5 px-3 text-slate-800"
                            required
                        >
                            <option v-for="cat in disputeCategoryOptions" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Detail Alasan / Penjelasan Kendala</label>
                        <textarea
                            v-model="disputeForm.reason"
                            rows="4"
                            placeholder="Jelaskan secara rinci kronologi kendala yang dihadapi..."
                            class="w-full text-xs rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 p-3 leading-relaxed"
                            required
                        ></textarea>
                        <div v-if="disputeForm.errors.reason" class="text-rose-600 text-[11px] mt-1 font-bold">
                            {{ disputeForm.errors.reason }}
                        </div>
                    </div>

                    <!-- Info Note -->
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl text-xs flex items-start gap-3">
                        <span class="text-lg shrink-0">🛡️</span>
                        <p class="leading-relaxed font-medium">
                            Mengajukan sengketa akan membekukan dana di sistem escrow hingga ditengahi oleh Admin.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeDisputeModal"
                            class="px-5 py-2.5 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="disputeForm.processing || !disputeForm.reason.trim()"
                            class="px-6 py-2.5 bg-rose-600 text-white font-black text-xs rounded-xl shadow-md hover:bg-rose-700 disabled:opacity-50 transition cursor-pointer flex items-center gap-2"
                        >
                            <span v-if="disputeForm.processing" class="inline-block animate-spin">⌛</span>
                            <span>Kirim Laporan Sengketa</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    body {
        background-color: white !important;
    }
    nav, header, footer {
        display: none !important;
    }
}
</style>
