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

// Tab Switch: 'grid' (Tabel Ketersediaan) vs 'agenda' (Sesi Murid)
const activeTab = ref('grid');

// State Timesheet Grid
const grid = ref(JSON.parse(JSON.stringify(props.weeklyGrid || [])));
const hasChanges = ref(false);

// State Mobile Day Selector (0..6)
const mobileSelectedDayIndex = ref(0);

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

// Toggle kotak jam
const toggleCell = (dayIdx, blockIdx) => {
    const cell = grid.value[dayIdx].blocks[blockIdx];
    if (cell.is_booked) {
        alert(`Slot ini sudah dipesan oleh ${cell.booked_info?.student_name || 'murid'} dan tidak dapat diubah.`);
        return;
    }
    cell.is_active = !cell.is_active;
    hasChanges.value = true;
};

// Toggle seluruh jam pada hari tertentu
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

// Template Cepat (Presets)
const applyPreset = (presetType) => {
    grid.value.forEach(day => {
        const isWeekday = day.day_of_week >= 1 && day.day_of_week <= 5;
        const isWeekend = day.day_of_week === 6 || day.day_of_week === 0;

        day.blocks.forEach(block => {
            if (block.is_booked) return;

            if (presetType === 'WEEKDAY_EVENING') {
                block.is_active = isWeekday && (block.block_id === 'sore' || block.block_id === 'malam1');
            } else if (presetType === 'WEEKEND_DAY') {
                block.is_active = isWeekend && ['pagi1', 'pagi2', 'siang'].includes(block.block_id);
            } else if (presetType === 'ALL') {
                block.is_active = true;
            } else if (presetType === 'CLEAR') {
                block.is_active = false;
            }
        });
    });
    hasChanges.value = true;
};

// Salin hari terpilih ke seluruh hari kerja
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
};

// Simpan Ketersediaan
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
    if (confirm('Konfirmasi check-in kehadiran di lokasi bimbingan murid?')) {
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
    <Head title="Jadwal Mengajar & Ketersediaan" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] pb-24 text-slate-800 font-sans">
            <div class="max-w-6xl mx-auto px-4 pt-8 sm:px-6 lg:px-8">
                
                <!-- Page Header: Editorial & Restrained -->
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-slate-200">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                            Jadwal Mengajar
                        </h1>
                        <p class="text-sm text-slate-500 mt-1">
                            Kelola jam ketersediaan bimbingan dan pantau agenda belajar tatap muka murid.
                        </p>
                    </div>

                    <!-- Meta Status Chips -->
                    <div class="flex items-center gap-2">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>{{ totalActiveSlots }} slot aktif / minggu</span>
                        </div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-[#355982]"></span>
                            <span>{{ totalWeekBookings }} booking minggu ini</span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Tabs: Linear / Segmented Style -->
                <div class="mt-6 flex items-center justify-between flex-wrap gap-4">
                    <div class="inline-flex items-center p-1 rounded-xl bg-slate-200/70 border border-slate-200/60 shadow-2xs">
                        <button
                            type="button"
                            @click="activeTab = 'grid'"
                            :class="[
                                'inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer',
                                activeTab === 'grid'
                                    ? 'bg-white text-slate-900 shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <svg class="w-4 h-4 text-slate-500" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                            </svg>
                            <span>Ketersediaan Waktu (Timesheet)</span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'agenda'"
                            :class="[
                                'inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition cursor-pointer relative',
                                activeTab === 'agenda'
                                    ? 'bg-white text-slate-900 shadow-xs'
                                    : 'text-slate-600 hover:text-slate-900'
                            ]"
                        >
                            <svg class="w-4 h-4 text-slate-500" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                            </svg>
                            <span>Agenda Sesi Murid</span>
                            <span
                                v-if="dayBookings.length > 0"
                                class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                            ></span>
                        </button>
                    </div>

                    <!-- Clean Status Legend -->
                    <div class="flex items-center gap-4 text-xs font-medium text-slate-600">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>
                            <span>Tersedia</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm border border-slate-300 bg-white"></span>
                            <span>Libur</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-[#355982]"></span>
                            <span>Terisi Murid</span>
                        </div>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- VIEW 1: TIMESHEET GRID (KETERSEDIAAN MINGGUAN)              -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-show="activeTab === 'grid'" class="mt-6 space-y-4">
                    <!-- Presets Toolbar -->
                    <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-slate-500">Template Cepat:</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="applyPreset('WEEKDAY_EVENING')"
                                    class="px-2.5 py-1 rounded-md bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-medium text-slate-700 transition cursor-pointer"
                                    title="Senin - Jumat (15:30 & 18:30)"
                                >
                                    Hari Kerja (Sore &amp; Malam)
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset('WEEKEND_DAY')"
                                    class="px-2.5 py-1 rounded-md bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-medium text-slate-700 transition cursor-pointer"
                                    title="Sabtu & Minggu (Pagi & Siang)"
                                >
                                    Akhir Pekan (Pagi &amp; Siang)
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-100">
                            <button
                                type="button"
                                @click="applyPreset('ALL')"
                                class="text-xs font-medium text-[#355982] hover:underline cursor-pointer"
                            >
                                Buka Semua
                            </button>
                            <span class="text-slate-300">•</span>
                            <button
                                type="button"
                                @click="applyPreset('CLEAR')"
                                class="text-xs font-medium text-slate-500 hover:text-rose-600 cursor-pointer"
                            >
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <!-- DESKTOP GRID: Hairline Clean Timesheet Table -->
                    <div class="hidden md:block bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                        <table class="w-full text-center border-collapse table-fixed">
                            <thead>
                                <tr class="bg-slate-50/75 border-b border-slate-200 text-slate-700">
                                    <th class="py-3 px-3 text-left text-xs font-semibold w-32 border-r border-slate-200">
                                        Waktu
                                    </th>
                                    <th
                                        v-for="(day, dIdx) in grid"
                                        :key="day.day_of_week"
                                        class="py-3 px-2 border-r last:border-r-0 border-slate-200"
                                    >
                                        <div class="flex items-center justify-between px-1">
                                            <span class="text-xs font-bold text-slate-800">{{ day.day_name }}</span>
                                            <button
                                                type="button"
                                                @click="toggleEntireDay(dIdx)"
                                                class="text-[10px] text-slate-400 hover:text-[#355982] transition cursor-pointer"
                                                title="Ubah status seluruh jam di hari ini"
                                            >
                                                Toggle
                                            </button>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(tb, bIdx) in timeBlocks"
                                    :key="tb.id"
                                    class="hover:bg-slate-50/30 transition-colors"
                                >
                                    <!-- Kolom Jam Label -->
                                    <td class="p-3 text-left bg-slate-50/40 border-r border-slate-200">
                                        <span class="block text-xs font-bold text-slate-800">{{ tb.label }}</span>
                                        <span class="text-[10px] text-slate-400 font-medium uppercase">{{ tb.period }}</span>
                                    </td>

                                    <!-- Sel Tiap Hari -->
                                    <td
                                        v-for="(day, dIdx) in grid"
                                        :key="`${day.day_of_week}-${tb.id}`"
                                        class="p-1.5 border-r last:border-r-0 border-slate-100"
                                    >
                                        <button
                                            type="button"
                                            @click="toggleCell(dIdx, bIdx)"
                                            :disabled="day.blocks[bIdx].is_booked"
                                            :class="[
                                                'w-full py-2.5 px-2 rounded-lg text-xs transition duration-150 flex items-center justify-center gap-1.5 cursor-pointer select-none active:scale-[0.98]',
                                                day.blocks[bIdx].is_booked
                                                    ? 'bg-[#355982] text-white cursor-not-allowed shadow-2xs'
                                                    : day.blocks[bIdx].is_active
                                                    ? 'bg-emerald-50 text-emerald-800 border border-emerald-300 hover:bg-emerald-100/70 font-semibold shadow-2xs'
                                                    : 'bg-white text-slate-400 border border-slate-200 hover:border-slate-300 hover:text-slate-600 font-medium'
                                            ]"
                                        >
                                            <template v-if="day.blocks[bIdx].is_booked">
                                                <svg class="w-3.5 h-3.5 shrink-0 opacity-80" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                                                </svg>
                                                <span class="text-[10px] font-bold truncate max-w-[70px]">
                                                    {{ day.blocks[bIdx].booked_info?.student_name || 'Booked' }}
                                                </span>
                                            </template>
                                            <template v-else-if="day.blocks[bIdx].is_active">
                                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="text-[11px]">Tersedia</span>
                                            </template>
                                            <template v-else>
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                                <span class="text-[11px]">Libur</span>
                                            </template>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- MOBILE VIEW: Segmented Day Bar + Touch Cards -->
                    <div class="block md:hidden space-y-3">
                        <!-- Horizontal Day Tabs -->
                        <div class="bg-white rounded-xl border border-slate-200 p-2 shadow-2xs">
                            <div class="grid grid-cols-7 gap-1 text-center">
                                <button
                                    v-for="(day, dIdx) in grid"
                                    :key="day.day_of_week"
                                    type="button"
                                    @click="mobileSelectedDayIndex = dIdx"
                                    :class="[
                                        'py-2 rounded-lg flex flex-col items-center justify-center transition cursor-pointer text-xs',
                                        mobileSelectedDayIndex === dIdx
                                            ? 'bg-[#355982] text-white font-bold shadow-xs'
                                            : 'text-slate-600 hover:bg-slate-50'
                                    ]"
                                >
                                    <span class="text-[10px] uppercase tracking-wider">{{ day.day_short }}</span>
                                    <span class="text-xs font-semibold mt-0.5">{{ day.blocks.filter(b => b.is_active).length }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Active Day Slots -->
                        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs space-y-3">
                            <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ grid[mobileSelectedDayIndex].day_name }}
                                    </h3>
                                    <span class="text-xs text-slate-400">
                                        {{ grid[mobileSelectedDayIndex].blocks.filter(b => b.is_active).length }} dari {{ timeBlocks.length }} slot aktif
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="copyToAllWeekdays(mobileSelectedDayIndex)"
                                    class="text-xs font-medium text-[#355982] hover:underline"
                                >
                                    Salin ke Hari Kerja →
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                <button
                                    v-for="(block, bIdx) in grid[mobileSelectedDayIndex].blocks"
                                    :key="block.block_id"
                                    type="button"
                                    @click="toggleCell(mobileSelectedDayIndex, bIdx)"
                                    :disabled="block.is_booked"
                                    :class="[
                                        'p-3.5 rounded-lg border transition text-left flex items-center justify-between cursor-pointer select-none',
                                        block.is_booked
                                            ? 'bg-[#355982] text-white border-[#355982] cursor-not-allowed'
                                            : block.is_active
                                            ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-semibold'
                                            : 'bg-white border-slate-200 text-slate-500 hover:border-slate-300'
                                    ]"
                                >
                                    <div>
                                        <span class="block text-xs font-bold">{{ block.label }} WIB</span>
                                        <span class="text-[10px] text-slate-400 uppercase font-medium">{{ block.period }}</span>
                                    </div>

                                    <div>
                                        <template v-if="block.is_booked">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-[#355982]">
                                                {{ block.booked_info?.student_name || 'Booked' }}
                                            </span>
                                        </template>
                                        <template v-else-if="block.is_active">
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                </svg>
                                                <span>Tersedia</span>
                                            </span>
                                        </template>
                                        <template v-else>
                                            <span class="text-xs text-slate-400">Libur</span>
                                        </template>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Docked Footer Action -->
                    <div class="sticky bottom-6 z-20 bg-white/95 backdrop-blur-md rounded-xl border border-slate-200 px-5 py-3.5 shadow-md flex flex-col sm:flex-row items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span
                                :class="[
                                    'w-2 h-2 rounded-full',
                                    hasChanges ? 'bg-amber-500' : 'bg-emerald-500'
                                ]"
                            ></span>
                            <span class="text-xs text-slate-600">
                                {{ hasChanges ? 'Ada perubahan ketersediaan yang belum disimpan.' : 'Jadwal ketersediaan Anda mutakhir dan aktif di sistem.' }}
                            </span>
                        </div>

                        <button
                            type="button"
                            @click="saveSchedule"
                            :disabled="form.processing"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs sm:text-sm font-semibold transition shadow-xs disabled:opacity-50 cursor-pointer flex items-center justify-center gap-2"
                        >
                            <svg v-if="form.processing" class="animate-spin w-4 h-4 text-white" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan Jadwal' }}</span>
                        </button>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════════ -->
                <!-- VIEW 2: AGENDA SESI MURID & KEHADIRAN                       -->
                <!-- ═══════════════════════════════════════════════════════════ -->
                <div v-show="activeTab === 'agenda'" class="mt-6 space-y-4">
                    <!-- Carousel Tanggal 7 Hari -->
                    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-2xs">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-sm font-bold text-slate-900">
                                {{ monthYearLabel }}
                            </h2>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="navigateWeek(prevWeekDate)"
                                    class="w-7 h-7 rounded-md border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-600 transition cursor-pointer"
                                    title="Minggu Sebelumnya"
                                >
                                    ‹
                                </button>
                                <button
                                    type="button"
                                    @click="navigateWeek(nextWeekDate)"
                                    class="w-7 h-7 rounded-md border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-600 transition cursor-pointer"
                                    title="Minggu Selanjutnya"
                                >
                                    ›
                                </button>
                            </div>
                        </div>

                        <!-- 7-Day Carousel -->
                        <div class="grid grid-cols-7 gap-1 sm:gap-2 text-center">
                            <button
                                v-for="day in weekDays"
                                :key="day.full_date"
                                type="button"
                                @click="selectDate(day.full_date)"
                                :class="[
                                    'py-2.5 sm:py-3 px-1 rounded-lg flex flex-col items-center justify-center transition cursor-pointer relative',
                                    day.is_selected
                                        ? 'bg-[#355982] text-white font-bold shadow-xs'
                                        : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-100'
                                ]"
                            >
                                <span class="text-[10px] font-medium uppercase opacity-75">
                                    {{ day.day_short }}
                                </span>
                                <span class="text-sm sm:text-base font-bold mt-0.5">
                                    {{ day.day_number }}
                                </span>

                                <div class="mt-1 flex items-center gap-1 h-1.5">
                                    <span v-if="day.is_selected" class="w-1 h-1 rounded-full bg-white block"></span>
                                    <span
                                        v-else-if="day.has_bookings"
                                        class="w-1.5 h-1.5 rounded-full bg-emerald-500 block"
                                    ></span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Sesi Murid Pada Hari Terpilih -->
                    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-900">
                                Sesi Murid Pada Hari Ini ({{ dayBookings.length }})
                            </h3>
                        </div>

                        <!-- Empty State -->
                        <div v-if="dayBookings.length === 0" class="py-12 text-center">
                            <p class="text-sm font-semibold text-slate-700">Tidak ada sesi bimbingan pada tanggal ini</p>
                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                Jam luang Anda yang berstatus <em>Tersedia</em> tetap terbuka untuk dipesan oleh murid baru.
                            </p>
                        </div>

                        <!-- List Sesi Bimbingan -->
                        <div v-else class="space-y-3">
                            <div
                                v-for="b in dayBookings"
                                :key="b.id"
                                class="p-4 sm:p-5 rounded-xl border border-slate-200 bg-white hover:border-slate-300 transition duration-150 shadow-2xs"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3 mb-3">
                                    <div class="flex items-center gap-3">
                                        <UserAvatar
                                            :src="b.student_avatar_full_url"
                                            :name="b.student_name"
                                            size="md"
                                        />
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">{{ b.student_name }}</h4>
                                            <p class="text-xs text-slate-500">
                                                {{ b.school_name || 'Siswa SMA' }} {{ b.grade ? '• ' + b.grade : '' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ b.checked_in_at ? 'Telah Check-In' : 'Belum Check-In' }}
                                        </span>
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ b.status }}
                                        </span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-4">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2 text-slate-700">
                                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M10.75 16.82A7.462 7.462 0 0 1 15 15.5c.71 0 1.396.098 2.046.282A.75.75 0 0 0 18 15.06v-11a.75.75 0 0 0-.546-.721A9.006 9.006 0 0 0 15 3a8.963 8.963 0 0 0-4.25 1.065V16.82ZM9.25 4.065A8.963 8.963 0 0 0 5 3c-.85 0-1.673.118-2.454.339A.75.75 0 0 0 2 4.06v11a.75.75 0 0 0 .954.721A7.506 7.506 0 0 1 5 15.5c1.579 0 3.042.487 4.25 1.32V4.065Z" />
                                            </svg>
                                            <span class="font-bold text-slate-900">{{ b.subject_name }}</span>
                                            <span class="text-slate-400">({{ b.total_hours }} Jam)</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-slate-600">
                                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                                            </svg>
                                            <span>{{ b.formatted_time }}</span>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2 text-slate-700">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.742 11.742 0 0 0 1.04-.574Z" clip-rule="evenodd" />
                                            </svg>
                                            <span class="truncate">{{ b.district_name ? 'Kec. ' + b.district_name : b.learning_address }}</span>
                                        </div>
                                        <a
                                            v-if="b.gmaps_link"
                                            :href="b.gmaps_link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-[#355982] font-semibold hover:underline"
                                        >
                                            <span>Buka di Google Maps →</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <span class="text-[10px] text-slate-400 uppercase font-semibold block">Honor Tentor</span>
                                        <span class="text-sm font-bold text-slate-900">{{ formatRupiah(b.tutor_earnings) }}</span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="route('chat.show', b.id)"
                                            class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-semibold text-xs hover:bg-slate-50 transition"
                                        >
                                            Chat Murid
                                        </Link>

                                        <button
                                            v-if="['PAID', 'CONFIRMED'].includes(b.status)"
                                            type="button"
                                            @click="handleCheckin(b.id)"
                                            class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-2xs transition cursor-pointer"
                                        >
                                            Check-In Hadir
                                        </button>

                                        <Link
                                            :href="route('student.booking.show', b.id)"
                                            class="px-3.5 py-1.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs shadow-2xs transition"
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
