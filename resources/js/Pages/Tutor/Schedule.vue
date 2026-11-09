<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    profile: Object,
    initialSlots: {
        type: Array,
        default: () => [],
    },
    weeklyGrid: {
        type: Array,
        default: () => [],
    },
    timeBlocks: {
        type: Array,
        default: () => [],
    },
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

// Tab Switch: 'grid' (Tabel Kotak Ketersediaan) vs 'agenda' (Daftar Booking Murid)
const activeTab = ref('grid');

// State Tabel Kotak Ketersediaan (Clone data awal)
const grid = ref(JSON.parse(JSON.stringify(props.weeklyGrid || [])));
const hasChanges = ref(false);

// State untuk tampilan mobile: hari aktif yang dipilih (0..6)
const mobileSelectedDayIndex = ref(0); // 0 = Senin di weeklyGrid

// Total slot aktif saat ini
const totalActiveSlots = computed(() => {
    let count = 0;
    grid.value.forEach(day => {
        day.blocks.forEach(block => {
            if (block.is_active) count++;
        });
    });
    return count;
});

// Toggle kotak jam (Klik pada sel)
const toggleCell = (dayIdx, blockIdx) => {
    const cell = grid.value[dayIdx].blocks[blockIdx];
    if (cell.is_booked) {
        alert('Slot waktu ini sudah dipesan oleh murid (' + (cell.booked_info?.student_name || 'Murid') + ') dan tidak dapat dimatikan.');
        return;
    }
    cell.is_active = !cell.is_active;
    hasChanges.value = true;
};

// Toggle seluruh jam pada satu hari tertentu
const toggleEntireDay = (dayIdx) => {
    const day = grid.value[dayIdx];
    const allActive = day.blocks.every(b => b.is_active || b.is_booked);
    day.blocks.forEach(b => {
        if (!b.is_booked) {
            b.is_active = !allActive;
        }
    });
    hasChanges.value = true;
};

// Preset Cepat (Quick Actions)
const applyPreset = (presetType) => {
    grid.value.forEach(day => {
        const isWeekday = day.day_of_week >= 1 && day.day_of_week <= 5;
        const isWeekend = day.day_of_week === 6 || day.day_of_week === 0;

        day.blocks.forEach(block => {
            if (block.is_booked) return; // Jangan ubah slot yang sudah terisi murid

            if (presetType === 'WEEKDAY_EVENING') {
                // Hari kerja jam sore dan malam
                if (isWeekday && (block.block_id === 'sore' || block.block_id === 'malam1')) {
                    block.is_active = true;
                } else if (isWeekday) {
                    block.is_active = false;
                } else {
                    block.is_active = false;
                }
            } else if (presetType === 'WEEKEND_DAY') {
                // Akhir pekan jam pagi dan siang
                if (isWeekend && (block.block_id === 'pagi1' || block.block_id === 'pagi2' || block.block_id === 'siang')) {
                    block.is_active = true;
                } else if (isWeekend) {
                    block.is_active = false;
                }
            } else if (presetType === 'ALL') {
                block.is_active = true;
            } else if (presetType === 'CLEAR') {
                block.is_active = false;
            }
        });
    });
    hasChanges.value = true;
};

// Salin jadwal hari ini ke semua hari kerja (Senin - Jumat)
const copyToAllWeekdays = (sourceDayIdx) => {
    const sourceBlocks = grid.value[sourceDayIdx].blocks;
    grid.value.forEach(day => {
        if (day.day_of_week >= 1 && day.day_of_week <= 5) {
            day.blocks.forEach((block, bIdx) => {
                if (!block.is_booked) {
                    block.is_active = sourceBlocks[bIdx].is_active;
                }
            });
        }
    });
    hasChanges.value = true;
    alert(`Jadwal ${grid.value[sourceDayIdx].day_name} berhasil diterapkan ke semua Hari Kerja (Senin s/d Jumat). Klik "Simpan Jadwal" untuk menerapkan perubahan.`);
};

// Form submit ketersediaan jadwal
const form = useForm({
    slots: [],
});

const saveSchedule = () => {
    const flatSlots = [];
    grid.value.forEach(day => {
        day.blocks.forEach(block => {
            flatSlots.push({
                day_of_week: day.day_of_week,
                start_time: block.start_time,
                end_time: block.end_time,
                is_active: block.is_active,
            });
        });
    });

    form.slots = flatSlots;
    form.post(route('tutor.schedule.update'), {
        preserveScroll: true,
        onSuccess: () => {
            hasChanges.value = false;
        },
    });
};

// Navigasi Tanggal Agenda Murid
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
    <Head title="Jadwal Mengajar & Ketersediaan Tentor" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F4F7FB] pb-28">
            <div class="max-w-6xl mx-auto px-4 pt-6 sm:px-6 lg:px-8">
                <!-- Header Halaman -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            Jadwal Mengajar &amp; Ketersediaan
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Atur jam waktu luang bimbingan Anda dengan mudah melalui tabel kotak interaktif.
                        </p>
                    </div>

                    <!-- Indikator Total Jam & Booking Aktif -->
                    <div class="flex items-center gap-2.5">
                        <div class="px-3 py-2 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <div class="text-left">
                                <span class="text-[10px] text-slate-400 font-bold block uppercase leading-none">Slot Aktif</span>
                                <span class="text-xs font-black text-slate-800">{{ totalActiveSlots }} Sesi/Minggu</span>
                            </div>
                        </div>

                        <div class="px-3 py-2 rounded-2xl bg-white border border-slate-200/80 shadow-2xs flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#355982]"></span>
                            <div class="text-left">
                                <span class="text-[10px] text-slate-400 font-bold block uppercase leading-none">Sesi Murid</span>
                                <span class="text-xs font-black text-slate-800">{{ totalWeekBookings }} Booking Minggu Ini</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main View Tabs Switcher -->
                <div class="flex items-center gap-2 p-1.5 bg-slate-200/80 rounded-2xl mb-6 max-w-md shadow-inner">
                    <button
                        type="button"
                        @click="activeTab = 'grid'"
                        :class="[
                            'flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 cursor-pointer',
                            activeTab === 'grid'
                                ? 'bg-white text-[#355982] shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <span>🗓️</span>
                        <span>Tabel Ketersediaan Waktu</span>
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'agenda'"
                        :class="[
                            'flex-1 py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 cursor-pointer relative',
                            activeTab === 'agenda'
                                ? 'bg-white text-[#355982] shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <span>📚</span>
                        <span>Agenda Sesi Murid</span>
                        <span
                            v-if="dayBookings.length > 0"
                            class="w-2 h-2 rounded-full bg-emerald-500 absolute top-2 right-2 ring-2 ring-white"
                        ></span>
                    </button>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- TAB 1: TABEL KOTAK KETERSEDIAAN WAKTU INTERAKTIF            -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-show="activeTab === 'grid'" class="space-y-6">
                    <!-- Petunjuk & Legend Status -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <span>👆</span>
                                <span>Klik Kotak Untuk Menentukan Jam Mengajar</span>
                            </h3>
                            <p class="text-xs text-slate-500">
                                Hijau berarti Anda <strong>siap dipesan murid</strong>, abu-abu berarti Anda <strong>sedang libur</strong>.
                            </p>
                        </div>

                        <!-- Legend -->
                        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                <span>✓ Tersedia</span>
                            </div>
                            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span>○ Libur</span>
                            </div>
                            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-[#355982]/30 text-[#355982]">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#355982]"></span>
                                <span>👤 Terisi Murid (Booked)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Preset Cepat (Quick Action Bar) -->
                    <div class="bg-white rounded-3xl p-4 sm:p-5 shadow-sm border border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <span class="text-xs font-bold text-slate-700">Pintasan Cepat:</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="applyPreset('WEEKDAY_EVENING')"
                                class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#355982] border border-blue-200/70 text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                                title="Aktifkan Senin-Jumat jam sore (15:30) & malam (18:30)"
                            >
                                <span>🌟</span>
                                <span>Hari Kerja (Sore &amp; Malam)</span>
                            </button>

                            <button
                                type="button"
                                @click="applyPreset('WEEKEND_DAY')"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                                title="Aktifkan Sabtu & Minggu jam pagi dan siang"
                            >
                                <span>🏖️</span>
                                <span>Akhir Pekan (Pagi &amp; Siang)</span>
                            </button>

                            <button
                                type="button"
                                @click="applyPreset('ALL')"
                                class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                            >
                                <span>⚡</span>
                                <span>Buka Semua Jam</span>
                            </button>

                            <button
                                type="button"
                                @click="applyPreset('CLEAR')"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                            >
                                <span>🧹</span>
                                <span>Kosongkan Semua</span>
                            </button>
                        </div>
                    </div>

                    <!-- DESKTOP VIEW: TABEL KOTAK 7 KOLOM (md s/d xl) -->
                    <div class="hidden md:block bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-center border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/80 border-b border-slate-200">
                                        <th class="py-4 px-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-left w-36">
                                            Sesi Jam
                                        </th>
                                        <th
                                            v-for="(day, dIdx) in grid"
                                            :key="day.day_of_week"
                                            class="py-3 px-2 border-l border-slate-200/60"
                                        >
                                            <div class="flex flex-col items-center">
                                                <span class="text-xs font-bold text-slate-800">
                                                    {{ day.day_name }}
                                                </span>
                                                <button
                                                    type="button"
                                                    @click="toggleEntireDay(dIdx)"
                                                    class="mt-1 text-[10px] text-[#355982] hover:underline font-semibold cursor-pointer"
                                                    title="Ubah semua jam di hari ini"
                                                >
                                                    Toggle Hari
                                                </button>
                                            </div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="(tb, bIdx) in timeBlocks"
                                        :key="tb.id"
                                        class="hover:bg-slate-50/40 transition"
                                    >
                                        <!-- Kolom Waktu -->
                                        <td class="py-3.5 px-4 text-left border-r border-slate-200/60 bg-slate-50/30">
                                            <span class="block text-xs font-bold text-slate-900">{{ tb.label }}</span>
                                            <span class="text-[10px] text-slate-400 font-semibold uppercase">{{ tb.period }}</span>
                                        </td>

                                        <!-- Kolom Hari 1 s/d 7 (Kotak Interaktif) -->
                                        <td
                                            v-for="(day, dIdx) in grid"
                                            :key="`${day.day_of_week}-${tb.id}`"
                                            class="p-2 border-l border-slate-100"
                                        >
                                            <button
                                                type="button"
                                                @click="toggleCell(dIdx, bIdx)"
                                                :disabled="day.blocks[bIdx].is_booked"
                                                :class="[
                                                    'w-full py-3 px-2 rounded-2xl text-xs font-bold transition-all duration-150 flex flex-col items-center justify-center gap-1 cursor-pointer select-none active:scale-95',
                                                    day.blocks[bIdx].is_booked
                                                        ? 'bg-[#355982] text-white shadow-xs border-2 border-[#355982] cursor-not-allowed opacity-95'
                                                        : day.blocks[bIdx].is_active
                                                        ? 'bg-emerald-500 text-white shadow-xs border-2 border-emerald-500 hover:bg-emerald-600 hover:border-emerald-600'
                                                        : 'bg-slate-50 text-slate-400 border border-slate-200 hover:bg-slate-100 hover:text-slate-600 hover:border-slate-300'
                                                ]"
                                            >
                                                <!-- Icon & Status Label -->
                                                <template v-if="day.blocks[bIdx].is_booked">
                                                    <span class="text-xs">👤</span>
                                                    <span class="text-[10px] uppercase tracking-wider font-extrabold truncate max-w-[80px]">
                                                        {{ day.blocks[bIdx].booked_info?.student_name || 'Booked' }}
                                                    </span>
                                                </template>
                                                <template v-else-if="day.blocks[bIdx].is_active">
                                                    <span class="text-xs">✓</span>
                                                    <span class="text-[11px] font-extrabold tracking-tight">Tersedia</span>
                                                </template>
                                                <template v-else>
                                                    <span class="text-xs">○</span>
                                                    <span class="text-[11px] font-semibold">Libur</span>
                                                </template>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- MOBILE VIEW: SELEKTOR HARI + KOTAK SLOT BESAR (< md) -->
                    <div class="block md:hidden space-y-4">
                        <!-- Horizontal Day Tabs Pill -->
                        <div class="bg-white rounded-3xl p-3 shadow-sm border border-slate-200/80">
                            <span class="text-[11px] font-bold text-slate-500 px-2 block mb-2">Pilih Hari:</span>
                            <div class="grid grid-cols-7 gap-1 text-center">
                                <button
                                    v-for="(day, dIdx) in grid"
                                    :key="day.day_of_week"
                                    type="button"
                                    @click="mobileSelectedDayIndex = dIdx"
                                    :class="[
                                        'py-2.5 px-1 rounded-2xl flex flex-col items-center justify-center transition cursor-pointer text-xs font-bold',
                                        mobileSelectedDayIndex === dIdx
                                            ? 'bg-[#355982] text-white shadow-md shadow-[#355982]/20'
                                            : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-100'
                                    ]"
                                >
                                    <span class="text-[10px] opacity-80 uppercase">{{ day.day_short }}</span>
                                    <span class="text-xs font-black mt-0.5">{{ day.blocks.filter(b => b.is_active).length }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Card Slot Jam untuk Hari Terpilih -->
                        <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-200/80 space-y-3">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900">
                                        {{ grid[mobileSelectedDayIndex].day_name }}
                                    </h4>
                                    <p class="text-[11px] text-slate-500">Sentuh kotak untuk mengaktifkan jam mengajar</p>
                                </div>
                                <button
                                    type="button"
                                    @click="copyToAllWeekdays(mobileSelectedDayIndex)"
                                    class="text-[11px] font-bold text-[#355982] hover:underline"
                                >
                                    Salin ke Hari Kerja →
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                <button
                                    v-for="(block, bIdx) in grid[mobileSelectedDayIndex].blocks"
                                    :key="block.block_id"
                                    type="button"
                                    @click="toggleCell(mobileSelectedDayIndex, bIdx)"
                                    :disabled="block.is_booked"
                                    :class="[
                                        'p-4 rounded-2xl border transition-all text-left flex items-center justify-between cursor-pointer select-none active:scale-95',
                                        block.is_booked
                                            ? 'bg-[#355982] text-white border-[#355982] cursor-not-allowed'
                                            : block.is_active
                                            ? 'bg-emerald-50 border-2 border-emerald-500 text-emerald-900 shadow-2xs'
                                            : 'bg-slate-50 border-slate-200 text-slate-500 hover:bg-slate-100'
                                    ]"
                                >
                                    <div>
                                        <span class="block text-xs font-black">{{ block.label }} WIB</span>
                                        <span class="text-[10px] font-semibold opacity-75 uppercase">{{ block.period }}</span>
                                    </div>

                                    <div class="text-right">
                                        <template v-if="block.is_booked">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white text-[#355982]">
                                                👤 {{ block.booked_info?.student_name || 'Booked' }}
                                            </span>
                                        </template>
                                        <template v-else-if="block.is_active">
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-500 text-white shadow-2xs">
                                                ✓ Tersedia
                                            </span>
                                        </template>
                                        <template v-else>
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-200 text-slate-600">
                                                ○ Libur
                                            </span>
                                        </template>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Bottom Action Bar (Simpan Perubahan) -->
                    <div class="sticky bottom-6 z-30 bg-white/95 backdrop-blur-md rounded-3xl p-4 sm:p-5 shadow-xl border border-slate-200/90 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span v-if="hasChanges" class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></span>
                            <span v-else class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <p class="text-xs text-slate-600">
                                <span v-if="hasChanges" class="font-bold text-amber-600">Ada perubahan yang belum disimpan.</span>
                                <span v-else class="text-slate-500">Jadwal Anda tersimpan dan aktif di pencarian murid.</span>
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="saveSchedule"
                            :disabled="form.processing"
                            class="w-full sm:w-auto px-7 py-3 rounded-2xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 disabled:opacity-50 cursor-pointer"
                        >
                            <span v-if="form.processing">Menyimpan Jadwal...</span>
                            <span v-else>💾 Simpan Jadwal Mengajar</span>
                        </button>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- TAB 2: AGENDA SESI MURID & KEHADIRAN                       -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-show="activeTab === 'agenda'" class="space-y-6">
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
                                    <span v-if="day.is_selected" class="w-1.5 h-1.5 rounded-full bg-white block"></span>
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
                        <div v-if="dayBookings.length === 0" class="py-10 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <span class="text-3xl block mb-2">☕</span>
                            <h4 class="text-sm font-bold text-slate-800">Tidak Ada Sesi Bimbingan Hari Ini</h4>
                            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                                Tidak ada murid yang memesan sesi pada tanggal ini. Jam luang Anda yang berstatus <em>Tersedia</em> tetap terbuka di pencarian siswa.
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
            </div>
        </div>
    </AuthenticatedLayout>
</template>
