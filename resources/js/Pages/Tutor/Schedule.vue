<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    profile: Object,
    initialSlots: Array,
    weekDays: {
        type: Array,
        default: () => [],
    },
    selectedDate: String,
    monthYearLabel: String,
    prevWeekDate: String,
    nextWeekDate: String,
    dayBookings: {
        type: Array,
        default: () => [],
    },
    dayMatrix: {
        type: Array,
        default: () => [],
    },
    totalWeekBookings: {
        type: Number,
        default: 0,
    },
});

// Tab Switch: 'matrix' (Visual Grid & Daily Sessions) vs 'routine' (Weekly Routine Setup)
const activeTab = ref('matrix');

// Weekly Routine Availability Form
const form = useForm({
    slots: JSON.parse(JSON.stringify(props.initialSlots || [])),
});

const applyPreset = (type) => {
    form.slots.forEach(slot => {
        if (type === 'ALL') {
            slot.is_active = true;
            slot.start_time = '15:00';
            slot.end_time = '20:00';
        } else if (type === 'WEEKDAYS') {
            slot.is_active = slot.day_of_week >= 1 && slot.day_of_week <= 5;
            slot.start_time = '16:00';
            slot.end_time = '21:00';
        } else if (type === 'WEEKEND') {
            slot.is_active = slot.day_of_week === 0 || slot.day_of_week === 6;
            slot.start_time = '09:00';
            slot.end_time = '17:00';
        }
    });
};

const submitRoutine = () => {
    form.post(route('tutor.schedule.update'), {
        preserveScroll: true,
        onSuccess: () => {
            activeTab.value = 'matrix';
        },
    });
};

// Date Navigation
const selectDate = (dateStr) => {
    router.get(route('tutor.schedule'), { date: dateStr }, { preserveState: true, preserveScroll: true });
};

const navigateWeek = (targetDate) => {
    router.get(route('tutor.schedule'), { date: targetDate }, { preserveState: true, preserveScroll: true });
};

// Check-in Action
const checkinForm = useForm({});
const handleCheckin = (bookingId) => {
    if (confirm('Konfirmasi check-in kehadiran di lokasi belajar murid?')) {
        checkinForm.post(route('booking.checkin', bookingId), {
            preserveScroll: true,
        });
    }
};

const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};
</script>

<template>
    <Head title="Jadwal Mengajar Tentor" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F4F7FB] pb-24">
            <div class="max-w-4xl mx-auto px-4 pt-6 sm:px-6 lg:px-8">
                <!-- Top Navigation & Header (Figma Style) -->
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('dashboard')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-200/70 text-slate-600 transition"
                            title="Kembali ke Dashboard"
                        >
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                Jadwal Mengajar
                            </h1>
                            <p class="text-xs text-slate-500">
                                Kelola sesi bimbingan tatap muka dan pantau ketersediaan waktu mengajar.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="w-9 h-9 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:border-slate-400 transition shadow-xs text-sm font-bold"
                        title="Tutup"
                    >
                        ✕
                    </Link>
                </div>

                <!-- Main View Tabs: Matriks & Sesi vs Atur Jam Luang -->
                <div class="flex items-center gap-2 p-1 bg-slate-200/60 rounded-2xl mb-6 max-w-md">
                    <button
                        type="button"
                        @click="activeTab = 'matrix'"
                        :class="[
                            'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition text-center cursor-pointer',
                            activeTab === 'matrix'
                                ? 'bg-white text-[#355982] shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        📅 Kalender &amp; Matriks Jam
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'routine'"
                        :class="[
                            'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition text-center cursor-pointer',
                            activeTab === 'routine'
                                ? 'bg-white text-[#355982] shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        ⚙️ Atur Jam Luang Rutin
                    </button>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- VIEW 1: KALENDER & MATRIKS KETERSEDIAAN (FIGMA ATM)       -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-if="activeTab === 'matrix'" class="space-y-6">
                    <!-- Date Picker Carousel Strip (Figma Style) -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-200/80">
                        <!-- Month Navigation Header -->
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-base font-extrabold text-slate-800">
                                {{ monthYearLabel }}
                            </h2>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="navigateWeek(prevWeekDate)"
                                    class="w-8 h-8 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 hover:bg-slate-50 transition shadow-2xs cursor-pointer"
                                    title="Minggu Sebelumnya"
                                >
                                    ‹
                                </button>
                                <button
                                    type="button"
                                    @click="navigateWeek(nextWeekDate)"
                                    class="w-8 h-8 rounded-full border border-slate-200 bg-white flex items-center justify-center text-slate-600 hover:bg-slate-50 transition shadow-2xs cursor-pointer"
                                    title="Minggu Selanjutnya"
                                >
                                    ›
                                </button>
                            </div>
                        </div>

                        <!-- 7-Day Horizontal Date Carousel -->
                        <div class="grid grid-cols-7 gap-1.5 sm:gap-3 text-center">
                            <button
                                v-for="day in weekDays"
                                :key="day.full_date"
                                type="button"
                                @click="selectDate(day.full_date)"
                                :class="[
                                    'py-3 sm:py-3.5 px-1 rounded-2xl flex flex-col items-center justify-center transition cursor-pointer relative',
                                    day.is_selected
                                        ? 'bg-[#355982] text-white shadow-md shadow-[#355982]/20 font-bold scale-[1.02]'
                                        : 'bg-slate-50/80 hover:bg-slate-100 text-slate-700 border border-slate-100'
                                ]"
                            >
                                <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider block opacity-80">
                                    {{ day.day_short }}
                                </span>
                                <span class="text-base sm:text-lg font-black mt-0.5">
                                    {{ day.day_number }}
                                </span>

                                <!-- Indicators -->
                                <div class="mt-1 flex items-center gap-1 h-2">
                                    <!-- Selected Dot -->
                                    <span v-if="day.is_selected" class="w-1.5 h-1.5 rounded-full bg-white block"></span>
                                    <!-- Has Bookings Dot (Green) -->
                                    <span
                                        v-else-if="day.has_bookings"
                                        class="w-2 h-2 rounded-full bg-emerald-500 block ring-2 ring-white"
                                        :title="`${day.bookings_count} Sesi Bimbingan`"
                                    ></span>
                                    <span v-else class="w-1.5 h-1.5 rounded-full bg-transparent block"></span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Availability Matrix Grid Card (Figma Style) -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-blue-50 text-[#355982] flex items-center justify-center text-lg font-bold">
                                    ⏱
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">
                                        Matriks Ketersediaan Jam
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Status ketersediaan waktu mengajar Anda pada tanggal terpilih
                                    </p>
                                </div>
                            </div>

                            <!-- Legend (Figma Style) -->
                            <div class="flex items-center gap-3 text-xs font-medium">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded-md bg-emerald-500"></span>
                                    <span class="text-slate-700">Tersedia (Available)</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded-md bg-[#355982]"></span>
                                    <span class="text-slate-700">Terisi Booking</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 rounded-md bg-slate-200"></span>
                                    <span class="text-slate-500">Libur / Tutup</span>
                                </div>
                            </div>
                        </div>

                        <!-- Matrix Grid Blocks -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div
                                v-for="slot in dayMatrix"
                                :key="slot.start_time"
                                :class="[
                                    'p-4 rounded-2xl border transition duration-200 flex flex-col justify-between min-h-[96px]',
                                    slot.status === 'BOOKED'
                                        ? 'bg-blue-50/90 border-[#355982]/40 shadow-xs'
                                        : slot.status === 'AVAILABLE'
                                        ? 'bg-emerald-50/80 border-emerald-300 shadow-2xs'
                                        : 'bg-slate-50 border-slate-200/80 opacity-70'
                                ]"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-black tracking-wider text-slate-800">
                                        {{ slot.time_label }} WIB
                                    </span>
                                    <span
                                        :class="[
                                            'text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider',
                                            slot.status === 'BOOKED'
                                                ? 'bg-[#355982] text-white'
                                                : slot.status === 'AVAILABLE'
                                                ? 'bg-emerald-200 text-emerald-900 font-extrabold'
                                                : 'bg-slate-200 text-slate-600'
                                        ]"
                                    >
                                        {{ slot.status === 'BOOKED' ? 'Booked' : slot.status === 'AVAILABLE' ? 'Available' : 'Off' }}
                                    </span>
                                </div>

                                <div class="mt-2 text-xs">
                                    <template v-if="slot.status === 'BOOKED' && slot.info">
                                        <div class="font-bold text-slate-900 truncate">
                                            👤 {{ slot.info.student_name }}
                                        </div>
                                        <div class="text-slate-500 text-[11px] truncate">
                                            📚 {{ slot.info.subject_name }}
                                        </div>
                                    </template>
                                    <template v-else-if="slot.status === 'AVAILABLE'">
                                        <div class="text-emerald-700 font-semibold text-xs flex items-center gap-1">
                                            <span>✓</span>
                                            <span>Siap dipesan murid</span>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="text-slate-400 text-xs italic">
                                            Di luar jam mengajar
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Tip -->
                        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>💡 Ingin mengubah rentang jam buka mengajar? Buka tab <strong>"Atur Jam Luang Rutin"</strong>.</span>
                            <button
                                type="button"
                                @click="activeTab = 'routine'"
                                class="text-[#355982] font-bold hover:underline cursor-pointer"
                            >
                                Ubah Jam Rutin →
                            </button>
                        </div>
                    </div>

                    <!-- Daily Bookings List Card -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-200/80">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">📚</span>
                                <h3 class="text-base font-bold text-slate-900">
                                    Sesi Murid Pada Hari Ini ({{ dayBookings.length }})
                                </h3>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="dayBookings.length === 0" class="py-8 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <span class="text-3xl block mb-2">☕</span>
                            <h4 class="text-sm font-bold text-slate-800">Tidak Ada Sesi Bimbingan Hari Ini</h4>
                            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                                Tidak ada murid yang memesan sesi pada tanggal ini. Waktu luang Anda yang berstatus <em>Available</em> tetap terbuka di pencarian siswa.
                            </p>
                        </div>

                        <!-- List of Sesi -->
                        <div v-else class="space-y-4">
                            <div
                                v-for="b in dayBookings"
                                :key="b.id"
                                class="p-4 sm:p-5 rounded-2xl border border-slate-200/90 bg-white hover:border-[#355982] transition duration-200 shadow-2xs"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3 mb-3">
                                    <div class="flex items-center gap-3">
                                        <UserAvatar
                                            :src="b.student_avatar_full_url"
                                            :name="b.student_name"
                                            size="md"
                                            class="ring-2 ring-slate-100"
                                        />
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">{{ b.student_name }}</h4>
                                            <p class="text-xs text-slate-500">
                                                {{ b.school_name || 'Siswa SMA' }} {{ b.grade ? '• ' + b.grade : '' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-blue-50 text-[#355982] border border-blue-200/60">
                                            PIN: {{ b.checkin_pin || '******' }}
                                        </span>
                                        <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                            {{ b.status }}
                                        </span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 text-slate-700">
                                            <span>📖</span>
                                            <span class="font-bold text-slate-900">{{ b.subject_name }}</span>
                                            <span class="text-slate-400">({{ b.total_hours }} Jam)</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-slate-600">
                                            <span>⏰</span>
                                            <span>{{ b.formatted_time }}</span>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 text-slate-700">
                                            <span>📍</span>
                                            <span class="truncate">{{ b.district_name ? 'Kec. ' + b.district_name : b.learning_address }}</span>
                                        </div>
                                        <a
                                            v-if="b.gmaps_link"
                                            :href="b.gmaps_link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-[#355982] font-bold hover:underline"
                                        >
                                            <span>🗺️ Buka di Google Maps →</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Honor Tentor</span>
                                        <span class="text-sm font-black text-[#355982]">{{ formatRupiah(b.tutor_earnings) }}</span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="route('chat.show', b.id)"
                                            class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition"
                                        >
                                            💬 Chat Murid
                                        </Link>

                                        <button
                                            v-if="['PAID', 'CONFIRMED'].includes(b.status)"
                                            type="button"
                                            @click="handleCheckin(b.id)"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 shadow-sm transition cursor-pointer"
                                        >
                                            📍 Check-In Hadir
                                        </button>

                                        <Link
                                            :href="route('student.booking.show', b.id)"
                                            class="px-4 py-2 rounded-xl bg-[#355982] text-white font-bold text-xs hover:bg-[#284464] shadow-xs transition"
                                        >
                                            Detail Pesanan →
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- VIEW 2: ATUR JAM LUANG RUTIN (MINGGUAN)                    -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-else-if="activeTab === 'routine'" class="space-y-6">
                    <!-- Preset Buttons Card -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-slate-900 text-sm">Template Jam Mengajar Cepat</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Terapkan jadwal standar dalam satu klik, lalu sesuaikan kebutuhan Anda.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="applyPreset('WEEKDAYS')"
                                class="px-3.5 py-1.5 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition cursor-pointer"
                            >
                                Hari Kerja (Senin - Jumat)
                            </button>
                            <button
                                type="button"
                                @click="applyPreset('WEEKEND')"
                                class="px-3.5 py-1.5 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition cursor-pointer"
                            >
                                Akhir Pekan (Sabtu - Minggu)
                            </button>
                            <button
                                type="button"
                                @click="applyPreset('ALL')"
                                class="px-3.5 py-1.5 bg-blue-50 text-[#355982] border border-blue-200/60 font-bold text-xs rounded-xl hover:bg-blue-100 transition cursor-pointer"
                            >
                                Setiap Hari
                            </button>
                        </div>
                    </div>

                    <!-- Schedule Form Card -->
                    <form @submit.prevent="submitRoutine" class="bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden divide-y divide-slate-100">
                        <div
                            v-for="(slot, idx) in form.slots"
                            :key="slot.day_of_week"
                            class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition hover:bg-slate-50/50"
                        >
                            <!-- Day Info & Toggle -->
                            <div class="flex items-center gap-4 sm:w-1/3">
                                <input
                                    type="checkbox"
                                    v-model="slot.is_active"
                                    :id="`day-${slot.day_of_week}`"
                                    class="w-5 h-5 rounded-lg border-slate-300 text-[#355982] focus:ring-[#355982] cursor-pointer"
                                />
                                <label :for="`day-${slot.day_of_week}`" class="cursor-pointer">
                                    <span :class="['font-bold text-base', slot.is_active ? 'text-slate-900' : 'text-slate-400']">
                                        {{ slot.day_name }}
                                    </span>
                                    <span :class="['block text-xs font-semibold', slot.is_active ? 'text-emerald-600' : 'text-slate-400']">
                                        {{ slot.is_active ? '● Tersedia Mengajar' : '○ Libur / Tutup' }}
                                    </span>
                                </label>
                            </div>

                            <!-- Time Inputs -->
                            <div class="flex items-center gap-3 sm:w-2/3 justify-start sm:justify-end">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500 font-bold">Mulai:</span>
                                    <input
                                        type="time"
                                        v-model="slot.start_time"
                                        :disabled="!slot.is_active"
                                        class="text-xs font-bold rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] disabled:bg-slate-100 disabled:text-slate-400 py-2 px-3"
                                    />
                                </div>
                                <span class="text-slate-400 font-bold">-</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500 font-bold">Selesai:</span>
                                    <input
                                        type="time"
                                        v-model="slot.end_time"
                                        :disabled="!slot.is_active"
                                        class="text-xs font-bold rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] disabled:bg-slate-100 disabled:text-slate-400 py-2 px-3"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Footer Save Button -->
                        <div class="p-6 bg-slate-50 flex flex-col sm:flex-row justify-between items-center gap-4">
                            <p class="text-xs text-slate-500">
                                💡 Murid hanya dapat memilih jam reservasi di rentang waktu ketersediaan yang Anda aktifkan di atas.
                            </p>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full sm:w-auto px-8 py-3 bg-[#355982] text-white font-bold text-xs rounded-xl shadow-md hover:bg-[#284464] transition disabled:opacity-50 whitespace-nowrap cursor-pointer"
                            >
                                <span v-if="form.processing">Menyimpan Perubahan...</span>
                                <span v-else>💾 Simpan Perubahan Jadwal</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
