<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed, watch } from 'vue';

defineOptions({ layout: AuthenticatedLayout });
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
    cancellationPreview: Object,
    studentWalletBalance: Number,
    midtransClientKey: String,
    midtransIsProduction: Boolean,
    canSimulatePayment: Boolean,
    activeSlots: {
        type: Array,
        default: () => [],
    },
    existingBookings: {
        type: Array,
        default: () => [],
    },
});

const statusLabels = {
    'PENDING_PAYMENT': { label: 'Menunggu Pembayaran', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    'PAID': { label: 'Lunas (Escrow Ditahan)', bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200' },
    'CONFIRMED_BY_TUTOR': { label: 'Terkonfirmasi Tentor', bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    'IN_PROGRESS': { label: 'Sesi Berlangsung', bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200' },
    'COMPLETED': { label: 'Selesai (Escrow Dicairkan)', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    'CANCELLED': { label: 'Dibatalkan', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    'DISPUTED': { label: 'Sengketa Aktif', bg: 'bg-amber-50', text: 'text-amber-800', border: 'border-amber-300' },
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
const showPinDirect = ref(false);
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

// Cancel Booking Modal & Action (Student)
const showCancelModal = ref(false);
const cancelForm = useForm({
    reason: '',
});

const openCancelModal = () => {
    cancelForm.reset();
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    showCancelModal.value = false;
};

const submitCancel = () => {
    cancelForm.post(route('booking.cancel', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        },
    });
};

// Emergency Cancellation by Tutor
const showTutorCancelModal = ref(false);
const tutorCancelForm = useForm({
    reason: 'Sakit / Masalah Kesehatan',
    custom_reason: '',
});

const tutorCancelReasons = [
    'Sakit / Masalah Kesehatan',
    'Urusan Kampus / Akademik Darurat',
    'Kendala Transportasi / Cuaca Ekstrem',
    'Alasan Mendesak Lainnya',
];

const openTutorCancelModal = () => {
    tutorCancelForm.reset();
    showTutorCancelModal.value = true;
};

const closeTutorCancelModal = () => {
    showTutorCancelModal.value = false;
};

const submitTutorCancel = () => {
    const finalReason = tutorCancelForm.reason === 'Alasan Mendesak Lainnya' && tutorCancelForm.custom_reason.trim()
        ? tutorCancelForm.custom_reason.trim()
        : tutorCancelForm.reason;

    router.post(route('booking.tutor_cancel', props.booking.id), {
        reason: finalReason,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showTutorCancelModal.value = false;
        },
    });
};

// Pay with Wallet Balance
const showGatewayOptions = ref(false);
const isPayingWithWallet = ref(false);
const payWithWallet = () => {
    if (confirm('Konfirmasi Pemesanan & Pembayaran Sesi:\n\nGunakan saldo dompet TEGOH sebesar ' + formatRupiah(props.booking.total_amount) + ' untuk melunasi sesi bimbingan ini secara instan? Dana akan diamankan di Garansi Escrow TEGOH.')) {
        isPayingWithWallet.value = true;
        router.post(route('student.booking.pay_wallet', props.booking.id), {}, {
            onFinish: () => {
                isPayingWithWallet.value = false;
            }
        });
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
        router.post(route('booking.confirm', props.booking.id), {}, {
            onError: (errors) => alert(errors.pin || errors.booking || 'Konfirmasi gagal. Silakan coba lagi.'),
        });
    }
};

const confirmByTutor = () => {
    if (!tutorPinInput.value || tutorPinInput.value.trim().length !== 6) {
        alert('Masukkan 6 digit PIN verifikasi yang diberikan oleh murid!');
        return;
    }
    router.post(route('booking.confirm', props.booking.id), {
        pin: tutorPinInput.value.trim()
    }, {
        onError: (errors) => alert(errors.pin || errors.booking || 'Konfirmasi gagal. Silakan coba lagi.'),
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

// ========================================================
// JADWAL ULANG (RESCHEDULE) LOGIC & STATE
// ========================================================
const formatLocalDate = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

const todayIso = formatLocalDate(new Date());

const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const dayNamesShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const formatDisplayDate = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const parts = String(dateStr).split('T')[0].split('-');
        if (parts.length === 3) {
            const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
            return d.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    } catch (e) {
        return dateStr;
    }
};

const formatTimeRange = (start, end) => {
    if (!start) return '-';
    const s = String(start).slice(0, 5);
    const e = end ? String(end).slice(0, 5) : '';
    return e ? `${s} - ${e} WIB` : `${s} WIB`;
};

// Sesi berjarak minimal 2 jam dari sekarang (> H-2 jam)
const isMoreThan2HoursBeforeSession = computed(() => {
    if (!props.booking.scheduled_date || !props.booking.start_time) return false;
    try {
        const datePart = String(props.booking.scheduled_date).split('T')[0];
        const timePart = String(props.booking.start_time).slice(0, 8);
        const sessionDateTime = new Date(`${datePart}T${timePart}`);
        const diffMs = sessionDateTime.getTime() - Date.now();
        const diffMinutes = diffMs / (1000 * 60);
        return diffMinutes >= 120;
    } catch (e) {
        return false;
    }
});

const isReschedulePending = computed(() => {
    return props.booking.reschedule_status === 'PENDING_APPROVAL';
});

// Pihak penerima permohonan jadwal ulang (butuh persetujuan)
const isRescheduleReceiver = computed(() => {
    if (!isReschedulePending.value) return false;
    if (props.booking.reschedule_requested_by === 'STUDENT' && props.isTutor) return true;
    if (props.booking.reschedule_requested_by === 'TUTOR' && !props.isTutor) return true;
    return false;
});

// Pihak pengaju permohonan jadwal ulang (menunggu tanggapan lawan)
const isRescheduleRequester = computed(() => {
    if (!isReschedulePending.value) return false;
    if (props.booking.reschedule_requested_by === 'STUDENT' && !props.isTutor) return true;
    if (props.booking.reschedule_requested_by === 'TUTOR' && props.isTutor) return true;
    return false;
});

const requesterDisplayName = computed(() => {
    if (props.booking.reschedule_requested_by === 'STUDENT') {
        return props.booking.student?.name || 'Murid';
    }
    return props.booking.tutor?.user?.name || 'Tentor';
});

const receiverDisplayName = computed(() => {
    if (props.booking.reschedule_requested_by === 'STUDENT') {
        return props.booking.tutor?.user?.name || 'Tentor';
    }
    return props.booking.student?.name || 'Murid';
});

// Tombol Ajukan Jadwal Ulang aktif jika PAID/CONFIRMED_BY_TUTOR, belum check-in, bukan pending approval, dan > H-2 jam
const canRequestReschedule = computed(() => {
    return ['PAID', 'CONFIRMED_BY_TUTOR'].includes(props.booking.status)
        && props.booking.reschedule_status !== 'PENDING_APPROVAL'
        && !props.booking.checked_in_at
        && isMoreThan2HoursBeforeSession.value;
});

// Jika sesi sudah < H-2 jam
const isRescheduleClosedDueToTime = computed(() => {
    return ['PAID', 'CONFIRMED_BY_TUTOR'].includes(props.booking.status)
        && props.booking.reschedule_status !== 'PENDING_APPROVAL'
        && !props.booking.checked_in_at
        && !isMoreThan2HoursBeforeSession.value;
});

// Aksi Reschedule
const isApprovingReschedule = ref(false);
const isRejectingReschedule = ref(false);

const approveReschedule = () => {
    if (confirm('Konfirmasi Jadwal Ulang:\n\nSetujui pengalihan sesi bimbingan ke jadwal baru yang diajukan?')) {
        isApprovingReschedule.value = true;
        router.post(route('booking.reschedule.approve', props.booking.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                isApprovingReschedule.value = false;
            }
        });
    }
};

const rejectReschedule = () => {
    if (confirm('Konfirmasi Penolakan:\n\nTolak pengajuan jadwal ulang ini? Sesi bimbingan akan tetap berjalan sesuai jadwal semula.')) {
        isRejectingReschedule.value = true;
        router.post(route('booking.reschedule.reject', props.booking.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                isRejectingReschedule.value = false;
            }
        });
    }
};

// Modal Reschedule
const showRescheduleModal = ref(false);
const rescheduleForm = useForm({
    proposed_date: '',
    proposed_start_time: '',
    reason: '',
});

// Strip 14 Hari ke Depan
const availableRescheduleDates = computed(() => {
    const list = [];
    const base = new Date();
    const now = new Date();
    const currentMinutesPlus2Hours = now.getHours() * 60 + now.getMinutes() + 120;
    const hasAnySlotsConfigured = (props.activeSlots || []).length > 0;
    const durationMin = Math.round(Number(props.booking.total_hours || 2) * 60);

    for (let i = 0; i < 14; i++) {
        const d = new Date(base);
        d.setDate(base.getDate() + i);
        const iso = formatLocalDate(d);
        const dayOfWeek = d.getDay();
        const isToday = i === 0;

        let hasTutorSlot = false;

        if (hasAnySlotsConfigured) {
            const tutorSlotsForDay = (props.activeSlots || []).filter(
                (slot) => slot.day_of_week === dayOfWeek && slot.is_active
            );

            if (tutorSlotsForDay.length > 0) {
                if (isToday) {
                    hasTutorSlot = tutorSlotsForDay.some((slot) => {
                        if (!slot.start_time || !slot.end_time) return false;
                        const [startH, startM] = slot.start_time.substring(0, 5).split(':').map(Number);
                        const [endH, endM] = slot.end_time.substring(0, 5).split(':').map(Number);
                        const slotStartMin = startH * 60 + startM;
                        const slotEndMin = endH * 60 + endM;
                        for (let m = slotStartMin; m + durationMin <= slotEndMin; m += 30) {
                            if (m >= currentMinutesPlus2Hours) return true;
                        }
                        return false;
                    });
                } else {
                    hasTutorSlot = true;
                }
            }
        } else {
            if (isToday) {
                const fallbackStarts = [
                    '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '15:30', '16:00', '17:00', '18:30', '19:00'
                ];
                hasTutorSlot = fallbackStarts.some((t) => {
                    const [h, m] = t.split(':').map(Number);
                    return (h * 60 + m) >= currentMinutesPlus2Hours;
                });
            } else {
                hasTutorSlot = true;
            }
        }

        list.push({
            dateIso: iso,
            dayOfWeek,
            dayName: dayNames[dayOfWeek],
            dayShort: dayNamesShort[dayOfWeek],
            dayNumber: d.getDate(),
            monthShort: monthNamesShort[d.getMonth()],
            isToday,
            hasTutorSlot,
        });
    }
    return list;
});

// Grid Slot Jam Mulai yang Tersedia
const rescheduleTimeSlots = computed(() => {
    if (!rescheduleForm.proposed_date) return [];

    const selectedParts = rescheduleForm.proposed_date.split('-');
    const selectedD = new Date(Number(selectedParts[0]), Number(selectedParts[1]) - 1, Number(selectedParts[2]));
    const dayOfWeek = selectedD.getDay();

    const tutorSlotsForDay = (props.activeSlots || []).filter(
        (s) => s.day_of_week === dayOfWeek && s.is_active
    );
    const hasAnySlotsConfigured = (props.activeSlots || []).length > 0;

    if (hasAnySlotsConfigured && tutorSlotsForDay.length === 0) {
        return [];
    }

    const candidateTimes = new Set();
    const durationMin = Math.round(Number(props.booking.total_hours || 2) * 60);

    if (hasAnySlotsConfigured) {
        tutorSlotsForDay.forEach((slot) => {
            if (!slot.start_time || !slot.end_time) return;
            const [startH, startM] = slot.start_time.substring(0, 5).split(':').map(Number);
            const [endH, endM] = slot.end_time.substring(0, 5).split(':').map(Number);
            const slotStartMin = startH * 60 + startM;
            const slotEndMin = endH * 60 + endM;

            for (let m = slotStartMin; m + durationMin <= slotEndMin; m += 30) {
                const hStr = String(Math.floor(m / 60)).padStart(2, '0');
                const mStr = String(m % 60).padStart(2, '0');
                candidateTimes.add(`${hStr}:${mStr}`);
            }
        });
    } else {
        const fallbackStarts = [
            '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '15:30', '16:00', '17:00', '18:30', '19:00'
        ];
        fallbackStarts.forEach((t) => {
            const [h, m] = t.split(':').map(Number);
            const startMin = h * 60 + m;
            if (startMin + durationMin <= 21 * 60) {
                candidateTimes.add(t);
            }
        });
    }

    const sortedTimes = Array.from(candidateTimes).sort((a, b) => a.localeCompare(b));

    return sortedTimes.map((time) => {
        const [h, m] = time.split(':').map(Number);
        const startTotalMin = h * 60 + m;
        const endTotalMin = startTotalMin + durationMin;
        const endH = Math.floor(endTotalMin / 60);
        const endM = endTotalMin % 60;
        const timeEndStr = `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;

        // Syarat 1: Jika memilih hari ini, wajib berjarak minimal 2 jam (> now + 120 menit)
        let isPassed = false;
        if (rescheduleForm.proposed_date === todayIso) {
            const now = new Date();
            const currentMinutesPlus2Hours = now.getHours() * 60 + now.getMinutes() + 120;
            if (startTotalMin < currentMinutesPlus2Hours) {
                isPassed = true;
            }
        }

        // Syarat 2: Filter bentrok dengan existingBookings (kecuali pesanan ini sendiri)
        const isBooked = (props.existingBookings || []).some((b) => {
            if (b.id === props.booking.id) return false;
            if (b.scheduled_date !== rescheduleForm.proposed_date) return false;
            const bStart = b.start_time.substring(0, 5);
            const bEnd = b.end_time.substring(0, 5);
            return time < bEnd && timeEndStr > bStart;
        });

        let status = 'available';
        if (isPassed) {
            status = 'passed';
        } else if (isBooked) {
            status = 'booked';
        }

        return {
            time,
            timeEnd: timeEndStr,
            status,
            isBooked,
            isPassed,
        };
    });
});

const proposedSessionEndTime = computed(() => {
    if (!rescheduleForm.proposed_start_time) return '';
    const parts = rescheduleForm.proposed_start_time.split(':');
    const hours = parseInt(parts[0], 10);
    const minutes = parseInt(parts[1] || '0', 10);
    const totalMinutes = hours * 60 + minutes + Math.round(Number(props.booking.total_hours || 2) * 60);
    const endH = Math.floor(totalMinutes / 60);
    const endM = totalMinutes % 60;
    return `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
});

const openRescheduleModal = () => {
    rescheduleForm.reset();
    const firstActive = availableRescheduleDates.value.find((d) => d.hasTutorSlot && !d.isToday)
        || availableRescheduleDates.value.find((d) => d.hasTutorSlot)
        || availableRescheduleDates.value[1]
        || availableRescheduleDates.value[0];

    rescheduleForm.proposed_date = firstActive ? firstActive.dateIso : todayIso;
    rescheduleForm.proposed_start_time = '';
    rescheduleForm.reason = '';

    const firstSlot = rescheduleTimeSlots.value.find((s) => s.status === 'available');
    if (firstSlot) {
        rescheduleForm.proposed_start_time = firstSlot.time;
    }

    showRescheduleModal.value = true;
};

const closeRescheduleModal = () => {
    showRescheduleModal.value = false;
    rescheduleForm.reset();
};

const submitReschedule = () => {
    if (rescheduleForm.reason.trim().length < 5) {
        alert('Mohon tuliskan alasan jadwal ulang minimal 5 karakter.');
        return;
    }

    rescheduleForm.post(route('booking.reschedule.request', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            showRescheduleModal.value = false;
            rescheduleForm.reset();
        },
    });
};

watch(
    () => rescheduleForm.proposed_date,
    () => {
        rescheduleForm.proposed_start_time = '';
        const firstAvail = rescheduleTimeSlots.value.find((s) => s.status === 'available');
        if (firstAvail) {
            rescheduleForm.proposed_start_time = firstAvail.time;
        }
    }
);
</script>

<template>
    <Head :title="`Detail Pesanan - ${booking.booking_code}`" />

    <div>
        <!-- Print Header Only (Visible on Print) -->
        <div class="hidden print:block p-8 border-b border-slate-300">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="font-sans text-2xl font-bold text-[#355982] tracking-tight">TEGOH.ID</h1>
                    <p class="text-xs text-slate-500">Platform Bimbingan Belajar Tatap Muka Terpercaya</p>
                </div>
                <div class="text-right">
                    <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-lg">
                        BUKTI PEMBAYARAN RESMI
                    </span>
                    <p class="text-xs font-mono text-slate-600 mt-1">{{ invoiceNumber }}</p>
                </div>
            </div>
        </div>

        <!-- Banner Atas (Hidden on Print) -->
        <div class="bg-[#355982] pt-8 pb-20 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-4">
                    <Link
                        :href="isTutor ? route('tutor.schedule') : route('dashboard')"
                        class="p-2 -ml-2 rounded-full hover:bg-white/15 text-white/90 hover:text-white transition shrink-0 inline-flex items-center justify-center"
                        title="Kembali"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#E5DB91]">Kode Pemesanan</span>
                        <h1 class="font-sans tabular-nums text-2xl sm:text-3xl font-bold text-white mt-0.5 tracking-tight">{{ booking.booking_code }}</h1>
                    </div>
                    <div class="flex items-center gap-3">
                        <span :class="['px-3.5 py-1.5 rounded-lg text-xs font-bold border tracking-wide uppercase', currentStatus.bg, currentStatus.text, currentStatus.border]">
                            {{ currentStatus.label }}
                        </span>
                        <span v-if="booking.reschedule_status === 'PENDING_APPROVAL'" class="px-3 py-1.5 rounded-lg text-xs font-bold border tracking-wide uppercase bg-amber-400 text-slate-900 border-amber-300">
                            Jadwal Ulang Diajukan
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6 print:m-0 print:p-6 print:max-w-full">
            <!-- ======================================================== -->
            <!-- SECTION: STATUS / KARTU PENGAJUAN JADWAL ULANG          -->
            <!-- ======================================================== -->
            <!-- 1. KARTU PERMINTAAN JADWAL ULANG (SISI PENERIMA: BUTUH PERSETUJUAN) -->
            <div
                v-if="isRescheduleReceiver"
                class="bg-white rounded-2xl p-6 sm:p-7 border border-[#355982]/20 shadow-sm print:hidden"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#355982]/10 text-[#355982] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" />
                            </svg>
                        </div>
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-bold tracking-wider uppercase bg-amber-50 text-amber-800 border border-amber-200">
                                Menunggu Tanggapan Anda
                            </span>
                            <h3 class="text-base font-bold text-slate-900 mt-0.5">Permintaan Jadwal Ulang Sesi</h3>
                            <p class="text-xs text-slate-500">Diajukan oleh <strong class="text-slate-700 font-semibold">{{ requesterDisplayName }}</strong></p>
                        </div>
                    </div>
                </div>

                <!-- Perbandingan Waktu: Jadwal Semula vs Jadwal Baru -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 my-4">
                    <div class="bg-slate-50 border border-slate-200 p-3.5 rounded-xl space-y-1">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Jadwal Semula</span>
                        <div class="text-xs font-bold text-slate-800">
                            {{ formatDisplayDate(booking.scheduled_date) }}
                        </div>
                        <div class="text-xs text-slate-600">
                            Pukul {{ formatTimeRange(booking.start_time, booking.end_time) }} ({{ booking.total_hours }} Jam)
                        </div>
                    </div>

                    <div class="bg-emerald-50/70 border border-emerald-200 p-3.5 rounded-xl space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider block">Jadwal Baru yang Diajukan</span>
                            <span class="text-[10px] font-semibold text-emerald-700 bg-white/80 px-2 py-0.5 rounded border border-emerald-200">Pengajuan</span>
                        </div>
                        <div class="text-xs font-bold text-emerald-950">
                            {{ formatDisplayDate(booking.reschedule_proposed_date) }}
                        </div>
                        <div class="text-xs text-emerald-800">
                            Pukul {{ formatTimeRange(booking.reschedule_proposed_start_time, booking.reschedule_proposed_end_time) }} ({{ booking.total_hours }} Jam)
                        </div>
                    </div>
                </div>

                <!-- Alasan Pengajuan -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 mb-4">
                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Alasan Pengajuan:</div>
                    <p class="italic leading-relaxed whitespace-pre-wrap">"{{ booking.reschedule_reason || 'Tidak ada catatan alasan khusus.' }}"</p>
                </div>

                <!-- Aksi: Setujui atau Tolak -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        @click="rejectReschedule"
                        :disabled="isRejectingReschedule || isApprovingReschedule"
                        class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 hover:border-slate-300 font-semibold text-xs rounded-lg transition shadow-2xs text-center cursor-pointer disabled:opacity-50"
                    >
                        <span v-if="isRejectingReschedule">Memproses...</span>
                        <span v-else>Tolak</span>
                    </button>
                    <button
                        type="button"
                        @click="approveReschedule"
                        :disabled="isApprovingReschedule || isRejectingReschedule"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span v-if="isApprovingReschedule">Menyetujui...</span>
                        <span v-else>Setujui Jadwal Ulang</span>
                    </button>
                </div>
            </div>

            <!-- 2. BANNER INFORMATIF (SISI PENGAJU: MENUNGGU PERSETUJUAN LAWAN) -->
            <div
                v-else-if="isRescheduleRequester"
                class="bg-amber-50/70 border border-amber-200 rounded-2xl p-5 sm:p-6 text-amber-900 print:hidden"
            >
                <div class="flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-sm font-bold text-amber-950">
                                Pengajuan Jadwal Ulang Sedang Menunggu Persetujuan {{ receiverDisplayName }}
                            </h3>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-amber-800 bg-amber-100 px-2.5 py-0.5 rounded-full border border-amber-200 self-start sm:self-auto">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                <span>Menunggu Persetujuan</span>
                            </span>
                        </div>
                        <p class="text-xs text-amber-900 leading-relaxed">
                            Jadwal baru yang diajukan: <strong>{{ formatDisplayDate(booking.reschedule_proposed_date) }}</strong> pukul <strong>{{ formatTimeRange(booking.reschedule_proposed_start_time, booking.reschedule_proposed_end_time) }}</strong>.
                        </p>
                        <div v-if="booking.reschedule_reason" class="text-xs text-amber-800 bg-white/70 p-3 rounded-lg border border-amber-200/70 italic">
                            Alasan: "{{ booking.reschedule_reason }}"
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. NOTIFIKASI JADWAL ULANG BERHASIL DISETUJUI -->
            <div
                v-else-if="booking.reschedule_status === 'APPROVED'"
                class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-4 sm:p-5 print:hidden flex items-start gap-3"
            >
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </div>
                <div class="text-xs text-emerald-900">
                    <span class="font-bold block">Jadwal Sesi Berhasil Diperbarui</span>
                    <span>Jadwal bimbingan telah disesuaikan ke tanggal <strong>{{ formatDisplayDate(booking.scheduled_date) }}</strong> pukul <strong>{{ formatTimeRange(booking.start_time, booking.end_time) }}</strong> atas persetujuan kedua belah pihak.</span>
                </div>
            </div>

            <!-- 4. NOTIFIKASI JADWAL ULANG DITOLAK -->
            <div
                v-else-if="booking.reschedule_status === 'REJECTED'"
                class="bg-slate-50 border border-slate-200 rounded-2xl p-4 sm:p-5 print:hidden flex items-start gap-3 text-xs text-slate-700"
            >
                <div class="w-8 h-8 rounded-lg bg-slate-200 text-slate-600 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </div>
                <div>
                    <span class="font-bold text-slate-900 block">Pengajuan Jadwal Ulang Tidak Disetujui</span>
                    <span>Pengajuan jadwal ulang sebelumnya telah ditolak. Sesi bimbingan tetap berpedoman pada jadwal yang tertera.</span>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 1: MENUNGGU PEMBAYARAN (PENDING_PAYMENT)        -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'PENDING_PAYMENT'" class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:hidden">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 pb-6 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 text-lg">Menunggu Pembayaran</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Selesaikan pembayaran sebelum slot jadwal tentor dilepas.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Countdown Box -->
                    <div v-if="countdownText" class="bg-amber-50/80 border border-amber-200 px-5 py-3 rounded-xl flex items-center gap-3">
                        <span class="text-xs font-bold text-amber-800">Sisa Waktu Bayar:</span>
                        <span class="font-mono text-xl font-bold text-amber-900 tracking-wider animate-pulse">{{ countdownText }}</span>
                    </div>
                </div>

                <!-- Status Saldo Dompet Murid & Opsi Pembayaran Utama -->
                <div class="my-6 p-4 sm:p-5 rounded-xl border transition" :class="[studentWalletBalance >= booking.total_amount ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200']">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 mt-0.5" :class="[studentWalletBalance >= booking.total_amount ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700']">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs font-bold" :class="[studentWalletBalance >= booking.total_amount ? 'text-emerald-900' : 'text-slate-900']">
                                    Saldo Dompet TEGOH: {{ formatRupiah(studentWalletBalance) }}
                                </div>
                                <div class="text-[11px] mt-0.5" :class="[studentWalletBalance >= booking.total_amount ? 'text-emerald-700' : 'text-slate-500']">
                                    <span v-if="studentWalletBalance >= booking.total_amount">
                                        Saldo Anda mencukupi! Konfirmasi sekarang untuk melunasi pemesanan secara instan dengan perlindungan Escrow.
                                    </span>
                                    <span v-else>
                                        Saldo belum mencukupi untuk sesi ini (Total: {{ formatRupiah(booking.total_amount) }}). Kurang: <strong>{{ formatRupiah(booking.total_amount - studentWalletBalance) }}</strong>.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 flex items-center gap-2">
                            <Link
                                :href="route('student.wallet')"
                                class="text-xs font-bold text-[#355982] hover:underline"
                            >
                                Kelola Dompet →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons Sisi Murid -->
                <div v-if="!isTutor" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                        <!-- Opsi 1: Saldo Cukup -> Konfirmasi & Bayar dengan Saldo -->
                        <button
                            v-if="studentWalletBalance >= booking.total_amount"
                            type="button"
                            @click="payWithWallet"
                            :disabled="isPayingWithWallet"
                            class="w-full sm:w-auto px-6 py-3 bg-emerald-600 text-white font-bold text-xs rounded-lg hover:bg-emerald-700 shadow-xs transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span v-if="isPayingWithWallet">Memproses Konfirmasi...</span>
                            <span v-else>Konfirmasi &amp; Bayar Sesi ({{ formatRupiah(booking.total_amount) }})</span>
                        </button>

                        <!-- Opsi 2: Saldo Kurang -> Top Up Saldo Sekarang via QRIS -->
                        <Link
                            v-else
                            :href="route('student.wallet', { topup: 1, amount: booking.total_amount - studentWalletBalance })"
                            class="w-full sm:w-auto px-6 py-3 bg-emerald-600 text-white font-bold text-xs rounded-lg hover:bg-emerald-700 shadow-xs transition flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Top Up via QRIS ({{ formatRupiah(booking.total_amount - studentWalletBalance) }})</span>
                        </Link>

                        <!-- Tombol Simulasi Lunas Khusus Dev Staging -->
                        <button
                            v-if="canSimulatePayment"
                            type="button"
                            @click="simulatePayment"
                            class="px-3.5 py-3 bg-slate-100 text-slate-600 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                            title="Khusus pengujian staging: set lunas seketika"
                        >
                            Simulasi Lunas (Dev)
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="openCancelModal"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline py-2 px-3 transition cursor-pointer"
                    >
                        Batalkan Pesanan
                    </button>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 2: BUKTI PEMBAYARAN & ESCROW (E-RECEIPT RESMI)    -->
            <!-- ======================================================== -->
            <div v-if="isPaidOrHigher" class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:shadow-none print:border-none print:p-0">
                <!-- Receipt Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Pembayaran Terverifikasi (Escrow Aktif)</span>
                        </div>
                        <h2 class="text-xl font-semibold text-slate-900 mt-1">Kwitansi Resmi Bimbingan Tatap Muka</h2>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">No. Faktur: {{ invoiceNumber }}</p>
                    </div>

                    <div class="flex items-center gap-2 print:hidden">
                        <button
                            type="button"
                            @click="printReceipt"
                            class="px-3.5 py-2 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg transition cursor-pointer flex items-center gap-1.5 shadow-2xs"
                        >
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076.673-2.079 1.77-2.079h7.02c1.097 0 2.01 1.003 1.77 2.079l-1.07 4.814A1.875 1.875 0 0 1 14.618 20.25H9.382a1.875 1.875 0 0 1-1.83-1.467l-1.07-4.814Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 9.75v-3.75A2.25 2.25 0 0 0 17.25 3.75H6.75A2.25 2.25 0 0 0 4.5 6v3.75" />
                            </svg>
                            <span>Cetak Kwitansi</span>
                        </button>
                    </div>
                </div>

                <!-- Escrow Callout Badge -->
                <div class="my-6 p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#355982] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.002A11.959 11.959 0 0 1 12 2.714Z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-[#355982] uppercase tracking-wider">Jaminan Perlindungan Escrow TEGOH</h4>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Dana bimbingan sebesar <strong>{{ formatRupiah(booking.total_amount) }}</strong> tersimpan aman di rekening penampung resmi TEGOH. Dana hanya dicairkan ke dompet tentor setelah sesi tatap muka selesai dan kedua belah pihak mengonfirmasi PIN verifikasi.
                        </p>
                    </div>
                </div>

                <!-- Transaction Meta Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-100 text-xs mb-6">
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Metode Pembayaran</span>
                        <span class="font-bold text-slate-800">{{ booking.transaction?.payment_method || 'Midtrans Snap' }}</span>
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
                        <span :class="['font-bold', booking.transaction?.escrow_status === 'DISBURSED' ? 'text-emerald-600' : 'text-blue-600']">
                            {{ booking.transaction?.escrow_status === 'DISBURSED' ? 'Tercairkan ke Tentor' : 'Ditahan Aman (HELD)' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION: STATUS PEMBATALAN (JIKA STATUS CANCELLED)        -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'CANCELLED'" class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 shadow-sm print:hidden">
                <div class="p-4 sm:p-5 rounded-xl bg-rose-50 border border-rose-200/90 flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-sm font-bold text-rose-900">Sesi Bimbingan Dibatalkan</h3>
                            <span class="text-[11px] font-semibold text-rose-700 bg-rose-100 px-2.5 py-0.5 rounded-md self-start sm:self-auto border border-rose-200">
                                Status: Dibatalkan
                            </span>
                        </div>
                        <p class="text-xs text-rose-700 leading-relaxed">
                            Pesanan ini dibatalkan oleh <strong class="font-semibold">{{ booking.cancelled_by === 'TUTOR' ? 'Tentor' : (booking.cancelled_by === 'ADMIN' ? 'Admin' : (booking.cancelled_by === 'STUDENT' ? 'Murid' : 'Sistem (Batas Waktu Pembayaran)')) }}</strong>.
                            <span v-if="booking.cancellation_reason" class="block mt-0.5 font-medium">Alasan: "{{ booking.cancellation_reason }}"</span>
                        </p>
                        <div v-if="booking.refund_amount > 0" class="pt-1.5 flex items-center gap-2 text-xs font-semibold text-emerald-800">
                            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>Pengembalian dana sebesar {{ formatRupiah(booking.refund_amount) }} telah dikembalikan ke Saldo Dompet Murid.</span>
                        </div>
                        <p v-if="isTutor" class="text-xs text-slate-500 pt-1">
                            Slot jadwal mengajar Anda pada jam ini telah otomatis dibebaskan kembali dan dapat dipesan oleh murid lain.
                        </p>
                        <div class="pt-3 flex flex-wrap gap-2.5">
                            <Link
                                v-if="!isTutor"
                                :href="route('student.tutor_profile', booking.tutor_id)"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-[#355982] hover:bg-[#284464] text-white font-semibold text-xs rounded-lg transition shadow-2xs"
                            >
                                <span>Pesan Ulang Sesi Belajar</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                                </svg>
                            </Link>
                            <Link
                                v-else
                                :href="route('tutor.schedule')"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-semibold text-xs rounded-lg transition shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                                </svg>
                                <span>Kembali ke Jadwal Mengajar</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 3: PROGRES SESI & VERIFIKASI KEHADIRAN           -->
            <!-- ======================================================== -->
            <div v-if="['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'].includes(booking.status)" class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/90 shadow-2xs print:hidden">
                <!-- Header Status Sesi -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight">Progres Sesi &amp; Verifikasi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ isTutor ? 'Catat kedatangan di lokasi murid dan lakukan verifikasi PIN untuk menyelesaikan sesi.' : 'Pantau kedatangan tentor dan berikan PIN verifikasi setelah bimbingan belajar selesai.' }}
                        </p>
                    </div>
                    <div class="self-start sm:self-auto">
                        <span
                            :class="[
                                'px-3 py-1 rounded-full text-xs font-semibold border flex items-center gap-1.5',
                                booking.tutor_confirmed_at
                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                    : (booking.checked_in_at
                                        ? 'bg-blue-50 text-[#355982] border-blue-200'
                                        : 'bg-slate-100 text-slate-600 border-slate-200')
                            ]"
                        >
                            <span
                                class="w-2 h-2 rounded-full"
                                :class="booking.tutor_confirmed_at ? 'bg-emerald-500' : (booking.checked_in_at ? 'bg-[#355982] animate-pulse' : 'bg-slate-400')"
                            ></span>
                            <span>{{ booking.tutor_confirmed_at ? 'Sesi Selesai' : (booking.checked_in_at ? 'Sesi Berlangsung' : 'Menunggu Kedatangan') }}</span>
                        </span>
                    </div>
                </div>

                <!-- 3-Step Linear Session Stepper -->
                <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-100 text-center">
                    <div class="space-y-0.5">
                        <div class="flex items-center justify-center gap-1.5 text-xs font-semibold" :class="booking.checked_in_at ? 'text-emerald-700' : 'text-[#355982]'">
                            <svg v-if="booking.checked_in_at" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="m16.704 4.153-8 8a.75.75 0 0 1-1.06 0l-4-4a.75.75 0 1 1 1.06-1.06L8.174 10.56l7.47-7.47a.75.75 0 0 1 1.06 1.06Z" clip-rule="evenodd" />
                            </svg>
                            <span v-else class="w-2 h-2 rounded-full bg-[#355982]"></span>
                            <span>1. Kedatangan</span>
                        </div>
                        <p class="text-[11px] text-slate-500">{{ booking.checked_in_at ? 'Tiba di Lokasi' : 'Menuju Rumah' }}</p>
                    </div>
                    <div class="space-y-0.5 border-x border-slate-100 px-2">
                        <div class="flex items-center justify-center gap-1.5 text-xs font-semibold" :class="booking.tutor_confirmed_at ? 'text-emerald-700' : (booking.checked_in_at ? 'text-[#355982]' : 'text-slate-400')">
                            <svg v-if="booking.tutor_confirmed_at" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="m16.704 4.153-8 8a.75.75 0 0 1-1.06 0l-4-4a.75.75 0 1 1 1.06-1.06L8.174 10.56l7.47-7.47a.75.75 0 0 1 1.06 1.06Z" clip-rule="evenodd" />
                            </svg>
                            <span v-else class="w-2 h-2 rounded-full" :class="booking.checked_in_at ? 'bg-[#355982]' : 'bg-slate-300'"></span>
                            <span>2. Bimbingan</span>
                        </div>
                        <p class="text-[11px] text-slate-500">{{ booking.tutor_confirmed_at ? 'Selesai' : (booking.checked_in_at ? 'Berlangsung' : 'Menunggu') }}</p>
                    </div>
                    <div class="space-y-0.5">
                        <div class="flex items-center justify-center gap-1.5 text-xs font-semibold" :class="booking.tutor_confirmed_at ? 'text-emerald-700' : 'text-slate-400'">
                            <svg v-if="booking.tutor_confirmed_at" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="m16.704 4.153-8 8a.75.75 0 0 1-1.06 0l-4-4a.75.75 0 1 1 1.06-1.06L8.174 10.56l7.47-7.47a.75.75 0 0 1 1.06 1.06Z" clip-rule="evenodd" />
                            </svg>
                            <span v-else class="w-2 h-2 rounded-full bg-slate-300"></span>
                            <span>3. Verifikasi PIN</span>
                        </div>
                        <p class="text-[11px] text-slate-500">{{ booking.tutor_confirmed_at ? 'Terverifikasi' : 'Belum Selesai' }}</p>
                    </div>
                </div>

                <!-- ============================================== -->
                <!-- SISI MURID: PIN KREDENSIAL                     -->
                <!-- ============================================== -->
                <div v-if="!isTutor" class="mt-4 space-y-4">
                    <div v-if="booking.checkin_pin" class="p-4 sm:p-5 bg-slate-50 border border-slate-200/80 rounded-xl flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="space-y-1 text-center sm:text-left">
                            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">PIN Verifikasi Bimbingan</span>
                            <p class="text-xs text-slate-600">Berikan 6 digit PIN ini ke tentor hanya setelah kegiatan bimbingan belajar tatap muka selesai.</p>
                        </div>
                        <div class="px-5 py-2.5 bg-white border border-slate-200 rounded-lg shadow-2xs text-center shrink-0">
                            <span class="text-2xl font-bold font-mono tracking-[0.25em] text-[#355982] pl-1">
                                {{ booking.checkin_pin }}
                            </span>
                        </div>
                    </div>

                    <div v-if="!booking.student_confirmed_at" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-1">
                        <button
                            v-if="canRequestReschedule"
                            type="button"
                            @click="openRescheduleModal"
                            class="px-4 py-2.5 bg-white hover:bg-slate-50 text-[#355982] border border-[#355982]/30 hover:border-[#355982] font-semibold text-xs rounded-lg transition cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs text-center"
                        >
                            <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" />
                            </svg>
                            <span>Ajukan Jadwal Ulang</span>
                        </button>
                        <button
                            type="button"
                            @click="openCancelModal"
                            class="px-4 py-2.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50 border border-slate-200 hover:border-rose-200 font-semibold text-xs rounded-lg transition cursor-pointer text-center"
                        >
                            Batalkan Pesanan
                        </button>
                        <button
                            type="button"
                            @click="confirmByStudent"
                            class="px-5 py-2.5 bg-[#355982] hover:bg-[#284464] text-white font-semibold text-xs rounded-lg shadow-xs transition cursor-pointer flex items-center justify-center gap-2"
                        >
                            <span>Konfirmasi Sesi Selesai</span>
                        </button>
                    </div>
                    <div v-if="isRescheduleClosedDueToTime && !booking.student_confirmed_at" class="text-[11px] text-slate-400 text-right">
                        Pengajuan jadwal ulang mandiri telah ditutup karena sesi dimulai dalam kurang dari 2 jam. Silakan koordinasikan via fitur chat.
                    </div>
                </div>

                <!-- ============================================== -->
                <!-- SISI TENTOR: CHECK-IN & INPUT PIN              -->
                <!-- ============================================== -->
                <div v-else class="mt-4 space-y-4">
                    <!-- Tahap 1: Belum Check-in -->
                    <div v-if="!booking.checked_in_at && !showPinDirect" class="p-4 sm:p-5 bg-slate-50 border border-slate-200/80 rounded-xl flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-slate-900">Konfirmasi Kedatangan di Lokasi</h4>
                            <p class="text-xs text-slate-500">Tekan tombol saat Anda telah tiba di rumah murid untuk memulai sesi.</p>
                            <p class="text-[11px] text-slate-400">
                                Sudah selesai mengajar?
                                <button type="button" @click="showPinDirect = true" class="text-[#355982] font-semibold hover:underline cursor-pointer">
                                    Masukkan PIN murid langsung
                                </button>
                            </p>
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                            <button
                                v-if="canRequestReschedule"
                                type="button"
                                @click="openRescheduleModal"
                                class="w-full sm:w-auto px-4 py-2.5 bg-white hover:bg-slate-50 text-[#355982] border border-[#355982]/30 hover:border-[#355982] font-semibold text-xs rounded-lg transition cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs text-center"
                            >
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" />
                                </svg>
                                <span>Ajukan Jadwal Ulang</span>
                            </button>
                            <button
                                type="button"
                                @click="checkinByTutor"
                                class="w-full sm:w-auto px-5 py-2.5 bg-[#355982] text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-[#284464] transition cursor-pointer flex items-center justify-center gap-2"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.36 7.587a15.766 15.766 0 0 0 2.273 1.765 11.758 11.758 0 0 0 .758.433l.28.14.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                </svg>
                                <span>Saya Sudah Tiba di Lokasi</span>
                            </button>
                            <button
                                type="button"
                                @click="openTutorCancelModal"
                                class="w-full sm:w-auto px-3.5 py-2.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50 border border-slate-200 hover:border-rose-200 font-semibold text-xs rounded-lg transition cursor-pointer text-center"
                            >
                                Batalkan Sesi (Darurat)
                            </button>
                        </div>
                    </div>
                    <div v-if="isRescheduleClosedDueToTime && !booking.checked_in_at" class="text-[11px] text-slate-400 text-right">
                        Pengajuan jadwal ulang mandiri telah ditutup karena sesi dimulai dalam kurang dari 2 jam. Silakan koordinasikan via fitur chat.
                    </div>

                    <!-- Tahap 2: Sudah Check-in (atau Buka Input PIN Langsung) -->
                    <div v-else-if="!booking.tutor_confirmed_at" class="p-4 sm:p-5 bg-emerald-50/60 border border-emerald-200/80 rounded-xl flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-slate-900">Selesaikan Sesi dengan PIN</h4>
                            <p class="text-xs text-slate-600">Minta 6 digit PIN dari murid untuk menyelesaikan sesi dan mencairkan honor.</p>
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto shrink-0">
                            <input
                                type="text"
                                v-model="tutorPinInput"
                                placeholder="PIN 6 Digit"
                                maxlength="6"
                                class="text-xs font-mono font-bold tracking-widest text-center sm:text-left rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] py-2 px-3 w-full sm:w-36 bg-white"
                            />
                            <button
                                type="button"
                                @click="confirmByTutor"
                                class="w-full sm:w-auto px-4 py-2.5 bg-emerald-600 text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-emerald-700 transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Verifikasi PIN &amp; Cairkan</span>
                            </button>
                            <button
                                type="button"
                                @click="openTutorCancelModal"
                                class="w-full sm:w-auto px-3 py-2.5 text-rose-600 hover:text-rose-700 hover:bg-rose-50 border border-slate-200 hover:border-rose-200 font-semibold text-xs rounded-lg transition cursor-pointer text-center"
                            >
                                Kendala
                            </button>
                        </div>
                    </div>

                    <!-- Tahap 3: Tentor Sudah Konfirmasi -->
                    <div v-else class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-3">
                        <div class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </div>
                        <span class="text-xs font-semibold text-emerald-800">
                            Sesi bimbingan telah selesai diverifikasi. Honor telah otomatis ditransfer ke dompet tentor Anda.
                        </span>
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
                    'rounded-2xl p-6 sm:p-8 border shadow-sm print:hidden',
                    ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)
                        ? 'bg-amber-50/90 border-amber-300 text-amber-950'
                        : (booking.dispute.status === 'RESOLVED_REFUND' ? 'bg-rose-50 border-rose-300 text-rose-950' : 'bg-emerald-50 border-emerald-300 text-emerald-950')
                ]"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-black/10">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status) ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'">
                            <svg v-if="['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                            <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        </div>
                        <div>
                            <span
                                :class="[
                                    'inline-block px-3 py-1 rounded-lg text-xs font-bold tracking-wider uppercase border',
                                    ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status)
                                        ? 'bg-amber-100 text-amber-900 border-amber-300'
                                        : (booking.dispute.status === 'RESOLVED_REFUND' ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300')
                                ]"
                            >
                                {{ ['OPEN', 'UNDER_REVIEW'].includes(booking.dispute.status) ? 'SESI DALAM PROSES SENGKETA' : 'SENGKETA DISELESAIKAN' }}
                            </span>
                            <h3 class="text-lg font-bold mt-1">Laporan Kendala / Sengketa Sesi</h3>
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
                        <svg class="w-4 h-4 text-amber-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.002A11.959 11.959 0 0 1 12 2.714Z" /></svg>
                        <p class="leading-relaxed">
                            <strong>Perlindungan Escrow:</strong> Dana pemesanan sesi ini telah dibekukan sementara di sistem penampung TEGOH hingga tim mediasi Admin menyelesaikan pemeriksaan kronologi kendala.
                        </p>
                    </div>

                    <!-- Admin Resolution Note & Conclusion if resolved -->
                    <div v-if="isDisputeResolved" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-3">
                        <div>
                            <div class="flex items-center gap-2 text-slate-900 font-bold mb-1">
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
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
                                    'px-3 py-1 rounded-lg text-xs font-bold border',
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
                class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/90 shadow-sm print:hidden flex flex-col sm:flex-row items-center justify-between gap-4"
            >
                <div>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-700 flex items-center justify-center shrink-0"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg></div>
                        <h3 class="font-bold text-slate-800 text-base">Mengalami Kendala pada Sesi Bimbingan?</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 max-w-xl">
                        Jika tentor tidak hadir, terlambat lebih dari 30 menit, atau materi tidak sesuai, Anda berhak mengajukan penengahan sengketa resmi ke Admin TEGOH.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openDisputeModal"
                    class="px-5 py-2.5 bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100 font-bold text-xs rounded-lg shadow-2xs transition whitespace-nowrap cursor-pointer flex items-center gap-2 shrink-0"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                    <span>Laporkan Kendala</span>
                </button>
            </div>


            <!-- ======================================================== -->
            <!-- SECTION 5: REVIEW & ULASAN (JIKA SUDAH COMPLETED)         -->
            <!-- ======================================================== -->
            <div v-if="booking.status === 'COMPLETED' && !isTutor" class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-sm print:hidden">
                <div v-if="booking.review">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Ulasan Anda untuk Sesi Ini</h2>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div class="flex items-center gap-1 mb-2">
                            <div class="flex items-center">
                                <svg
                                    v-for="star in 5"
                                    :key="star"
                                    class="w-3.5 h-3.5"
                                    :class="star <= booking.review.rating ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'"
                                    viewBox="0 0 20 20"
                                >
                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <span class="text-xs font-bold text-slate-700 ml-1.5">{{ booking.review.rating }}.0 / 5.0</span>
                        </div>
                        <p class="text-xs text-slate-600 italic">"{{ booking.review.comment || 'Tidak ada komentar tertulis.' }}"</p>
                    </div>
                </div>
                <div v-else>
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Beri Penilaian &amp; Ulasan</h2>
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Bagaimana pengalaman belajar dengan {{ booking.tutor?.user?.name }}?</h3>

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
                                        'w-11 h-10 rounded-lg font-bold text-xs border flex items-center justify-center gap-1 transition cursor-pointer',
                                        reviewForm.rating >= r ? 'bg-amber-400 text-white border-amber-400 shadow-2xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                                    ]"
                                >
                                    <span>{{ r }}</span>
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Ulasan / Masukan</label>
                            <textarea
                                v-model="reviewForm.comment"
                                rows="2"
                                placeholder="Ceritakan bagaimana cara mengajar tentor, ketepatan waktu, dan pemahaman materi..."
                                class="w-full text-xs rounded-lg border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            :disabled="reviewForm.processing"
                            class="px-6 py-2.5 bg-[#355982] text-white font-bold text-xs rounded-lg shadow-sm hover:bg-[#264263] transition disabled:opacity-50 cursor-pointer"
                        >
                            Kirim Ulasan
                        </button>
                    </form>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- SECTION 6: INFORMASI SESI & RINCIAN BIAYA               -->
            <!-- ======================================================== -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden divide-y divide-slate-100 print:shadow-none print:border-none">
                <!-- Sesi & Profil Rekan Belajar -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">
                        {{ isTutor ? 'Informasi Murid & Sesi' : 'Informasi Sesi Belajar' }}
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="flex items-center gap-4">
                            <UserAvatar
                                :src="isTutor ? (booking.student?.avatar_full_url || null) : booking.tutor?.user?.avatar_full_url"
                                :name="isTutor ? (booking.student?.name || 'Murid') : (booking.tutor?.user?.name || 'Tentor')"
                                size="lg"
                            />
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    {{ isTutor ? 'Murid' : 'Tentor' }}
                                </div>
                                <h3 class="font-bold text-slate-800 text-base">
                                    {{ isTutor ? (booking.student?.name || 'Murid') : (booking.tutor?.user?.name || 'Tentor') }}
                                </h3>
                                <p v-if="!isTutor" class="text-xs text-slate-500 font-medium">{{ booking.tutor?.university }}</p>
                                <p v-if="!isTutor" class="text-xs text-slate-400">{{ booking.tutor?.major }}</p>
                                <p v-if="isTutor && booking.student?.phone" class="text-xs text-slate-600 font-medium mt-0.5">
                                    Kontak: {{ booking.student?.phone }}
                                </p>
                                <p v-if="isTutor && booking.student?.school_name" class="text-xs text-slate-400">
                                    {{ booking.student?.school_name }} (Kelas {{ booking.student?.grade || '-' }})
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2 bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-medium">Mata Pelajaran:</span>
                                <span class="font-bold text-slate-800">{{ booking.subject_name }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-medium">Tanggal:</span>
                                <span class="font-bold text-slate-800">{{ booking.scheduled_date }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500 font-medium">Waktu:</span>
                                <span class="font-bold text-slate-800">{{ booking.start_time?.slice(0, 5) }} - {{ booking.end_time?.slice(0, 5) }} WIB ({{ booking.total_hours }} Jam)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lokasi Tatap Muka -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Lokasi Belajar Tatap Muka</h2>
                    <div class="bg-slate-50 p-5 rounded-xl border border-slate-100 space-y-3">
                        <!-- Leaflet Mini Map -->
                        <div v-if="bookingCoordinates" class="w-full h-[200px] rounded-xl overflow-hidden border border-slate-200 relative shadow-2xs z-10 mb-4">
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
                                class="inline-flex items-center gap-2 px-4 py-2 bg-white text-[#355982] border border-[#355982]/30 rounded-lg text-xs font-bold hover:bg-[#355982]/5 transition shadow-2xs"
                            >
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.688A1.125 1.125 0 0 0 3 6.694v13.06c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z" />
                                </svg>
                                <span>Buka Rute di Google Maps &rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Rincian Biaya & Transaksi -->
                <div class="p-6 sm:p-8">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Rincian Pembayaran &amp; Escrow</h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Honor Sesi Belajar ({{ booking.total_hours }} Jam)</span>
                            <span class="font-bold text-slate-800">{{ formatRupiah(booking.tutor_earnings) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Layanan &amp; Asuransi Platform TEGOH</span>
                            <span class="font-bold text-slate-800">{{ formatRupiah(booking.platform_fee) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-bold pt-3 border-t border-slate-100 text-slate-900">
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
            <div class="flex flex-col sm:flex-row justify-end items-stretch sm:items-center gap-3 pt-2 print:hidden">
                <button
                    v-if="canRequestReschedule"
                    type="button"
                    @click="openRescheduleModal"
                    class="px-5 py-3 bg-white hover:bg-slate-50 text-[#355982] border border-[#355982]/30 hover:border-[#355982] font-semibold text-xs rounded-xl shadow-2xs transition flex items-center justify-center gap-2 cursor-pointer"
                >
                    <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v7.5" />
                    </svg>
                    <span>Ajukan Jadwal Ulang</span>
                </button>
                <Link
                    :href="route('chat.show', booking.id)"
                    class="px-6 py-3 bg-[#355982] text-white font-semibold text-xs rounded-xl shadow-sm hover:bg-[#284464] transition text-center flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.974-.94 6.342 6.342 0 0 0 .601-2.457C3.36 16.12 3 14.15 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                    <span>Buka Ruang Chat {{ isTutor ? 'Murid' : 'Tentor' }}</span>
                </Link>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: PEMBATALAN OLEH SISWA (STUDENT CANCELLATION)      -->
        <!-- ======================================================== -->
        <Modal :show="showCancelModal" @close="closeCancelModal" maxWidth="lg">
            <div class="p-6 sm:p-7">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Batalkan Pesanan Bimbingan</h3>
                        <p class="text-xs text-slate-500">Ketentuan pengembalian dana bimbingan TEGOH</p>
                    </div>
                    <button
                        type="button"
                        @click="closeCancelModal"
                        class="text-slate-400 hover:text-slate-700 font-bold text-base p-1 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <!-- Info Jendela Waktu Pembatalan -->
                <div v-if="cancellationPreview" class="mb-5 p-4 rounded-xl border text-xs space-y-2" :class="cancellationPreview.can_cancel ? 'bg-slate-50 border-slate-200' : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-600">Jendela Waktu:</span>
                        <span class="font-bold text-slate-900">{{ cancellationPreview.window_label }}</span>
                    </div>
                    <p class="leading-relaxed text-slate-600">
                        {{ cancellationPreview.description }}
                    </p>
                    <div v-if="cancellationPreview.can_cancel && booking.status !== 'PENDING_PAYMENT'" class="pt-2 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-semibold text-slate-700">Estimasi Masuk ke Dompet:</span>
                        <span class="font-bold text-emerald-700 text-sm font-mono">{{ formatRupiah(cancellationPreview.refund_amount) }}</span>
                    </div>
                </div>

                <!-- Jika Terkunci (< 2 Jam) -->
                <div v-if="cancellationPreview && !cancellationPreview.can_cancel" class="space-y-4">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Sesi bimbingan dimulai kurang dari 2 jam lagi. Untuk menjaga kepastian waktu tentor, pembatalan mandiri tidak dapat diproses langsung.
                    </p>
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                        >
                            Tutup
                        </button>
                        <button
                            type="button"
                            @click="closeCancelModal(); openDisputeModal();"
                            class="px-5 py-2.5 bg-amber-600 text-white font-semibold text-xs rounded-lg hover:bg-amber-700 transition cursor-pointer"
                        >
                            Ajukan Sengketa (Dispute)
                        </button>
                    </div>
                </div>

                <!-- Jika Boleh Batal -->
                <form v-else @submit.prevent="submitCancel" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Pembatalan (Opsional)</label>
                        <textarea
                            v-model="cancelForm.reason"
                            rows="3"
                            placeholder="Tuliskan alasan pembatalan bimbingan..."
                            class="w-full text-xs rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-slate-50/50 p-3 leading-relaxed"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                        >
                            Kembali
                        </button>
                        <button
                            type="submit"
                            :disabled="cancelForm.processing"
                            class="px-5 py-2.5 bg-rose-600 text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-rose-700 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span v-if="cancelForm.processing">Memproses...</span>
                            <span v-else>Konfirmasi Batalkan Pesanan</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ======================================================== -->
        <!-- MODAL: PEMBATALAN DARURAT TENTOR (TUTOR EMERGENCY CANCEL) -->
        <!-- ======================================================== -->
        <Modal :show="showTutorCancelModal" @close="closeTutorCancelModal" maxWidth="lg">
            <div class="p-6 sm:p-7">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Pembatalan Sesi Darurat (Tentor)</h3>
                        <p class="text-xs text-slate-500">Protokol darurat ketidakhadiran pengajar</p>
                    </div>
                    <button
                        type="button"
                        @click="closeTutorCancelModal"
                        class="text-slate-400 hover:text-slate-700 font-bold text-base p-1 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <!-- Kebijakan Darurat Callout -->
                <div class="mb-5 p-4 rounded-xl border border-amber-200 bg-amber-50/70 text-xs text-amber-900 space-y-2">
                    <div class="font-bold flex items-center gap-1.5 text-amber-950">
                        <span>Pemberitahuan Penting:</span>
                    </div>
                    <p class="leading-relaxed">
                        100% total biaya yang dibayarkan murid ({{ formatRupiah(booking.total_amount) }}) akan langsung dikembalikan ke Saldo Dompet Murid seketika.
                    </p>
                    <p class="leading-relaxed text-[11px] text-amber-800">
                        Kuota pembatalan darurat tentor bebas penalti adalah maksimal 1 kali per 30 hari.
                    </p>
                </div>

                <form @submit.prevent="submitTutorCancel" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Resmi Pembatalan Darurat</label>
                        <select
                            v-model="tutorCancelForm.reason"
                            class="w-full text-xs font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-white py-2.5 px-3 text-slate-800"
                            required
                        >
                            <option v-for="r in tutorCancelReasons" :key="r" :value="r">
                                {{ r }}
                            </option>
                        </select>
                    </div>

                    <div v-if="tutorCancelForm.reason === 'Alasan Mendesak Lainnya'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jelaskan Kendala Mendesak</label>
                        <textarea
                            v-model="tutorCancelForm.custom_reason"
                            rows="3"
                            placeholder="Jelaskan kondisi darurat yang dialami..."
                            class="w-full text-xs rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-slate-50/50 p-3 leading-relaxed"
                            required
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeTutorCancelModal"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                        >
                            Kembali
                        </button>
                        <button
                            type="submit"
                            :disabled="tutorCancelForm.processing"
                            class="px-5 py-2.5 bg-rose-600 text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-rose-700 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span v-if="tutorCancelForm.processing">Memproses...</span>
                            <span v-else>Konfirmasi Pembatalan Darurat</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ======================================================== -->
        <!-- MODAL: AJUKAN SENGKETA / KENDALA                         -->
        <!-- ======================================================== -->
        <Modal :show="showDisputeModal" @close="closeDisputeModal" maxWidth="lg">
            <div class="p-6 sm:p-7">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Laporkan Kendala / Ajukan Sengketa</h3>
                        <p class="text-xs text-slate-500">Pusat Mediasi &amp; Resolusi Escrow TEGOH</p>
                    </div>
                    <button
                        type="button"
                        @click="closeDisputeModal"
                        class="text-slate-400 hover:text-slate-700 font-bold text-base p-1 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitDispute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Kendala</label>
                        <select
                            v-model="disputeForm.category"
                            class="w-full text-xs font-medium rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-white py-2.5 px-3 text-slate-800"
                            required
                        >
                            <option v-for="cat in disputeCategoryOptions" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Detail Alasan / Penjelasan Kendala</label>
                        <textarea
                            v-model="disputeForm.reason"
                            rows="4"
                            placeholder="Jelaskan secara rinci kronologi kendala yang dihadapi..."
                            class="w-full text-xs rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-slate-50/50 p-3 leading-relaxed"
                            required
                        ></textarea>
                        <div v-if="disputeForm.errors.reason" class="text-rose-600 text-[11px] mt-1 font-semibold">
                            {{ disputeForm.errors.reason }}
                        </div>
                    </div>

                    <!-- Info Note -->
                    <div class="p-3.5 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg text-xs flex items-start gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0 mt-1"></span>
                        <p class="leading-relaxed">
                            Mengajukan sengketa akan membekukan dana di sistem escrow hingga ditengahi oleh Admin.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeDisputeModal"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="disputeForm.processing || !disputeForm.reason.trim()"
                            class="px-5 py-2.5 bg-rose-600 text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-rose-700 disabled:opacity-50 transition cursor-pointer flex items-center gap-2"
                        >
                            <span v-if="disputeForm.processing">Mengirim...</span>
                            <span v-else>Kirim Laporan Sengketa</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- ======================================================== -->
        <!-- MODAL: AJUKAN JADWAL ULANG SESI (RESCHEDULE MODAL)        -->
        <!-- ======================================================== -->
        <Modal :show="showRescheduleModal" @close="closeRescheduleModal" maxWidth="2xl">
            <div class="p-6 sm:p-7">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Ajukan Jadwal Ulang Sesi</h3>
                        <p class="text-xs text-slate-500">Pilih tanggal dan jam baru sesuai ketersediaan tentor (Durasi: {{ booking.total_hours }} Jam)</p>
                    </div>
                    <button
                        type="button"
                        @click="closeRescheduleModal"
                        class="text-slate-400 hover:text-slate-700 font-bold text-base p-1 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <!-- Info Jadwal Sesi Saat Ini -->
                <div class="mb-5 p-3.5 bg-slate-50 border border-slate-200/80 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="text-slate-500 font-medium">Jadwal Sesi Saat Ini:</span>
                    <span class="font-bold text-slate-800">
                        {{ formatDisplayDate(booking.scheduled_date) }}, {{ formatTimeRange(booking.start_time, booking.end_time) }}
                    </span>
                </div>

                <form @submit.prevent="submitReschedule" class="space-y-5">
                    <!-- 1. Pilihan Tanggal (14 Hari ke Depan) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-semibold text-slate-700">
                                1. Pilih Tanggal Baru (14 Hari ke Depan)
                            </label>
                            <span class="text-[11px] text-slate-400">Titik hijau menandai hari aktif tentor</span>
                        </div>
                        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                            <button
                                type="button"
                                v-for="d in availableRescheduleDates"
                                :key="d.dateIso"
                                @click="rescheduleForm.proposed_date = d.dateIso"
                                :class="[
                                    'p-2.5 rounded-xl border text-center transition cursor-pointer flex flex-col items-center justify-center relative',
                                    rescheduleForm.proposed_date === d.dateIso
                                        ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                        : (d.hasTutorSlot
                                            ? 'bg-white hover:bg-slate-50 text-slate-800 border-slate-200'
                                            : 'bg-slate-50/70 text-slate-400 border-slate-100')
                                ]"
                            >
                                <span class="text-[10px] font-medium" :class="rescheduleForm.proposed_date === d.dateIso ? 'text-white/80' : 'text-slate-500'">
                                    {{ d.dayShort }}
                                </span>
                                <span class="text-base font-bold my-0.5">
                                    {{ d.dayNumber }}
                                </span>
                                <span class="text-[10px]" :class="rescheduleForm.proposed_date === d.dateIso ? 'text-white/80' : 'text-slate-400'">
                                    {{ d.monthShort }}
                                </span>
                                <span
                                    v-if="d.hasTutorSlot && rescheduleForm.proposed_date !== d.dateIso"
                                    class="w-1.5 h-1.5 rounded-full bg-emerald-500 mt-1"
                                    title="Tersedia slot jadwal"
                                ></span>
                            </button>
                        </div>
                    </div>

                    <!-- 2. Pilihan Jam Mulai -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-semibold text-slate-700">
                                2. Pilih Jam Mulai
                            </label>
                            <span v-if="rescheduleForm.proposed_start_time" class="text-xs font-bold text-[#355982]">
                                Selesai: {{ proposedSessionEndTime }} WIB ({{ booking.total_hours }} Jam)
                            </span>
                        </div>

                        <div v-if="rescheduleTimeSlots.length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2 max-h-52 overflow-y-auto pr-1">
                            <button
                                type="button"
                                v-for="slot in rescheduleTimeSlots"
                                :key="slot.time"
                                @click="slot.status === 'available' ? rescheduleForm.proposed_start_time = slot.time : null"
                                :disabled="slot.status !== 'available'"
                                :class="[
                                    'py-2.5 px-3 rounded-lg border text-xs font-medium transition cursor-pointer flex flex-col items-center justify-center',
                                    rescheduleForm.proposed_start_time === slot.time
                                        ? 'bg-[#355982] text-white border-[#355982] shadow-xs font-bold'
                                        : (slot.status === 'available'
                                            ? 'bg-white hover:bg-slate-50 text-slate-800 border-slate-200'
                                            : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60')
                                ]"
                            >
                                <span>{{ slot.time }} - {{ slot.timeEnd }}</span>
                                <span v-if="slot.isBooked" class="text-[9px] text-rose-500 font-semibold mt-0.5">Sudah Terisi</span>
                                <span v-else-if="slot.isPassed" class="text-[9px] text-slate-400 mt-0.5">&lt; 2 Jam</span>
                            </button>
                        </div>
                        <div v-else class="p-4 bg-slate-50 rounded-xl border border-slate-200 text-center text-xs text-slate-500">
                            Tidak ada slot waktu tersedia pada tanggal ini. Silakan pilih tanggal lain.
                        </div>
                        <div v-if="rescheduleForm.errors.proposed_start_time" class="text-rose-600 text-[11px] mt-1.5 font-semibold">
                            {{ rescheduleForm.errors.proposed_start_time }}
                        </div>
                    </div>

                    <!-- 3. Alasan Jadwal Ulang -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            3. Alasan Jadwal Ulang <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            v-model="rescheduleForm.reason"
                            rows="3"
                            placeholder="Tuliskan alasan pengajuan jadwal ulang (minimal 5 karakter)..."
                            class="w-full text-xs rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-slate-50/50 p-3 leading-relaxed"
                            required
                        ></textarea>
                        <div class="flex items-center justify-between text-[11px] text-slate-400 mt-1">
                            <span>Wajib diisi agar pihak lawan memahami alasan permohonan.</span>
                            <span :class="rescheduleForm.reason.trim().length >= 5 ? 'text-emerald-600 font-semibold' : 'text-slate-400'">
                                {{ rescheduleForm.reason.trim().length }} / min. 5 karakter
                            </span>
                        </div>
                        <div v-if="rescheduleForm.errors.reason" class="text-rose-600 text-[11px] mt-1 font-semibold">
                            {{ rescheduleForm.errors.reason }}
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeRescheduleModal"
                            class="px-4 py-2.5 bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg hover:bg-slate-200 transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="rescheduleForm.processing || !rescheduleForm.proposed_date || !rescheduleForm.proposed_start_time || rescheduleForm.reason.trim().length < 5"
                            class="px-5 py-2.5 bg-[#355982] text-white font-semibold text-xs rounded-lg shadow-xs hover:bg-[#284464] disabled:opacity-50 transition cursor-pointer flex items-center gap-2"
                        >
                            <span v-if="rescheduleForm.processing">Mengirim Pengajuan...</span>
                            <span v-else>Kirim Pengajuan Jadwal Ulang</span>
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </div>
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
