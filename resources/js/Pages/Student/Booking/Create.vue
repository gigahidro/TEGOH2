<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import LocationPicker from '@/Components/LocationPicker.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    tutor: Object,
    tutorSubjects: {
        type: Array,
        default: () => [],
    },
    districts: {
        type: Array,
        default: () => [],
    },
    activeSlots: {
        type: Array,
        default: () => [],
    },
    existingBookings: {
        type: Array,
        default: () => [],
    },
    initialDate: {
        type: String,
        default: null,
    },
    initialTime: {
        type: String,
        default: null,
    },
});

const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const dayNamesShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

// 1. Mata Pelajaran: Disesuaikan dengan pilihan tentor
const availableSubjects = computed(() => {
    if (Array.isArray(props.tutorSubjects) && props.tutorSubjects.length > 0) {
        return props.tutorSubjects;
    }
    if (Array.isArray(props.tutor?.subjects_list) && props.tutor.subjects_list.length > 0) {
        return props.tutor.subjects_list;
    }
    if (Array.isArray(props.tutor?.subjects)) {
        return props.tutor.subjects;
    }
    if (typeof props.tutor?.subjects === 'string') {
        try {
            const parsed = JSON.parse(props.tutor.subjects);
            if (Array.isArray(parsed) && parsed.length > 0) return parsed;
        } catch (e) {}
    }
    return [
        'Matematika SMA',
        'Fisika SMA',
        'Kimia SMA',
        'Biologi SMA',
        'Bahasa Inggris SMA',
        'Bahasa Indonesia SMA',
        'Persiapan UTBK/SNBT',
    ];
});

// Helper format tanggal YYYY-MM-DD sesuai waktu lokal
const formatLocalDate = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

// Tanggal awal (hari ini)
const todayIso = formatLocalDate(new Date());

// Strip Tanggal 14 Hari ke Depan
const availableDates = computed(() => {
    const list = [];
    const base = new Date();
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes() + 60; // buffer 60 menit
    const hasAnySlotsConfigured = (props.activeSlots || []).length > 0;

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
                    // Periksa apakah masih ada slot hari ini yang >= currentMinutes
                    hasTutorSlot = tutorSlotsForDay.some((slot) => {
                        if (!slot.start_time || !slot.end_time) return false;
                        const [startH, startM] = slot.start_time.substring(0, 5).split(':').map(Number);
                        const [endH, endM] = slot.end_time.substring(0, 5).split(':').map(Number);
                        const slotStartMin = startH * 60 + startM;
                        const slotEndMin = endH * 60 + endM;
                        for (let m = slotStartMin; m + 60 <= slotEndMin; m += 30) {
                            if (m >= currentMinutes) return true;
                        }
                        return false;
                    });
                } else {
                    hasTutorSlot = true;
                }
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

// Tentukan tanggal default yang optimal (prop > slot aktif terdekat > hari ini)
const getInitialDate = () => {
    if (props.initialDate && props.initialDate >= todayIso) {
        return props.initialDate;
    }
    const firstActive = availableDates.value.find((d) => d.hasTutorSlot);
    return firstActive ? firstActive.dateIso : todayIso;
};

const form = useForm({
    tutor_id: props.tutor.id,
    subject_name: availableSubjects.value[0] || 'Matematika SMA',
    district_id: props.districts.length > 0 ? props.districts[0].id : '',
    learning_address: '',
    latitude: null,
    longitude: null,
    gmaps_link: '',
    address_notes: '',
    scheduled_date: getInitialDate(),
    start_time: props.initialTime || '',
    duration_hours: 2,
});

// Watcher otomatis: selalu buat tautan Google Maps saat koordinat terisi
watch(
    [() => form.latitude, () => form.longitude],
    ([lat, lng]) => {
        if (lat && lng) {
            form.gmaps_link = `https://www.google.com/maps?q=${lat},${lng}`;
        }
    },
    { immediate: true }
);

// Opsi Durasi
const durationOptions = [1, 2, 3, 4];

// Standar Tarif Terpusat TEGOH: Rp 60.000 / jam
const ratePerHour = 60000;
const totalAmount = computed(() => ratePerHour * form.duration_hours);

// Jam Selesai Sesi
const sessionEndTime = computed(() => {
    if (!form.start_time) return '';
    const parts = form.start_time.split(':');
    const hours = parseInt(parts[0], 10);
    const minutes = parseInt(parts[1] || '0', 10);
    const totalMinutes = hours * 60 + minutes + form.duration_hours * 60;
    const endH = Math.floor(totalMinutes / 60);
    const endM = totalMinutes % 60;
    return `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
});

// Evaluasi Jam Langsung untuk Tanggal yang Dipilih ("Langsung Jam Saja")
const gridTimeSlots = computed(() => {
    if (!form.scheduled_date) return [];
    if (!props.activeSlots || props.activeSlots.length === 0) return [];

    const selectedD = new Date(form.scheduled_date + 'T00:00:00');
    const dayOfWeek = selectedD.getDay();

    const tutorSlotsForDay = props.activeSlots.filter(
        (s) => s.day_of_week === dayOfWeek && s.is_active
    );

    // Jika tentor memiliki jadwal tetapi tidak mengajar di hari ini, jangan tampilkan slot libur
    if (tutorSlotsForDay.length === 0) {
        return [];
    }

    const candidateTimes = new Set();
    const durationMin = form.duration_hours * 60;

    tutorSlotsForDay.forEach((slot) => {
        if (!slot.start_time || !slot.end_time) return;
        const [startH, startM] = slot.start_time.substring(0, 5).split(':').map(Number);
        const [endH, endM] = slot.end_time.substring(0, 5).split(':').map(Number);
        const slotStartMin = startH * 60 + startM;
        const slotEndMin = endH * 60 + endM;

        // Generate jam mulai per 30 menit selama tidak melebihi jam tutup slot
        for (let m = slotStartMin; m + durationMin <= slotEndMin; m += 30) {
            const hStr = String(Math.floor(m / 60)).padStart(2, '0');
            const mStr = String(m % 60).padStart(2, '0');
            candidateTimes.add(`${hStr}:${mStr}`);
        }
    });

    const sortedTimes = Array.from(candidateTimes).sort((a, b) => a.localeCompare(b));

    return sortedTimes.map((time) => {
        const [h, m] = time.split(':').map(Number);
        const startTotalMin = h * 60 + m;
        const endTotalMin = startTotalMin + form.duration_hours * 60;
        const endH = Math.floor(endTotalMin / 60);
        const endM = endTotalMin % 60;
        const timeEndStr = `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;

        // Cek apakah slot sudah lewat waktu (khusus hari ini dengan buffer 60 menit)
        let isPassed = false;
        if (form.scheduled_date === todayIso) {
            const now = new Date();
            const currentMinutes = now.getHours() * 60 + now.getMinutes() + 60;
            if (startTotalMin < currentMinutes) {
                isPassed = true;
            }
        }

        // Cek bentrok dengan booking yang sudah ada
        const isBooked = (props.existingBookings || []).some((b) => {
            if (b.scheduled_date !== form.scheduled_date) return false;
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

// Otomatis pilih slot jam pertama yang tersedia saat tanggal / slot berubah
watch(
    gridTimeSlots,
    (newSlots) => {
        const available = newSlots.filter((s) => s.status === 'available');
        if (available.length > 0) {
            const isValid = available.some((s) => s.time === form.start_time);
            if (!isValid) {
                form.start_time = available[0].time;
            }
        } else {
            form.start_time = '';
        }
    },
    { immediate: true }
);

// Format Tanggal Terpilih
const formattedSelectedDate = computed(() => {
    if (!form.scheduled_date) return '';
    const d = new Date(form.scheduled_date + 'T00:00:00');
    return `${dayNames[d.getDay()]}, ${d.getDate()} ${monthNamesShort[d.getMonth()]} ${d.getFullYear()}`;
});

const isOutOfCoverage = ref(false);
const coverageWarningMessage = ref('');

const handleCoverageStatus = (status) => {
    isOutOfCoverage.value = !!status.isOutOfCoverage;
    coverageWarningMessage.value = status.message || '';
};

const submit = () => {
    if (isOutOfCoverage.value) {
        alert('Titik lokasi bimbingan berada di luar wilayah jangkauan tentor. Silakan sesuaikan titik pin peta ke dalam wilayah yang dilayani tentor.');
        return;
    }
    form.post(route('student.booking.store'));
};
</script>

<template>
    <Head :title="`Reservasi Sesi - ${tutor.tutor_name || tutor.name}`" />

    <AuthenticatedLayout>
        <!-- Header Banner: TEGOH Navy Styling (#355982) -->
        <div class="bg-[#355982] pt-8 pb-20 text-white">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-4">
                    <Link
                        :href="route('student.tutor_profile', tutor.id)"
                        class="p-2 -ml-2 rounded-full hover:bg-white/15 text-white/90 hover:text-white transition shrink-0 inline-flex items-center justify-center"
                        title="Kembali"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-md bg-white/10 text-white/90 text-xs font-medium mb-2 border border-white/15">
                            Bimbingan Tatap Muka
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">Reservasi Sesi Belajar</h1>
                        <p class="text-white/80 text-sm mt-1">Tentukan jadwal belajar dan lokasi bimbingan privat di rumah Anda.</p>
                    </div>

                    <div class="hidden sm:flex items-center gap-3 bg-white/10 backdrop-blur-xs px-4 py-2.5 rounded-xl border border-white/15">
                        <UserAvatar
                            :src="tutor.avatar_full_url"
                            :name="tutor.tutor_name || tutor.name"
                            size="md"
                        />
                        <div class="text-left">
                            <div class="text-xs text-white/70">Tentor Pilihan:</div>
                            <div class="text-sm font-bold text-white">{{ tutor.tutor_name || tutor.name }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Main Form Column (2 Cols) -->
                <div class="lg:col-span-2 space-y-6">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Step 1: Mata Pelajaran (Disesuaikan dengan Mapel Tentor) -->
                        <div class="bg-white p-6 sm:p-7 rounded-2xl shadow-sm border border-slate-200">
                            <div class="flex items-center justify-between mb-2">
                                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-md bg-[#355982] text-white flex items-center justify-center text-xs font-bold">1</span>
                                    Pilih Mata Pelajaran
                                </h2>
                                <span class="text-xs text-slate-500 font-medium">
                                    {{ availableSubjects.length }} Mapel Diajarkan
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mb-4">Materi yang diajarkan oleh {{ tutor.tutor_name || tutor.name }} untuk sesi ini.</p>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                <button
                                    type="button"
                                    v-for="sub in availableSubjects"
                                    :key="sub"
                                    @click="form.subject_name = sub"
                                    :class="[
                                        'py-2.5 px-3 rounded-lg text-xs font-semibold text-left border transition flex items-center justify-between cursor-pointer',
                                        form.subject_name === sub
                                            ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                            : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 hover:border-slate-300'
                                    ]"
                                >
                                    <span class="truncate">{{ sub }}</span>
                                    <svg v-if="form.subject_name === sub" class="w-4 h-4 shrink-0 text-white ml-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </div>
                            <p v-if="form.errors.subject_name" class="text-red-500 text-xs mt-2">{{ form.errors.subject_name }}</p>
                        </div>

                        <!-- Step 2: Jadwal & Durasi (Langsung Jam Saja) -->
                        <div class="bg-white p-6 sm:p-7 rounded-2xl shadow-sm border border-slate-200">
                            <div class="flex items-center justify-between mb-2">
                                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-md bg-[#355982] text-white flex items-center justify-center text-xs font-bold">2</span>
                                    Waktu &amp; Durasi Belajar
                                </h2>
                                <span class="text-xs text-slate-500 font-medium">Jadwal Sesi</span>
                            </div>
                            <p class="text-xs text-slate-500 mb-5">Tentukan durasi bimbingan, pilih tanggal belajar, dan pilih jam mulai yang tersedia.</p>

                            <!-- Peringatan jika Tentor Tidak Membuka Jadwal (0 jam aktif) -->
                            <div v-if="!activeSlots || activeSlots.length === 0" class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
                                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div>
                                    <p class="font-bold">Tentor Sedang Tidak Membuka Jadwal</p>
                                    <p class="mt-0.5 text-amber-700 leading-relaxed">Tentor ini sedang mengatur ketersediaan mengajarnya menjadi 0 jam (libur / tidak menerima bimbingan baru saat ini). Anda belum dapat melakukan pemesanan.</p>
                                </div>
                            </div>

                            <!-- Sub-step 2A: Pemilihan Durasi -->
                            <div class="mb-5">
                                <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Durasi Sesi</label>
                                <div class="grid grid-cols-4 gap-2">
                                    <button
                                        type="button"
                                        v-for="d in durationOptions"
                                        :key="d"
                                        @click="form.duration_hours = d"
                                        :class="[
                                            'py-2 px-3 rounded-lg text-xs font-bold border transition text-center cursor-pointer',
                                            form.duration_hours === d
                                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs'
                                                : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'
                                        ]"
                                    >
                                        {{ d }} Jam
                                        <span v-if="d === 2" class="block text-[10px] font-normal opacity-90">(Standar)</span>
                                    </button>
                                </div>
                                <p v-if="form.errors.duration_hours" class="text-red-500 text-xs mt-1">{{ form.errors.duration_hours }}</p>
                            </div>

                            <!-- Sub-step 2B: Strip Pilihan Tanggal 14 Hari -->
                            <div class="mb-5">
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-xs font-bold text-slate-700">Pilih Tanggal Belajar</label>
                                    <span class="text-xs font-semibold text-slate-500">{{ formattedSelectedDate }}</span>
                                </div>

                                <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-thin">
                                    <button
                                        type="button"
                                        v-for="item in availableDates"
                                        :key="item.dateIso"
                                        @click="form.scheduled_date = item.dateIso"
                                        :class="[
                                            'shrink-0 flex flex-col items-center justify-center w-14 py-2.5 rounded-xl border text-center transition cursor-pointer relative',
                                            form.scheduled_date === item.dateIso
                                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs font-bold'
                                                : item.hasTutorSlot
                                                    ? 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 hover:border-slate-300'
                                                    : 'bg-slate-50/50 text-slate-400 border-slate-200/60 hover:bg-slate-100/50'
                                        ]"
                                    >
                                        <span class="text-[10px] font-semibold uppercase tracking-wider opacity-80">{{ item.dayShort }}</span>
                                        <span class="text-sm font-bold">{{ item.dayNumber }}</span>
                                        <span class="text-[9px] opacity-75">{{ item.monthShort }}</span>
                                        <span
                                            v-if="item.hasTutorSlot"
                                            class="w-1.5 h-1.5 rounded-full mt-1"
                                            :class="form.scheduled_date === item.dateIso ? 'bg-white' : 'bg-emerald-500'"
                                        ></span>
                                        <span
                                            v-else
                                            class="text-[8px] font-normal opacity-60 mt-0.5"
                                        >
                                            Libur
                                        </span>
                                    </button>
                                </div>
                                <p v-if="form.errors.scheduled_date" class="text-red-500 text-xs mt-1">{{ form.errors.scheduled_date }}</p>
                            </div>

                            <!-- Sub-step 2C: Pilihan Jam Langsung ("Langsung Jam Saja") -->
                            <div class="pt-4 border-t border-slate-100">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                    <div class="text-xs font-bold text-slate-800">
                                        Pilih Jam Mulai ({{ formattedSelectedDate }})
                                    </div>
                                    <!-- Legend -->
                                    <div v-if="gridTimeSlots.length > 0" class="flex items-center gap-3 text-[11px] text-slate-500">
                                        <div class="flex items-center gap-1">
                                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>
                                            <span>Tersedia</span>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <span class="w-2.5 h-2.5 rounded-sm bg-[#355982]"></span>
                                            <span>Dipilih</span>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <span class="w-2.5 h-2.5 rounded-sm bg-slate-300"></span>
                                            <span>Terisi / Lewat</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Timesheet Hourly Grid: Hanya Jam yang Tersedia untuk Tentor -->
                                <div v-if="gridTimeSlots.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    <button
                                        type="button"
                                        v-for="slot in gridTimeSlots"
                                        :key="slot.time"
                                        :disabled="slot.status !== 'available'"
                                        @click="form.start_time = slot.time"
                                        :class="[
                                            'p-3 rounded-xl border text-left transition flex flex-col justify-between h-17',
                                            form.start_time === slot.time
                                                ? 'bg-[#355982] text-white border-[#355982] shadow-sm ring-2 ring-[#355982] ring-offset-1 font-bold'
                                                : slot.status === 'available'
                                                    ? 'bg-emerald-50/60 hover:bg-emerald-100/70 border-emerald-300 text-emerald-900 cursor-pointer font-medium'
                                                    : 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-75'
                                        ]"
                                    >
                                        <div class="flex items-center justify-between w-full">
                                            <span class="text-xs font-bold font-mono tracking-tight">{{ slot.time }} WIB</span>
                                            <span
                                                v-if="form.start_time === slot.time"
                                                class="text-[9px] px-1.5 py-0.5 rounded bg-white/20 text-white font-bold"
                                            >
                                                Dipilih
                                            </span>
                                            <span
                                                v-else-if="slot.status === 'available'"
                                                class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold"
                                            >
                                                Tersedia
                                            </span>
                                            <span
                                                v-else-if="slot.status === 'passed'"
                                                class="text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-500 font-medium"
                                            >
                                                Lewat Waktu
                                            </span>
                                            <span
                                                v-else
                                                class="text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-medium"
                                            >
                                                Terisi
                                            </span>
                                        </div>

                                        <div class="text-[10px] opacity-75" :class="form.start_time === slot.time ? 'text-white/80' : 'text-slate-500'">
                                            s.d {{ slot.timeEnd }} WIB
                                        </div>
                                    </button>
                                </div>

                                <!-- State Jika Tentor Libur di Hari Terpilih -->
                                <div v-else class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-1.5">
                                    <p class="text-xs font-semibold text-slate-700">
                                        Tentor tidak membuka sesi belajar pada {{ formattedSelectedDate }}.
                                    </p>
                                    <p class="text-[11px] text-slate-500">
                                        Silakan klik tanggal lain yang memiliki titik hijau di atas untuk melihat jam yang tersedia.
                                    </p>
                                </div>

                                <p v-if="form.errors.start_time" class="text-red-500 text-xs mt-2">{{ form.errors.start_time }}</p>

                                <!-- Ringkasan Sesi Terpilih -->
                                <div v-if="form.start_time" class="mt-4 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2 text-slate-700">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>
                                            Jadwal Sesi: <strong>{{ formattedSelectedDate }}</strong> pukul <strong>{{ form.start_time }} - {{ sessionEndTime }} WIB</strong> ({{ form.duration_hours }} Jam)
                                        </span>
                                    </div>
                                    <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded-md">
                                        Waktu Terpilih
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Lokasi Rumah Siswa (Tautan Otomatis) -->
                        <div class="bg-white p-6 sm:p-7 rounded-2xl shadow-sm border border-slate-200">
                            <div class="flex items-center justify-between mb-2">
                                <h2 class="text-base font-bold text-slate-800 flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-md bg-[#355982] text-white flex items-center justify-center text-xs font-bold">3</span>
                                    Lokasi Belajar (Tatap Muka)
                                </h2>
                                <span class="text-xs text-slate-500 font-medium">Rumah Siswa</span>
                            </div>
                            <p class="text-xs text-slate-500 mb-4">Pilih titik lokasi rumah Anda pada peta. Tautan Google Maps akan dibuat secara otomatis.</p>

                            <div class="space-y-4">
                                <!-- Leaflet Location Picker Component -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Titik Peta Lokasi Rumah</label>
                                    <LocationPicker
                                        :modelLatitude="form.latitude"
                                        :modelLongitude="form.longitude"
                                        :modelAddress="form.learning_address"
                                        :districts="districts"
                                        :selectedDistrictId="form.district_id"
                                        @update:latitude="form.latitude = $event"
                                        @update:longitude="form.longitude = $event"
                                        @update:address="form.learning_address = $event"
                                        @update:gmapsLink="form.gmaps_link = $event"
                                        @districtSelected="(id) => form.district_id = id"
                                        @coverageStatus="handleCoverageStatus"
                                    />
                                    <p v-if="form.errors.latitude || form.errors.longitude" class="text-red-500 text-xs mt-1">
                                        Koordinat peta wajib ditentukan.
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kecamatan Domisili</label>
                                    <select
                                        v-model="form.district_id"
                                        class="w-full text-sm rounded-lg border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 font-medium"
                                        required
                                    >
                                        <option v-for="dist in districts" :key="dist.id" :value="dist.id">
                                            Kec. {{ dist.district_name }} ({{ dist.city }})
                                        </option>
                                    </select>
                                    <p v-if="form.errors.district_id" class="text-red-500 text-xs mt-1">{{ form.errors.district_id }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap (Nama Jalan, Nomor Rumah, RT/RW)</label>
                                    <textarea
                                        v-model="form.learning_address"
                                        rows="2"
                                        placeholder="Contoh: Jl. Slamet Riyadi No. 120, RT 02 / RW 04"
                                        class="w-full text-sm rounded-lg border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 font-medium placeholder:text-slate-400"
                                        required
                                    ></textarea>
                                    <p v-if="form.errors.learning_address" class="text-red-500 text-xs mt-1">{{ form.errors.learning_address }}</p>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-slate-700">Tautan Google Maps</label>
                                        <span v-if="form.gmaps_link" class="text-[11px] font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                            Tautan Otomatis Aktif
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="url"
                                            v-model="form.gmaps_link"
                                            readonly
                                            placeholder="Tautan akan otomatis terisi saat titik peta dipilih..."
                                            class="w-full text-xs rounded-lg border-slate-200 bg-slate-100 font-mono text-slate-600 focus:ring-0 focus:border-slate-200"
                                        />
                                        <a
                                            v-if="form.gmaps_link"
                                            :href="form.gmaps_link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-lg text-xs font-bold transition shrink-0"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span>Buka</span>
                                        </a>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        Tautan Google Maps otomatis dibuat dari koordinat titik peta untuk memandu tentor menuju rumah Anda.
                                    </p>
                                    <p v-if="form.errors.gmaps_link" class="text-red-500 text-xs mt-1">{{ form.errors.gmaps_link }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Patokan / Catatan Alamat (Opsional)</label>
                                    <input
                                        type="text"
                                        v-model="form.address_notes"
                                        placeholder="Contoh: Pagar hitam, samping masjid, seberang minimarket"
                                        class="w-full text-sm rounded-lg border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 font-medium placeholder:text-slate-400"
                                    />
                                    <p v-if="form.errors.address_notes" class="text-red-500 text-xs mt-1">{{ form.errors.address_notes }}</p>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Right Sidebar: Tutor Summary & Simple Price Summary (1 Col) -->
                <div class="space-y-6">
                    <!-- Tutor Card -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
                        <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3">Tentor Terpilih</div>
                        <div class="flex items-center gap-3.5">
                            <UserAvatar
                                :src="tutor.avatar_full_url"
                                :name="tutor.tutor_name || tutor.name"
                                size="lg"
                            />
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm leading-snug">{{ tutor.tutor_name || tutor.name }}</h3>
                                <p class="text-xs text-slate-600 font-medium mt-0.5">{{ tutor.university }}</p>
                                <p class="text-xs text-slate-400">{{ tutor.major }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Direct & Transparent Price Card (Langsung 60k x n) -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 sticky top-6">
                        <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-4">Ringkasan Pembayaran</div>

                        <div class="space-y-2.5 pb-4 border-b border-slate-100 text-xs">
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Tarif Bimbingan</span>
                                <span class="font-semibold text-slate-800">Rp 60.000 / jam</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-600">
                                <span>Durasi Bimbingan</span>
                                <span class="font-semibold text-slate-800">{{ form.duration_hours }} Jam</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-400">
                                <span>Perhitungan</span>
                                <span class="font-mono text-slate-500">Rp 60.000 × {{ form.duration_hours }} jam</span>
                            </div>
                        </div>

                        <div class="pt-4 mb-5">
                            <div class="flex justify-between items-baseline">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Biaya</span>
                                <span class="text-2xl font-bold text-[#355982]">Rp {{ totalAmount.toLocaleString('id-ID') }}</span>
                            </div>
                            <div class="mt-3.5 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 space-y-1.5">
                                <div class="flex items-center gap-1.5 font-bold text-slate-800">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>Jaminan Keamanan Escrow TEGOH</span>
                                </div>
                                <p class="leading-relaxed text-slate-500">
                                    Dana aman tertampung di rekening escrow TEGOH dan baru dicairkan ke tentor setelah sesi tatap muka selesai diverifikasi dengan PIN check-in.
                                </p>
                            </div>
                        </div>

                        <!-- Tombol Pembayaran Tepat di Bawah Ringkasan & Total Biaya (Mobile & Desktop) -->
                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing || !form.start_time || isOutOfCoverage || !activeSlots || activeSlots.length === 0"
                            class="w-full py-3.5 bg-[#355982] hover:bg-[#264263] text-white font-bold text-sm rounded-xl shadow-md shadow-[#355982]/20 transition disabled:opacity-50 text-center cursor-pointer block disabled:cursor-not-allowed"
                        >
                            <span v-if="form.processing">Memproses Reservasi...</span>
                            <span v-else-if="!activeSlots || activeSlots.length === 0">Tentor Sedang Tidak Membuka Jadwal</span>
                            <span v-else-if="isOutOfCoverage">Titik di Luar Zonasi Tentor</span>
                            <span v-else>Konfirmasi &amp; Lanjut Pembayaran (Rp {{ totalAmount.toLocaleString('id-ID') }})</span>
                        </button>
                        <p v-if="isOutOfCoverage" class="text-xs text-rose-600 font-medium text-center mt-2">
                            Pindahkan titik pin peta ke dalam zonasi tentor untuk melanjutkan pemesanan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
