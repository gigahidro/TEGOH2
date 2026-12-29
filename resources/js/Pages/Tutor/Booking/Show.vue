<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed } from 'vue';

defineOptions({ layout: AuthenticatedLayout });
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

const props = defineProps({
    booking: Object,
    isTutor: Boolean,
    invoiceNumber: String,
    tutorEmergencyQuota: {
        type: Object,
        default: () => ({ limit: 1, used: 0, remaining: 1 }),
    },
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
    PENDING_PAYMENT: { label: 'Menunggu Pembayaran Murid', bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    PAID: { label: 'Lunas • Escrow Ditahan', bg: 'bg-blue-50', text: 'text-[#355982]', border: 'border-blue-200' },
    CONFIRMED_BY_TUTOR: { label: 'Terkonfirmasi • Siap Mengajar', bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    IN_PROGRESS: { label: 'Sesi Berlangsung', bg: 'bg-purple-50', text: 'text-purple-700', border: 'border-purple-200' },
    COMPLETED: { label: 'Selesai • Honor Dicairkan', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    CANCELLED: { label: 'Dibatalkan', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    DISPUTED: { label: 'Sengketa Aktif', bg: 'bg-amber-50', text: 'text-amber-800', border: 'border-amber-300' },
};

const currentStatus = computed(() => statusLabels[props.booking.status] || {
    label: props.booking.status,
    bg: 'bg-slate-100',
    text: 'text-slate-700',
    border: 'border-slate-200',
});

const formatRupiah = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');

// Mini Map
const miniMapRef = ref(null);
let miniMap = null;

const bookingCoordinates = computed(() => {
    if (props.booking.latitude && props.booking.longitude) {
        return [Number(props.booking.latitude), Number(props.booking.longitude)];
    }
    if (props.booking.gmaps_link) {
        const match = props.booking.gmaps_link.match(/q=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || props.booking.gmaps_link.match(/@(-?\d+\.\d+),\s*(-?\d+\.\d+)/);
        if (match) return [Number(match[1]), Number(match[2])];
    }
    return null;
});

const googleMapsNavUrl = computed(() => {
    if (props.booking.gmaps_link) return props.booking.gmaps_link;
    if (bookingCoordinates.value) {
        const [lat, lng] = bookingCoordinates.value;
        return `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
    }
    return null;
});

onMounted(() => {
    if (miniMapRef.value && bookingCoordinates.value) {
        const [lat, lng] = bookingCoordinates.value;
        miniMap = L.map(miniMapRef.value, {
            zoomControl: false,
            attributionControl: false,
            dragging: true,
            scrollWheelZoom: false,
        }).setView([lat, lng], 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(miniMap);
        L.marker([lat, lng]).addTo(miniMap);
    }
});

onUnmounted(() => {
    if (miniMap) {
        miniMap.remove();
        miniMap = null;
    }
});

// Check-in & 6-Digit PIN Verification
const tutorPinInput = ref('');
const showPinDirect = ref(false);

const checkinByTutor = () => {
    if (confirm('Tandai bahwa Anda telah tiba di lokasi murid dan memulai sesi belajar?')) {
        router.post(route('booking.checkin', props.booking.id), {}, { preserveScroll: true });
    }
};

const confirmByTutor = () => {
    if (!tutorPinInput.value || tutorPinInput.value.trim().length !== 6) {
        alert('Masukkan 6 digit PIN verifikasi yang diberikan oleh murid!');
        return;
    }
    router.post(route('booking.confirm', props.booking.id), {
        pin: tutorPinInput.value.trim(),
    }, {
        preserveScroll: true,
        onError: (errors) => alert(errors.pin || errors.booking || 'Konfirmasi gagal. Silakan coba lagi.'),
    });
};

// Emergency Cancel Modal
const showTutorCancelModal = ref(false);
const tutorCancelReasons = [
    'Sakit / Masalah Kesehatan',
    'Urusan Kampus / Akademik Darurat',
    'Kendala Transportasi / Cuaca Ekstrem',
    'Alasan Mendesak Lainnya',
];
const tutorCancelForm = useForm({
    reason: 'Sakit / Masalah Kesehatan',
    custom_reason: '',
});

const openTutorCancelModal = () => {
    tutorCancelForm.reset();
    showTutorCancelModal.value = true;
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

// Formatting & Reschedule Logic
const formatLocalDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const todayIso = formatLocalDate(new Date());
const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const dayNamesShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const formatDisplayDate = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const parts = String(dateStr).split('T')[0].split('-');
        const d = parts.length === 3
            ? new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))
            : new Date(dateStr);
        return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    } catch {
        return dateStr;
    }
};

const formatTimeRange = (start, end) => {
    if (!start) return '-';
    const s = String(start).slice(0, 5);
    const e = end ? String(end).slice(0, 5) : '';
    return e ? `${s} - ${e} WIB` : `${s} WIB`;
};

const isMoreThan2HoursBeforeSession = computed(() => {
    if (!props.booking.scheduled_date || !props.booking.start_time) return false;
    try {
        const datePart = String(props.booking.scheduled_date).split('T')[0];
        const timePart = String(props.booking.start_time).slice(0, 8);
        const diffMinutes = (new Date(`${datePart}T${timePart}`).getTime() - Date.now()) / (1000 * 60);
        return diffMinutes >= 120;
    } catch {
        return false;
    }
});

const isReschedulePending = computed(() => props.booking.reschedule_status === 'PENDING_APPROVAL');
const isRescheduleReceiver = computed(() => isReschedulePending.value && props.booking.reschedule_requested_by === 'STUDENT');
const isRescheduleRequester = computed(() => isReschedulePending.value && props.booking.reschedule_requested_by === 'TUTOR');

const canRequestReschedule = computed(() =>
    ['PAID', 'CONFIRMED_BY_TUTOR'].includes(props.booking.status)
    && props.booking.reschedule_status !== 'PENDING_APPROVAL'
    && !props.booking.checked_in_at
    && isMoreThan2HoursBeforeSession.value
);

const isApprovingReschedule = ref(false);
const isRejectingReschedule = ref(false);

const approveReschedule = () => {
    if (confirm('Setujui pengalihan sesi bimbingan ke jadwal baru yang diajukan murid?')) {
        isApprovingReschedule.value = true;
        router.post(route('booking.reschedule.approve', props.booking.id), {}, {
            preserveScroll: true,
            onFinish: () => { isApprovingReschedule.value = false; },
        });
    }
};

const rejectReschedule = () => {
    if (confirm('Tolak pengajuan jadwal ulang ini? Sesi tetap berjalan sesuai jadwal semula.')) {
        isRejectingReschedule.value = true;
        router.post(route('booking.reschedule.reject', props.booking.id), {}, {
            preserveScroll: true,
            onFinish: () => { isRejectingReschedule.value = false; },
        });
    }
};

const showRescheduleModal = ref(false);
const rescheduleForm = useForm({
    proposed_date: '',
    proposed_start_time: '',
    reason: '',
});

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
            const slots = (props.activeSlots || []).filter((s) => s.day_of_week === dayOfWeek && s.is_active);
            if (slots.length > 0) {
                hasTutorSlot = isToday
                    ? slots.some((slot) => {
                        const [sh, sm] = slot.start_time.substring(0, 5).split(':').map(Number);
                        const [eh, em] = slot.end_time.substring(0, 5).split(':').map(Number);
                        for (let m = sh * 60 + sm; m + durationMin <= eh * 60 + em; m += 30) {
                            if (m >= currentMinutesPlus2Hours) return true;
                        }
                        return false;
                    })
                    : true;
            }
        } else {
            hasTutorSlot = !isToday || ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:30', '19:00'].some((t) => {
                const [h, m] = t.split(':').map(Number);
                return (h * 60 + m) >= currentMinutesPlus2Hours;
            });
        }

        list.push({
            dateIso: iso,
            dayShort: dayNamesShort[dayOfWeek],
            dayNumber: d.getDate(),
            monthShort: monthNamesShort[d.getMonth()],
            hasTutorSlot,
        });
    }
    return list;
});

const rescheduleTimeSlots = computed(() => {
    if (!rescheduleForm.proposed_date) return [];
    const [y, m, d] = rescheduleForm.proposed_date.split('-').map(Number);
    const dayOfWeek = new Date(y, m - 1, d).getDay();
    const tutorSlotsForDay = (props.activeSlots || []).filter((s) => s.day_of_week === dayOfWeek && s.is_active);
    const hasAnySlotsConfigured = (props.activeSlots || []).length > 0;
    if (hasAnySlotsConfigured && tutorSlotsForDay.length === 0) return [];

    const candidateTimes = new Set();
    const durationMin = Math.round(Number(props.booking.total_hours || 2) * 60);

    if (hasAnySlotsConfigured) {
        tutorSlotsForDay.forEach((slot) => {
            const [sh, sm] = slot.start_time.substring(0, 5).split(':').map(Number);
            const [eh, em] = slot.end_time.substring(0, 5).split(':').map(Number);
            for (let min = sh * 60 + sm; min + durationMin <= eh * 60 + em; min += 30) {
                candidateTimes.add(`${String(Math.floor(min / 60)).padStart(2, '0')}:${String(min % 60).padStart(2, '0')}`);
            }
        });
    } else {
        ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:30', '19:00'].forEach((t) => candidateTimes.add(t));
    }

    return Array.from(candidateTimes).sort().map((time) => {
        const [h, min] = time.split(':').map(Number);
        const startMin = h * 60 + min;
        const endMin = startMin + durationMin;
        const endStr = `${String(Math.floor(endMin / 60)).padStart(2, '0')}:${String(endMin % 60).padStart(2, '0')}`;

        let isPassed = false;
        if (rescheduleForm.proposed_date === todayIso) {
            const now = new Date();
            if (startMin < now.getHours() * 60 + now.getMinutes() + 120) isPassed = true;
        }

        const isBooked = (props.existingBookings || []).some((b) => {
            if (b.id === props.booking.id || b.scheduled_date !== rescheduleForm.proposed_date) return false;
            return time < b.end_time.substring(0, 5) && endStr > b.start_time.substring(0, 5);
        });

        return {
            time,
            endTime: endStr,
            disabled: isPassed || isBooked,
        };
    }).filter((s) => !s.disabled);
});

const openRescheduleModal = () => {
    rescheduleForm.reset();
    const firstAvail = availableRescheduleDates.value.find((d) => d.hasTutorSlot);
    if (firstAvail) rescheduleForm.proposed_date = firstAvail.dateIso;
    showRescheduleModal.value = true;
};

const submitReschedule = () => {
    rescheduleForm.post(route('booking.reschedule.request', props.booking.id), {
        preserveScroll: true,
        onSuccess: () => {
            showRescheduleModal.value = false;
            rescheduleForm.reset();
        },
    });
};
</script>

<template>
    <Head :title="`Detail Sesi #${booking.booking_code}`" />

    <div>
        <!-- Top Banner -->
        <div class="bg-[#355982] pt-8 pb-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-4">
                    <Link
                        :href="route('tutor.schedule')"
                        class="p-2 -ml-2 rounded-full hover:bg-white/15 text-white/90 hover:text-white transition inline-flex items-center justify-center"
                        title="Kembali ke Jadwal Mengajar"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-widest text-blue-200">
                            Detail Sesi Mengajar Tentor
                        </span>
                        <h1 class="font-sans tabular-nums text-2xl sm:text-3xl font-bold text-white mt-0.5 tracking-tight">
                            #{{ booking.booking_code }}
                        </h1>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span :class="['px-3 py-1.5 rounded-lg text-xs font-bold border uppercase tracking-wide', currentStatus.bg, currentStatus.text, currentStatus.border]">
                            {{ currentStatus.label }}
                        </span>
                        <span v-if="booking.reschedule_status === 'PENDING_APPROVAL'" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-300 text-slate-900 uppercase">
                            Jadwal Ulang Diajukan
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6">
            <!-- Reschedule Incoming / Pending Banner -->
            <div v-if="isRescheduleReceiver" class="bg-amber-50 border border-amber-300 rounded-2xl p-6 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Permintaan Jadwal Ulang dari Murid</span>
                        <h2 class="text-lg font-semibold text-slate-900 mt-0.5">Murid Mengajukan Perubahan Jadwal</h2>
                    </div>
                    <div class="text-xs font-semibold text-slate-700">
                        Usulan: {{ formatDisplayDate(booking.proposed_date) }}, {{ formatTimeRange(booking.proposed_start_time, booking.proposed_end_time) }}
                    </div>
                </div>
                <p v-if="booking.reschedule_reason" class="text-xs text-slate-700 bg-white/80 p-3 rounded-lg border border-amber-200">
                    Alasan: "{{ booking.reschedule_reason }}"
                </p>
                <div class="flex flex-wrap gap-2.5 justify-end">
                    <button
                        type="button"
                        @click="rejectReschedule"
                        :disabled="isRejectingReschedule"
                        class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
                    >
                        Tolak Perubahan
                    </button>
                    <button
                        type="button"
                        @click="approveReschedule"
                        :disabled="isApprovingReschedule"
                        class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition"
                    >
                        Setujui Jadwal Baru
                    </button>
                </div>
            </div>

            <div v-else-if="isRescheduleRequester" class="bg-blue-50 border border-blue-200 rounded-2xl p-5 text-xs text-slate-700">
                <strong class="text-[#355982] block mb-1">Menunggu Konfirmasi Jadwal Ulang dari Murid</strong>
                Usulan baru: {{ formatDisplayDate(booking.proposed_date) }}, {{ formatTimeRange(booking.proposed_start_time, booking.proposed_end_time) }}.
            </div>

            <!-- Cancelled Card -->
            <div v-if="booking.status === 'CANCELLED'" class="bg-white rounded-2xl p-6 border border-rose-200 shadow-xs space-y-2">
                <h2 class="text-xl font-semibold text-rose-800">Sesi Dibatalkan</h2>
                <p class="text-sm text-slate-600">
                    {{ booking.cancellation_reason || 'Pesanan ini telah dibatalkan.' }}
                </p>
                <p class="text-xs text-slate-500">
                    Slot jadwal mengajar Anda pada jam ini telah otomatis dibebaskan kembali.
                </p>
                <div class="pt-2">
                    <Link :href="route('tutor.schedule')" class="inline-flex items-center px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Kembali ke Jadwal Mengajar
                    </Link>
                </div>
            </div>

            <!-- Main Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left Column: Check-in, PIN Verification & Emergency Cancel -->
                <div class="lg:col-span-7 space-y-6">
                    <!-- Validasi Kehadiran & Input 6-Digit PIN -->
                    <div v-if="['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'COMPLETED'].includes(booking.status)" class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200 shadow-xs space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-semibold text-slate-900">
                                    Validasi Kehadiran (Input 6-Digit PIN Siswa)
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Kode PIN hanya dipegang oleh murid. Masukkan PIN dari murid saat selesai mengajar untuk melepas honor.
                                </p>
                            </div>
                        </div>

                        <!-- 3-Step Stepper -->
                        <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-100 text-center text-xs">
                            <div>
                                <div class="font-semibold" :class="booking.checked_in_at ? 'text-emerald-700' : 'text-[#355982]'">1. Kedatangan</div>
                                <div class="text-[11px] text-slate-500">{{ booking.checked_in_at ? 'Tiba di Lokasi' : 'Menuju Lokasi' }}</div>
                            </div>
                            <div class="border-x border-slate-100">
                                <div class="font-semibold" :class="booking.tutor_confirmed_at ? 'text-emerald-700' : (booking.checked_in_at ? 'text-[#355982]' : 'text-slate-400')">2. Bimbingan</div>
                                <div class="text-[11px] text-slate-500">{{ booking.tutor_confirmed_at ? 'Selesai' : (booking.checked_in_at ? 'Berlangsung' : 'Menunggu') }}</div>
                            </div>
                            <div>
                                <div class="font-semibold" :class="booking.tutor_confirmed_at ? 'text-emerald-700' : 'text-slate-400'">3. Verifikasi PIN</div>
                                <div class="text-[11px] text-slate-500">{{ booking.tutor_confirmed_at ? 'Honor Cair' : 'Belum Selesai' }}</div>
                            </div>
                        </div>

                        <!-- Step 1: Check-in -->
                        <div v-if="!booking.checked_in_at && !showPinDirect && booking.status !== 'COMPLETED'" class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Konfirmasi Kedatangan di Lokasi</h3>
                                <p class="text-xs text-slate-600 mt-0.5">Tekan tombol saat Anda telah tiba di rumah murid, atau langsung input PIN jika sesi selesai.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="checkinByTutor"
                                    class="px-4 py-2.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition"
                                >
                                    Saya Sudah Tiba di Lokasi
                                </button>
                                <button
                                    type="button"
                                    @click="showPinDirect = true"
                                    class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition"
                                >
                                    Input PIN Langsung
                                </button>
                                <button
                                    v-if="canRequestReschedule"
                                    type="button"
                                    @click="openRescheduleModal"
                                    class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-[#355982] text-xs font-semibold hover:bg-slate-50 transition"
                                >
                                    Ajukan Jadwal Ulang
                                </button>
                            </div>
                        </div>

                        <!-- Step 2: Input 6-Digit PIN -->
                        <div v-else-if="!booking.tutor_confirmed_at && booking.status !== 'COMPLETED'" class="p-5 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-3">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Masukkan 6-Digit PIN dari Murid</h3>
                                <p class="text-xs text-slate-600 mt-0.5">Honor bersih {{ formatRupiah(booking.tutor_earnings || (50000 * (booking.total_hours || 1))) }} masuk ke dompet setelah murid mengonfirmasi.</p>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <input
                                    type="text"
                                    v-model="tutorPinInput"
                                    placeholder="PIN 6 digit"
                                    maxlength="6"
                                    class="w-full sm:w-44 text-center font-mono text-lg font-bold tracking-[0.3em] placeholder:font-sans placeholder:text-sm placeholder:font-normal placeholder:tracking-normal rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982] bg-white py-2.5"
                                />
                                <button
                                    type="button"
                                    @click="confirmByTutor"
                                    class="flex-1 py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold transition"
                                >
                                    Verifikasi PIN &amp; Selesaikan Sesi
                                </button>
                            </div>
                        </div>

                        <!-- Step 3: Done -->
                        <div v-else class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-semibold text-emerald-800">
                            Sesi bimbingan telah diverifikasi dengan PIN murid. Honor bersih telah ditransfer ke dompet tentor Anda.
                        </div>
                    </div>

                    <!-- Emergency Cancellation Block -->
                    <div v-if="['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'].includes(booking.status)" class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Pembatalan Darurat Tentor</h3>
                                <p class="text-xs text-slate-500">Hanya digunakan untuk kondisi mendesak (100% dana murid dikembalikan instan).</p>
                            </div>
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 tabular-nums self-start">
                                Sisa Kuota Bebas Penalti: {{ tutorEmergencyQuota.remaining }} / {{ tutorEmergencyQuota.limit }} (30 Hari)
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="openTutorCancelModal"
                            class="px-4 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition"
                        >
                            Batalkan Sesi (Darurat)
                        </button>
                    </div>
                </div>

                <!-- Right Column: Student Profile, Schedule, Honor, Map & Chat -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Student & Schedule Card -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-5">
                        <div class="flex items-center gap-3.5 pb-4 border-b border-slate-100">
                            <UserAvatar
                                :src="booking.student?.avatar_full_url || null"
                                :name="booking.student?.name || 'Murid'"
                                size="md"
                            />
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Murid</span>
                                <h3 class="text-base font-semibold text-slate-900 truncate">{{ booking.student?.name || 'Murid TEGOH' }}</h3>
                                <p v-if="booking.student?.school_name" class="text-xs text-slate-500 truncate">{{ booking.student.school_name }}</p>
                            </div>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Mata Pelajaran</span>
                                <span class="font-semibold text-slate-900 text-right">{{ booking.subject_name }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Tanggal</span>
                                <span class="font-semibold text-slate-900 text-right">{{ formatDisplayDate(booking.scheduled_date) }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Waktu</span>
                                <span class="font-semibold text-slate-900 tabular-nums text-right">{{ formatTimeRange(booking.start_time, booking.end_time) }}</span>
                            </div>
                            <div class="flex justify-between gap-3 pt-2 border-t border-slate-100">
                                <span class="text-slate-500">Honor Bersih Anda</span>
                                <span class="text-sm font-bold text-emerald-700 tabular-nums">
                                    {{ formatRupiah(booking.tutor_earnings || (50000 * (booking.total_hours || 1))) }}
                                </span>
                            </div>
                        </div>

                        <Link
                            :href="route('chat.show', booking.id)"
                            class="w-full py-2.5 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold transition flex items-center justify-center gap-2"
                        >
                            <span>Chat Murid</span>
                        </Link>
                    </div>

                    <!-- Location & Google Maps -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-3">
                        <h3 class="text-sm font-semibold text-slate-900">Lokasi Belajar Tatap Muka</h3>
                        <p v-if="booking.district" class="text-[11px] font-semibold uppercase tracking-wider text-[#355982]">
                            {{ booking.district.district_name }}, {{ booking.district.city }}
                        </p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            {{ booking.learning_address || 'Alamat belum tersedia' }}
                        </p>
                        <p v-if="booking.address_notes" class="text-xs text-slate-500 italic">
                            Patokan: {{ booking.address_notes }}
                        </p>
                        <div v-if="bookingCoordinates" ref="miniMapRef" class="h-44 w-full rounded-xl border border-slate-200 z-0"></div>
                        <a
                            v-if="googleMapsNavUrl"
                            :href="googleMapsNavUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full py-2.5 px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition flex items-center justify-center"
                        >
                            Buka Navigasi Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Pembatalan Darurat Tentor -->
        <Modal :show="showTutorCancelModal" @close="showTutorCancelModal = false" maxWidth="lg">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="font-semibold text-slate-900 text-base">Pembatalan Sesi Darurat</h3>
                        <p class="text-xs text-slate-500">100% biaya murid dikembalikan seketika. Sisa kuota bebas penalti: {{ tutorEmergencyQuota.remaining }}/{{ tutorEmergencyQuota.limit }}.</p>
                    </div>
                    <button type="button" @click="showTutorCancelModal = false" class="text-slate-400 hover:text-slate-700 font-bold p-1">✕</button>
                </div>

                <form @submit.prevent="submitTutorCancel" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Resmi</label>
                        <select v-model="tutorCancelForm.reason" class="w-full text-xs rounded-lg border-slate-300 focus:border-[#355982] focus:ring-[#355982]">
                            <option v-for="r in tutorCancelReasons" :key="r" :value="r">{{ r }}</option>
                        </select>
                    </div>

                    <div v-if="tutorCancelForm.reason === 'Alasan Mendesak Lainnya'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Detail Alasan</label>
                        <textarea v-model="tutorCancelForm.custom_reason" rows="3" required class="w-full text-xs rounded-lg border-slate-300 p-3"></textarea>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" @click="showTutorCancelModal = false" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Konfirmasi Batalkan</button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal: Reschedule -->
        <Modal :show="showRescheduleModal" @close="showRescheduleModal = false" maxWidth="2xl">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900 text-base">Ajukan Jadwal Ulang Sesi</h3>
                    <button type="button" @click="showRescheduleModal = false" class="text-slate-400 hover:text-slate-700 font-bold p-1">✕</button>
                </div>
                <form @submit.prevent="submitReschedule" class="space-y-4">
                    <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                        <button
                            v-for="d in availableRescheduleDates"
                            :key="d.dateIso"
                            type="button"
                            @click="rescheduleForm.proposed_date = d.dateIso"
                            class="p-2 rounded-lg border text-center text-xs transition"
                            :class="rescheduleForm.proposed_date === d.dateIso ? 'bg-[#355982] text-white border-[#355982]' : 'bg-white border-slate-200 text-slate-700'"
                        >
                            <div class="text-[10px]">{{ d.dayShort }}</div>
                            <div class="font-bold">{{ d.dayNumber }}</div>
                            <div class="text-[10px]">{{ d.monthShort }}</div>
                        </button>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                        <button
                            v-for="slot in rescheduleTimeSlots"
                            :key="slot.time"
                            type="button"
                            @click="rescheduleForm.proposed_start_time = slot.time"
                            class="py-2 px-2.5 rounded-lg border text-xs font-semibold transition"
                            :class="rescheduleForm.proposed_start_time === slot.time ? 'bg-[#355982] text-white border-[#355982]' : 'bg-white border-slate-200 text-slate-700'"
                        >
                            {{ slot.time }} - {{ slot.endTime }}
                        </button>
                    </div>

                    <textarea
                        v-model="rescheduleForm.reason"
                        rows="2"
                        placeholder="Alasan perubahan jadwal (opsional)..."
                        class="w-full text-xs rounded-lg border-slate-300 p-2.5"
                    ></textarea>

                    <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" @click="showRescheduleModal = false" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
                        <button
                            type="submit"
                            :disabled="!rescheduleForm.proposed_date || !rescheduleForm.proposed_start_time || rescheduleForm.processing"
                            class="px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold disabled:opacity-50"
                        >
                            Kirim Usulan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </div>
</template>
