<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import LocationPicker from '@/Components/LocationPicker.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    tutor: Object,
    districts: Array,
    activeSlots: {
        type: Array,
        default: () => [],
    }
});

const dayNames = {
    0: 'Minggu',
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
};

const form = useForm({
    tutor_id: props.tutor.id,
    subject_name: 'Matematika',
    district_id: props.districts.length > 0 ? props.districts[0].id : '',
    learning_address: '',
    latitude: null,
    longitude: null,
    gmaps_link: '',
    address_notes: '',
    scheduled_date: new Date().toISOString().split('T')[0],
    start_time: '15:30',
    duration_hours: 2,
});

const subjects = [
    'Matematika',
    'Fisika',
    'Kimia',
    'Biologi',
    'Bahasa Inggris',
    'Bahasa Indonesia',
    'Ekonomi',
    'Geografi',
];

const timeSlots = [
    '08:00', '09:30', '11:00', '13:00', '14:30', '15:30', '16:30', '18:30', '19:30'
];

const durationOptions = [1, 2, 3, 4];

// Standar Tarif Terpusat TEGOH:
// - Honor Tentor: Rp 50.000 / jam
// - Keuntungan TEGOH (Biaya Layanan & Escrow): Rp 10.000 / jam
// - Total Dibayar Murid: Rp 60.000 / jam
const tutorRatePerHour = 50000;
const platformFeePerHour = 10000;
const studentRatePerHour = 60000;

const lessonPrice = computed(() => tutorRatePerHour * form.duration_hours);
const platformFee = computed(() => platformFeePerHour * form.duration_hours);
const totalAmount = computed(() => studentRatePerHour * form.duration_hours);

const submit = () => {
    form.post(route('student.booking.store'));
};
</script>

<template>
    <Head :title="`Reservasi Sesi - ${tutor.tutor_name || tutor.name}`" />

    <AuthenticatedLayout>
        <div class="bg-[#6981A4] pt-8 pb-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('student.tutor_profile', tutor.id)" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-4 transition">
                    &larr; Kembali ke Profil Tentor
                </Link>
                <h1 class="text-2xl sm:text-3xl font-black text-white">Reservasi Sesi Belajar</h1>
                <p class="text-white/80 text-sm mt-1">Lengkapi detail jadwal dan lokasi bimbingan tatap muka di rumah Anda.</p>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Main Form Column (2 Cols) -->
                <div class="lg:col-span-2 space-y-6">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Step 1: Mata Pelajaran -->
                        <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-100">
                            <h2 class="text-lg font-bold text-slate-800 mb-2 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-full bg-[#6981A4]/10 text-[#6981A4] flex items-center justify-center text-sm font-black">1</span>
                                Pilih Mata Pelajaran (SMA)
                            </h2>
                            <p class="text-xs text-slate-500 mb-4">Pilih materi yang ingin difokuskan pada sesi ini.</p>
                            
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <button
                                    type="button"
                                    v-for="sub in subjects"
                                    :key="sub"
                                    @click="form.subject_name = sub"
                                    :class="[
                                        'py-2.5 px-3 rounded-xl text-xs font-bold text-center border transition',
                                        form.subject_name === sub
                                            ? 'bg-[#6981A4] text-white border-[#6981A4] shadow-md shadow-[#6981A4]/20'
                                            : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'
                                    ]"
                                >
                                    {{ sub }}
                                </button>
                            </div>
                            <p v-if="form.errors.subject_name" class="text-red-500 text-xs mt-2">{{ form.errors.subject_name }}</p>
                        </div>

                        <!-- Step 2: Jadwal & Durasi -->
                        <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-100">
                            <h2 class="text-lg font-bold text-slate-800 mb-2 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-full bg-[#6981A4]/10 text-[#6981A4] flex items-center justify-center text-sm font-black">2</span>
                                Waktu &amp; Durasi Belajar
                            </h2>
                            <p class="text-xs text-slate-500 mb-4">Tentukan hari dan jam bimbingan yang diinginkan.</p>

                            <!-- Availability hint -->
                            <div v-if="activeSlots && activeSlots.length > 0" class="mb-5 p-3.5 bg-blue-50/70 border border-blue-100 rounded-2xl">
                                <div class="text-xs font-bold text-blue-900 mb-1.5 flex items-center gap-1.5">
                                    <span>🗓️ Jadwal Luang {{ tutor.tutor_name || tutor.name }}:</span>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        v-for="slot in activeSlots"
                                        :key="slot.id"
                                        @click="form.start_time = slot.start_time.substring(0, 5)"
                                        class="px-2.5 py-1.5 bg-white hover:bg-blue-100/70 text-blue-800 text-[11px] font-semibold rounded-lg border border-blue-200 shadow-2xs transition flex items-center gap-1 cursor-pointer"
                                        :class="form.start_time === slot.start_time.substring(0, 5) ? 'ring-2 ring-[#355982] bg-blue-50 font-bold' : ''"
                                        :title="'Klik untuk memilih jam ' + slot.start_time.substring(0, 5)"
                                    >
                                        <span>⏰</span>
                                        <span>{{ dayNames[slot.day_of_week] }} ({{ slot.start_time.substring(0, 5) }} - {{ slot.end_time.substring(0, 5) }})</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Belajar</label>
                                    <input
                                        type="date"
                                        v-model="form.scheduled_date"
                                        :min="new Date().toISOString().split('T')[0]"
                                        class="w-full text-sm rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium"
                                        required
                                    />
                                    <p v-if="form.errors.scheduled_date" class="text-red-500 text-xs mt-1">{{ form.errors.scheduled_date }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Mulai</label>
                                    <select
                                        v-model="form.start_time"
                                        class="w-full text-sm rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium"
                                        required
                                    >
                                        <option v-for="time in timeSlots" :key="time" :value="time">{{ time }} WIB</option>
                                    </select>
                                    <p v-if="form.errors.start_time" class="text-red-500 text-xs mt-1">{{ form.errors.start_time }}</p>
                                </div>
                            </div>

                            <div class="mt-4">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Durasi Belajar</label>
                                <div class="grid grid-cols-4 gap-2">
                                    <button
                                        type="button"
                                        v-for="d in durationOptions"
                                        :key="d"
                                        @click="form.duration_hours = d"
                                        :class="[
                                            'py-2.5 rounded-xl text-xs font-bold border transition text-center',
                                            form.duration_hours === d
                                                ? 'bg-[#E5DB91] text-[#7a6e17] border-[#d8cd70] shadow-sm font-black'
                                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                                        ]"
                                    >
                                        {{ d }} Jam
                                    </button>
                                </div>
                                <p v-if="form.errors.duration_hours" class="text-red-500 text-xs mt-1">{{ form.errors.duration_hours }}</p>
                            </div>
                        </div>

                        <!-- Step 3: Lokasi Rumah Siswa -->
                        <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-100">
                            <h2 class="text-lg font-bold text-slate-800 mb-2 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-full bg-[#6981A4]/10 text-[#6981A4] flex items-center justify-center text-sm font-black">3</span>
                                Lokasi Belajar (Tatap Muka)
                            </h2>
                            <p class="text-xs text-slate-500 mb-4">Pilih titik lokasi rumah Anda pada peta interaktif atau deteksi otomatis.</p>

                            <div class="space-y-4">
                                <!-- Leaflet Location Picker Component -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Titik Peta Lokasi Rumah</label>
                                    <LocationPicker
                                        v-model:latitude="form.latitude"
                                        v-model:longitude="form.longitude"
                                        v-model:address="form.learning_address"
                                        :districts="districts"
                                        :selectedDistrictId="form.district_id"
                                        @districtSelected="(id) => form.district_id = id"
                                    />
                                    <p v-if="form.errors.latitude || form.errors.longitude" class="text-red-500 text-xs mt-1">Koordinat peta wajib dipilih.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kecamatan Domisili</label>
                                    <select
                                        v-model="form.district_id"
                                        class="w-full text-sm rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium"
                                        required
                                    >
                                        <option v-for="dist in districts" :key="dist.id" :value="dist.id">
                                            Kec. {{ dist.district_name }} ({{ dist.city }})
                                        </option>
                                    </select>
                                    <p v-if="form.errors.district_id" class="text-red-500 text-xs mt-1">{{ form.errors.district_id }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap (Nama Jalan, Nomor, RT/RW)</label>
                                    <textarea
                                        v-model="form.learning_address"
                                        rows="2"
                                        placeholder="Contoh: Jl. Slamet Riyadi No. 120, RT 02 / RW 04"
                                        class="w-full text-sm rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium placeholder:text-slate-400"
                                        required
                                    ></textarea>
                                    <p v-if="form.errors.learning_address" class="text-red-500 text-xs mt-1">{{ form.errors.learning_address }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tautan Google Maps</label>
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="url"
                                            v-model="form.gmaps_link"
                                            readonly
                                            placeholder="https://www.google.com/maps?q=..."
                                            class="w-full text-xs rounded-xl border-slate-200 bg-slate-100 font-mono text-slate-600"
                                        />
                                        <a
                                            v-if="form.gmaps_link"
                                            :href="form.gmaps_link"
                                            target="_blank"
                                            class="px-3 py-2.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-xl text-xs font-bold hover:bg-blue-100 transition shrink-0"
                                        >
                                            🔗 Buka
                                        </a>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1">🔗 Tautan Google Maps otomatis dibuat dari titik peta yang Anda pilih.</p>
                                    <p v-if="form.errors.gmaps_link" class="text-red-500 text-xs mt-1">{{ form.errors.gmaps_link }}</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Patokan / Catatan Rumah (Opsional)</label>
                                    <input
                                        type="text"
                                        v-model="form.address_notes"
                                        placeholder="Contoh: Pagar abu-abu, depan minimarket"
                                        class="w-full text-sm rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium placeholder:text-slate-400"
                                    />
                                    <p v-if="form.errors.address_notes" class="text-red-500 text-xs mt-1">{{ form.errors.address_notes }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Submit Button (under form) -->
                        <div class="block lg:hidden">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full py-4 bg-[#6981A4] text-white font-black text-base rounded-2xl shadow-lg shadow-[#6981A4]/30 hover:bg-[#586e8d] transition disabled:opacity-50"
                            >
                                <span v-if="form.processing">Memproses Reservasi...</span>
                                <span v-else>Konfirmasi &amp; Lanjut Bayar</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right Sidebar: Tutor Summary & Price Summary (1 Col) -->
                <div class="space-y-6">
                    <!-- Tutor Card -->
                    <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100">
                        <div class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Tentor Terpilih</div>
                        <div class="flex items-center gap-4">
                            <UserAvatar
                                :src="tutor.avatar_full_url"
                                :name="tutor.tutor_name || tutor.name"
                                size="lg"
                            />
                            <div>
                                <h3 class="font-black text-slate-800 text-base leading-snug">{{ tutor.tutor_name || tutor.name }}</h3>
                                <p class="text-xs text-slate-500 font-medium mt-0.5">{{ tutor.university }}</p>
                                <p class="text-xs text-slate-400">{{ tutor.major }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Price Breakdown Card -->
                    <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 sticky top-6">
                        <div class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Rincian Pembayaran</div>

                        <div class="space-y-3 text-sm pb-4 border-b border-slate-100">
                            <div class="flex justify-between text-slate-600">
                                <span>Honor Tentor ({{ form.duration_hours }} Jam)</span>
                                <span class="font-bold text-slate-800">Rp {{ lessonPrice.toLocaleString('id-ID') }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-400">
                                <span>@ Rp 50.000 / jam</span>
                                <span></span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span class="flex items-center gap-1">
                                    Biaya Layanan &amp; Perlindungan
                                    <span class="text-[10px] bg-slate-100 text-slate-500 px-1.5 py-0.5 rounded-full font-bold">Escrow</span>
                                </span>
                                <span class="font-bold text-slate-800">Rp {{ platformFee.toLocaleString('id-ID') }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-400">
                                <span>@ Rp 10.000 / jam</span>
                                <span></span>
                            </div>
                        </div>

                        <div class="pt-4 mb-6">
                            <div class="flex justify-between items-baseline">
                                <span class="text-xs font-bold text-slate-500">Total Pembayaran</span>
                                <span class="text-2xl font-black text-[#6981A4]">Rp {{ totalAmount.toLocaleString('id-ID') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">Tarif resmi: Rp 60.000 / jam (Tentor Rp 50.000 + Biaya Layanan Rp 10.000)</p>
                            <p class="text-[11px] text-slate-400 mt-2 leading-relaxed">
                                🛡️ <strong>Aman dengan Escrow</strong>: Dana baru akan dicairkan ke tentor setelah sesi belajar selesai dan dikonfirmasi kedua pihak.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="w-full py-4 bg-[#6981A4] text-white font-black text-base rounded-2xl shadow-lg shadow-[#6981A4]/30 hover:bg-[#586e8d] transition disabled:opacity-50 text-center cursor-pointer hidden lg:block"
                        >
                            <span v-if="form.processing">Memproses Reservasi...</span>
                            <span v-else>Konfirmasi &amp; Lanjut Bayar</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
