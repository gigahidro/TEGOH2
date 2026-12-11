<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import {
    registerWithEmailVerification,
    cleanupUncommittedFirebaseUser,
} from '@/lib/firebase';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';

const props = defineProps({
    initialRole: {
        type: String,
        default: 'STUDENT',
    },
    districts: {
        type: Array,
        default: () => [],
    },
    availableSubjects: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isPortalLocked = computed(() => Boolean(page.props.portal?.isLocked));
const portalUrls = computed(() => page.props.portal?.urls || {});
const activeRole = ref(props.initialRole === 'TUTOR' ? 'TUTOR' : 'STUDENT');

const form = useForm({
    role: activeRole.value,
    // Common fields
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    // Student specific
    district_id: '',
    address: '',
    school_name: '',
    grade: 'Kelas 11 SMA',
    // Tutor specific
    university: '',
    major: '',
    semester: 6,
    hourly_rate: 50000,
    bio: '',
    cv_file: null,
    subjects: ['Matematika SMA'],
    coverage_district_ids: [],
    firebase_id_token: '',
});

const switchRole = (role) => {
    activeRole.value = role;
    form.role = role;
};

const clientErrors = ref({});
const globalErrorMessage = ref('');
const cvFileSizeFormatted = ref('');
const cvFileWarning = ref('');

const activeErrors = computed(() => {
    return {
        ...clientErrors.value,
        ...form.errors,
    };
});

const hasAnyErrors = computed(() => Object.keys(activeErrors.value).length > 0);

// Handle CV file selection
const cvFileInput = ref(null);
const cvFileName = ref('');
const handleFileChange = (e) => {
    const file = e.target.files?.[0];
    globalErrorMessage.value = '';
    cvFileWarning.value = '';
    if (clientErrors.value.cv_file) {
        delete clientErrors.value.cv_file;
    }

    if (file) {
        const sizeMb = (file.size / (1024 * 1024)).toFixed(1);
        cvFileSizeFormatted.value = sizeMb + ' MB';

        const isPdf = file.type === 'application/pdf'
            || file.name.toLowerCase().endsWith('.pdf')
            || (file.type && file.type.includes('pdf'));

        if (!isPdf) {
            clientErrors.value.cv_file = 'Berkas CV wajib berformat PDF (.pdf). Format berkas yang Anda pilih bukan PDF.';
            e.target.value = '';
            cvFileName.value = '';
            cvFileSizeFormatted.value = '';
            form.cv_file = null;
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            clientErrors.value.cv_file = `Ukuran berkas CV Anda terlalu besar (${sizeMb} MB). Batas maksimal adalah 10MB.`;
            e.target.value = '';
            cvFileName.value = '';
            cvFileSizeFormatted.value = '';
            form.cv_file = null;
            return;
        }

        if (file.size > 3 * 1024 * 1024) {
            cvFileWarning.value = `Ukuran berkas CV (${sizeMb} MB) lumayan besar. Pengunggahan berkas via jaringan seluler dapat memakan waktu 15–45 detik. Pastikan koneksi internet stabil saat menekan tombol kirim.`;
        }

        form.cv_file = file;
        cvFileName.value = file.name;
    }
};

const toggleSubject = (subj) => {
    const idx = form.subjects.indexOf(subj);
    if (idx > -1) {
        if (form.subjects.length > 1) {
            form.subjects.splice(idx, 1);
        } else {
            clientErrors.value.subjects = 'Minimal pilih satu mata pelajaran yang siap diajar.';
        }
    } else {
        form.subjects.push(subj);
    }
    if (form.subjects.length > 0 && clientErrors.value.subjects) {
        delete clientErrors.value.subjects;
    }
};

const toggleDistrict = (distId) => {
    const idx = form.coverage_district_ids.indexOf(distId);
    if (idx > -1) {
        form.coverage_district_ids.splice(idx, 1);
    } else {
        form.coverage_district_ids.push(distId);
    }
    if (form.coverage_district_ids.length > 0 && clientErrors.value.coverage_district_ids) {
        delete clientErrors.value.coverage_district_ids;
    }
};

const selectAllDistricts = () => {
    if (form.coverage_district_ids.length === props.districts.length) {
        form.coverage_district_ids = [];
    } else {
        form.coverage_district_ids = props.districts.map(d => d.id);
        if (clientErrors.value.coverage_district_ids) {
            delete clientErrors.value.coverage_district_ids;
        }
    }
};

const isPasswordMinLength = computed(() => (form.password || '').length >= 8);
const isPasswordConfirmed = computed(() => {
    if (!form.password_confirmation) return false;
    return Boolean(form.password && form.password === form.password_confirmation);
});

const scrollToFirstError = () => {
    nextTick(() => {
        setTimeout(() => {
            const banner = document.getElementById('global-error-banner')
                || document.getElementById('error-summary-banner')
                || document.querySelector('.text-red-600');
            if (banner) {
                banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 120);
    });
};

const firebaseSubmitting = ref(false);

const submit = async () => {
    if (firebaseSubmitting.value || form.processing) {
        return;
    }

    clientErrors.value = {};
    globalErrorMessage.value = '';

    // Validasi dasar
    if (!form.name || form.name.trim() === '') {
        clientErrors.value.name = 'Nama lengkap wajib diisi.';
    }
    if (!form.email || form.email.trim() === '') {
        clientErrors.value.email = 'Alamat email aktif wajib diisi.';
    }
    if (!form.password || form.password.length < 8) {
        clientErrors.value.password = 'Kata sandi minimal 8 karakter.';
    }
    if (form.password !== form.password_confirmation) {
        clientErrors.value.password_confirmation = 'Konfirmasi sandi tidak sesuai dengan kata sandi.';
    }

    // Validasi khusus peran
    if (activeRole.value === 'TUTOR') {
        if (!form.phone || form.phone.trim() === '') {
            clientErrors.value.phone = 'Nomor WhatsApp / telepon wajib diisi.';
        }
        if (!form.university || form.university.trim() === '') {
            clientErrors.value.university = 'Nama perguruan tinggi / universitas wajib diisi.';
        }
        if (!form.major || form.major.trim() === '') {
            clientErrors.value.major = 'Program studi / jurusan wajib diisi.';
        }
        if (!form.cv_file) {
            clientErrors.value.cv_file = 'Wajib mengunggah berkas CV (format PDF).';
        }
        if (!form.subjects || form.subjects.length === 0) {
            clientErrors.value.subjects = 'Pilih minimal satu mata pelajaran yang siap diajar.';
        }
        if (!form.coverage_district_ids || form.coverage_district_ids.length === 0) {
            clientErrors.value.coverage_district_ids = 'Pilih minimal satu kecamatan zonasi jangkauan ajar.';
        }
    } else {
        if (!form.district_id) {
            clientErrors.value.district_id = 'Pilih zona/kecamatan domisili Anda.';
        }
        if (!form.address || form.address.trim() === '') {
            clientErrors.value.address = 'Alamat lengkap bimbingan wajib diisi.';
        }
    }

    if (Object.keys(clientErrors.value).length > 0) {
        scrollToFirstError();
        return;
    }

    firebaseSubmitting.value = true;
    let firebaseAuthResult = null;
    try {
        firebaseAuthResult = await registerWithEmailVerification({
            email: form.email.trim(),
            password: form.password,
            name: form.name.trim(),
        });
        form.firebase_id_token = firebaseAuthResult.idToken || '';
    } catch (error) {
        firebaseSubmitting.value = false;
        const code = error?.code || '';
        if (code === 'auth/email-already-in-use') {
            clientErrors.value.email = error.message || 'Email sudah terdaftar. Silakan masuk melalui halaman Login.';
        } else if (code === 'auth/invalid-email') {
            clientErrors.value.email = 'Format alamat email tidak valid.';
        } else if (code === 'auth/weak-password') {
            clientErrors.value.password = 'Kata sandi terlalu lemah. Gunakan minimal 8 karakter.';
        } else {
            globalErrorMessage.value = error?.message || 'Gagal memproses pendaftaran email. Silakan coba lagi.';
        }
        scrollToFirstError();
        return;
    }

    form.post(route('register'), {
        preserveScroll: true,
        onError: async () => {
            await cleanupUncommittedFirebaseUser(firebaseAuthResult);
            form.firebase_id_token = '';
            scrollToFirstError();
        },
        onFinish: () => {
            firebaseSubmitting.value = false;
            if (!form.wasSuccessful && Object.keys(form.errors).length === 0 && !globalErrorMessage.value) {
                globalErrorMessage.value = 'Pengiriman belum berhasil atau koneksi internet terputus saat mengunggah berkas. Pastikan koneksi internet stabil lalu coba kirim kembali.';
                scrollToFirstError();
            }
        },
    });
};

let removeInvalidListener = null;
let removeExceptionListener = null;
let keepAliveTimer = null;

onMounted(() => {
    // Keep alive untuk menjaga CSRF token tidak expired saat mengisi formulir panjang di HP
    keepAliveTimer = setInterval(() => {
        fetch('/up').catch(() => {});
    }, 4 * 60 * 1000);

    // Tangani respon non-Inertia (misal HTTP 419, 413, 504, 502)
    removeInvalidListener = router.on('invalid', (event) => {
        const status = event.detail?.response?.status;
        if (status === 419) {
            globalErrorMessage.value = 'Sesi pengisian formulir telah kedaluwarsa. Halaman akan dimuat ulang dalam 3 detik untuk memperbarui sesi pendaftaran.';
            setTimeout(() => window.location.reload(), 3000);
        } else if (status === 413) {
            globalErrorMessage.value = 'Ukuran berkas CV Anda melebihi kapasitas server (Maksimal 10MB). Silakan gunakan file PDF dengan ukuran lebih kecil (disarankan di bawah 3MB).';
        } else if (status === 504 || status === 408) {
            globalErrorMessage.value = 'Waktu pengunggahan habis (Upload Timeout). Koneksi internet lambat saat mengunggah berkas CV. Gunakan file PDF yang lebih kecil (< 2MB) atau koneksi Wi-Fi yang lebih cepat.';
        } else {
            globalErrorMessage.value = `Terjadi kendala pada server (Status ${status || 'Unknown'}). Silakan coba sesaat lagi.`;
        }
        scrollToFirstError();
    });

    // Tangani exception jaringan (misal timeout browser, koneksi putus, socket closed)
    removeExceptionListener = () => {
        globalErrorMessage.value = 'Koneksi internet terputus atau tidak stabil saat mengunggah berkas CV. Silakan periksa sinyal data Anda lalu klik tombol kirim kembali.';
        scrollToFirstError();
    };
});

onUnmounted(() => {
    if (keepAliveTimer) clearInterval(keepAliveTimer);
    if (removeInvalidListener) removeInvalidListener();
    if (removeExceptionListener) removeExceptionListener();
});
</script>

<template>
    <div class="min-h-screen bg-[#F8FAFC] font-sans selection:bg-[#355982] selection:text-white flex flex-col">
        <Head :title="activeRole === 'TUTOR' ? 'Pendaftaran Tentor' : 'Pendaftaran Murid'" />
        <MaintenanceBanner />

        <!-- Sticky Top Header -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
                <Link :href="'/'" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-[#355982] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>{{ isPortalLocked ? 'Beranda' : 'Pemilihan Role' }}</span>
                </Link>

                <Link :href="'/'" class="flex items-center gap-2 shrink-0">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-8 h-8 rounded-lg shadow-xs object-contain" />
                    <span class="font-sans font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                    <span
                        v-if="isPortalLocked"
                        class="text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider border"
                        :class="activeRole === 'TUTOR' ? 'bg-blue-50 text-[#355982] border-blue-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                    >
                        {{ activeRole === 'TUTOR' ? 'Tentor' : 'Murid' }}
                    </span>
                </Link>
            </div>
        </header>

        <div class="flex-1 py-8 sm:py-10 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mx-auto">

            <!-- Cross-portal switch banner when on locked subdomain -->
            <div v-if="isPortalLocked" class="mb-6 px-4 py-2.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-medium">
                    {{ activeRole === 'TUTOR' ? 'Ingin mendaftar sebagai Murid?' : 'Ingin mendaftar sebagai Mitra Tentor?' }}
                </span>
                <a
                    :href="activeRole === 'TUTOR' ? portalUrls.studentRegister : portalUrls.tutorRegister"
                    class="font-semibold text-[#355982] hover:underline"
                >
                    {{ activeRole === 'TUTOR' ? 'Daftar di murid.tegoh.id →' : 'Daftar di tentor.tegoh.id →' }}
                </a>
            </div>

            <!-- Role Switcher Tabs (Unified Localhost Mode Only) -->
            <div v-if="!isPortalLocked" class="bg-slate-200/80 p-1.5 rounded-2xl flex items-center gap-2 mb-8 shadow-inner">
                <button
                    type="button"
                    @click="switchRole('STUDENT')"
                    :class="[
                        'flex-1 py-3 px-4 rounded-xl font-bold text-sm transition-all duration-200 flex items-center justify-center gap-2',
                        activeRole === 'STUDENT'
                            ? 'bg-white text-[#355982] shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    Daftar sebagai Murid
                </button>
                <button
                    type="button"
                    @click="switchRole('TUTOR')"
                    :class="[
                        'flex-1 py-3 px-4 rounded-xl font-bold text-sm transition-all duration-200 flex items-center justify-center gap-2',
                        activeRole === 'TUTOR'
                            ? 'bg-white text-[#355982] shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                    Daftar sebagai Tentor
                </button>
            </div>

            <!-- Card Container -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200">
                <div class="mb-8">
                    <h2 class="text-2xl font-semibold text-slate-900">
                        {{ activeRole === 'STUDENT' ? 'Formulir Registrasi Murid' : 'Formulir Pendaftaran Tentor' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ activeRole === 'STUDENT'
                            ? 'Lengkapi data domisili zonasi agar kami dapat menampilkan tentor terbaik di sekitar tempat tinggal Anda.'
                            : 'Unggah berkas CV dan tentukan zonasi ajar Anda untuk verifikasi tim Admin TEGOH.' }}
                    </p>
                </div>

                <!-- Alert Global Error jika terjadi timeout / putus koneksi / error server -->
                <div
                    v-if="globalErrorMessage"
                    id="global-error-banner"
                    class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-sm text-red-800 space-y-1.5"
                >
                    <div class="flex items-center gap-2 font-bold text-red-900">
                        <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Pemberitahuan Sistem</span>
                    </div>
                    <p class="text-xs text-red-700 leading-relaxed">{{ globalErrorMessage }}</p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <!-- SECTION 1: DATA AKUN DASAR -->
                    <div class="space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#355982] border-b pb-2">
                            1. Informasi Akun & Kontak
                        </h3>

                        <div>
                            <InputLabel for="name" value="Nama Lengkap" />
                            <TextInput
                                id="name"
                                type="text"
                                class="mt-1 block w-full rounded-xl"
                                v-model="form.name"
                                required
                                autofocus
                                autocomplete="name"
                                placeholder="Masukkan nama lengkap"
                            />
                            <InputError class="mt-2" :message="activeErrors.name" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="email" value="Email Aktif" />
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="mt-1 block w-full rounded-xl"
                                    v-model="form.email"
                                    required
                                    autocomplete="username"
                                    placeholder="Masukkan alamat email"
                                />
                                <InputError class="mt-2" :message="activeErrors.email" />
                            </div>

                            <div>
                                <InputLabel for="phone" value="No. WhatsApp / Telepon" />
                                <TextInput
                                    id="phone"
                                    type="text"
                                    class="mt-1 block w-full rounded-xl"
                                    v-model="form.phone"
                                    :required="activeRole === 'TUTOR'"
                                    placeholder="Masukkan nomor WhatsApp"
                                />
                                <InputError class="mt-2" :message="activeErrors.phone" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="password" value="Kata Sandi" />
                                <PasswordInput
                                    id="password"
                                    class="mt-1 block w-full"
                                    v-model="form.password"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                />
                                <InputError class="mt-2" :message="activeErrors.password" />
                            </div>

                            <div>
                                <InputLabel for="password_confirmation" value="Konfirmasi Sandi" />
                                <PasswordInput
                                    id="password_confirmation"
                                    class="mt-1 block w-full"
                                    v-model="form.password_confirmation"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                />
                                <InputError class="mt-2" :message="activeErrors.password_confirmation" />
                            </div>
                        </div>

                        <!-- Indikator Validasi Sandi Real-Time -->
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                Syarat Kata Sandi
                            </div>
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                                <div
                                    class="flex items-center gap-1.5 transition-colors"
                                    :class="isPasswordMinLength ? 'text-emerald-700 font-semibold' : 'text-slate-500'"
                                >
                                    <svg v-if="isPasswordMinLength" class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span v-else class="w-3.5 h-3.5 rounded-full border border-slate-300 inline-block shrink-0"></span>
                                    <span>Minimal 8 karakter</span>
                                </div>

                                <div
                                    class="flex items-center gap-1.5 transition-colors"
                                    :class="isPasswordConfirmed ? 'text-emerald-700 font-semibold' : 'text-slate-500'"
                                >
                                    <svg v-if="isPasswordConfirmed" class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span v-else class="w-3.5 h-3.5 rounded-full border border-slate-300 inline-block shrink-0"></span>
                                    <span>Konfirmasi sandi cocok</span>
                                </div>
                            </div>
                            <p
                                v-if="form.password_confirmation && !isPasswordConfirmed"
                                class="text-xs text-amber-700 font-medium"
                            >
                                Konfirmasi sandi belum sama dengan kata sandi di atas.
                            </p>
                        </div>
                    </div>

                    <!-- SECTION 2A: KHUSUS FORM MURID (STUDENT) -->
                    <div v-if="activeRole === 'STUDENT'" class="space-y-4 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#355982] border-b pb-2">
                            2. Zonasi Domisili & Sekolah
                        </h3>

                        <!-- Dropdown Zonasi Kecamatan -->
                        <div>
                            <InputLabel for="district_id" value="Pilih Zona Domisili / Kecamatan" />
                            <select
                                id="district_id"
                                v-model="form.district_id"
                                required
                                class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                            >
                                <option value="" disabled>Pilih kecamatan domisili</option>
                                <option v-for="d in districts" :key="d.id" :value="d.id">
                                    {{ d.city }} - {{ d.district_name }}
                                </option>
                            </select>
                            <InputError class="mt-2" :message="activeErrors.district_id" />
                        </div>

                        <!-- Alamat Lengkap Titik Belajar -->
                        <div>
                            <InputLabel for="address" value="Alamat Lengkap Rumah / Titik Belajar" />
                            <textarea
                                id="address"
                                v-model="form.address"
                                required
                                rows="3"
                                class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                                placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, dan patokan"
                            ></textarea>
                            <InputError class="mt-2" :message="activeErrors.address" />
                        </div>

                        <!-- Info Sekolah & Jenjang -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="school_name" value="Asal Sekolah (Opsional)" />
                                <TextInput
                                    id="school_name"
                                    type="text"
                                    class="mt-1 block w-full rounded-xl"
                                    v-model="form.school_name"
                                    placeholder="Masukkan nama sekolah"
                                />
                                <InputError class="mt-2" :message="activeErrors.school_name" />
                            </div>

                            <div>
                                <InputLabel for="grade" value="Jenjang / Kelas" />
                                <select
                                    id="grade"
                                    v-model="form.grade"
                                    class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                                >
                                    <option value="Kelas 10 SMA">Kelas 10 SMA</option>
                                    <option value="Kelas 11 SMA">Kelas 11 SMA</option>
                                    <option value="Kelas 12 SMA">Kelas 12 SMA</option>
                                    <option value="Alumni / Persiapan UTBK">Alumni / Persiapan UTBK</option>
                                </select>
                                <InputError class="mt-2" :message="activeErrors.grade" />
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2B: KHUSUS FORM TENTOR (TUTOR) -->
                    <div v-if="activeRole === 'TUTOR'" class="space-y-5 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#355982] border-b pb-2">
                            2. Profil Akademik & Berkas CV
                        </h3>

                        <!-- Kampus, Jurusan, Semester -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <InputLabel for="university" value="Perguruan Tinggi / Universitas" />
                                <TextInput
                                    id="university"
                                    type="text"
                                    class="mt-1 block w-full rounded-xl"
                                    v-model="form.university"
                                    required
                                    placeholder="Masukkan nama perguruan tinggi"
                                />
                                <InputError class="mt-2" :message="activeErrors.university" />
                            </div>

                            <div>
                                <InputLabel for="semester" value="Semester Aktif" />
                                <TextInput
                                    id="semester"
                                    type="number"
                                    min="1"
                                    max="14"
                                    class="mt-1 block w-full rounded-xl"
                                    v-model="form.semester"
                                    required
                                />
                                <InputError class="mt-2" :message="activeErrors.semester" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="major" value="Program Studi / Jurusan" />
                            <TextInput
                                id="major"
                                type="text"
                                class="mt-1 block w-full rounded-xl"
                                v-model="form.major"
                                required
                                placeholder="Masukkan program studi"
                            />
                            <InputError class="mt-2" :message="activeErrors.major" />
                        </div>

                        <!-- Upload CV Berkas PDF -->
                        <div>
                            <InputLabel for="cv_file" value="Upload Dokumen CV (PDF)" />
                            <label
                                for="cv_file"
                                class="mt-1 flex flex-col items-center justify-center p-5 border-2 border-dashed rounded-2xl transition cursor-pointer select-none"
                                :class="activeErrors.cv_file ? 'border-red-400 bg-red-50/30' : form.cv_file ? 'border-emerald-500 bg-emerald-50/30' : 'border-slate-300 hover:border-[#355982] bg-slate-50/50'"
                            >
                                <input
                                    ref="cvFileInput"
                                    type="file"
                                    id="cv_file"
                                    accept="application/pdf,.pdf"
                                    @change="handleFileChange"
                                    class="sr-only"
                                />
                                <div class="flex flex-col items-center pointer-events-none text-center">
                                    <div
                                        class="w-12 h-12 rounded-full flex items-center justify-center mb-2 transition"
                                        :class="form.cv_file ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-50 text-[#355982]'"
                                    >
                                        <svg v-if="form.cv_file" class="w-6 h-6 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg v-else class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <span
                                        class="text-sm font-semibold transition"
                                        :class="form.cv_file ? 'text-emerald-700' : 'text-[#355982] hover:underline'"
                                    >
                                        {{ cvFileName ? 'Berkas CV: ' + cvFileName + (cvFileSizeFormatted ? ' (' + cvFileSizeFormatted + ')' : '') + ' • Klik ganti' : 'Pilih Berkas CV Anda (.pdf)' }}
                                    </span>
                                    <span class="text-xs text-slate-500 mt-1">Maksimal 10MB • Format PDF</span>
                                </div>
                            </label>
                            <!-- Peringatan jika file relatif besar di mobile -->
                            <p v-if="cvFileWarning" class="mt-2 text-xs text-blue-700 bg-blue-50 p-2.5 rounded-xl border border-blue-200/60 leading-relaxed">
                                {{ cvFileWarning }}
                            </p>
                            <InputError class="mt-2" :message="activeErrors.cv_file" />
                        </div>

                        <!-- Pilihan Mata Pelajaran -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <InputLabel value="Mata Pelajaran yang Siap Diajar" />
                                <span class="text-xs font-semibold text-[#355982]">{{ form.subjects.length }} dipilih</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <button
                                    type="button"
                                    v-for="s in availableSubjects"
                                    :key="s"
                                    @click="toggleSubject(s)"
                                    :class="[
                                        'py-2 px-3 rounded-xl text-xs font-medium text-left border transition flex items-center justify-between',
                                        form.subjects.includes(s)
                                            ? 'bg-blue-50 border-[#355982] text-[#355982] font-semibold'
                                            : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'
                                    ]"
                                >
                                    <span>{{ s }}</span>
                                    <span v-if="form.subjects.includes(s)" class="text-[#355982] font-bold">✓</span>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="activeErrors.subjects" />
                        </div>

                        <!-- Pilihan Zonasi Wilayah Ajar -->
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <InputLabel value="Wilayah Jangkauan Ajar (Zonasi)" />
                                <div class="flex items-center gap-3 shrink-0">
                                    <span
                                        class="text-xs font-semibold px-2.5 py-1 rounded-lg transition"
                                        :class="form.coverage_district_ids.length > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ form.coverage_district_ids.length }} zona dipilih
                                    </span>
                                    <button
                                        type="button"
                                        @click="selectAllDistricts"
                                        class="text-xs font-semibold text-[#355982] hover:underline"
                                    >
                                        {{ form.coverage_district_ids.length === districts.length ? 'Batal Semua' : 'Pilih Semua' }}
                                    </button>
                                </div>
                            </div>
                            <div
                                class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto p-1 border rounded-xl bg-slate-50 transition"
                                :class="activeErrors.coverage_district_ids ? 'border-red-400 bg-red-50/20' : 'border-slate-200'"
                            >
                                <button
                                    type="button"
                                    v-for="d in districts"
                                    :key="d.id"
                                    @click="toggleDistrict(d.id)"
                                    :class="[
                                        'py-2 px-3 rounded-xl text-xs font-medium text-left border transition flex items-center justify-between',
                                        form.coverage_district_ids.includes(d.id)
                                            ? 'bg-emerald-50 border-emerald-500 text-emerald-800 font-semibold'
                                            : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'
                                    ]"
                                >
                                    <span class="truncate">{{ d.city }} - {{ d.district_name }}</span>
                                    <span v-if="form.coverage_district_ids.includes(d.id)" class="text-emerald-600 font-bold ml-1">✓</span>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="activeErrors.coverage_district_ids" />
                        </div>

                        <!-- Standar Tarif Honor Tentor -->
                        <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Honor Mengajar Tentor</div>
                                    <div class="text-xl font-bold text-[#1E3A8A] mt-0.5">Rp 50.000 <span class="text-xs font-medium text-slate-500">/ jam</span></div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        Standar TEGOH ✓
                                    </span>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-2">
                                Honor bersih diterima penuh ke dompet Anda setiap kali sesi bimbingan selesai. Murid membayar Rp 60.000 (Rp 10.000 untuk biaya proteksi platform TEGOH).
                            </p>
                            <input type="hidden" name="hourly_rate" :value="form.hourly_rate" />
                        </div>

                        <!-- Bio / Pengalaman -->
                        <div>
                            <InputLabel for="bio" value="Bio & Pengalaman Mengajar Singkat" />
                            <textarea
                                id="bio"
                                v-model="form.bio"
                                rows="3"
                                class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                                placeholder="Tuliskan pengalaman mengajar, keahlian materi, dan pendekatan bimbingan Anda"
                            ></textarea>
                            <InputError class="mt-2" :message="activeErrors.bio" />
                        </div>
                    </div>

                    <!-- Error Summary Banner di atas tombol submit -->
                    <div
                        v-if="hasAnyErrors || globalErrorMessage"
                        id="error-summary-banner"
                        class="p-4 rounded-2xl bg-red-50 border border-red-200 text-sm text-red-800 space-y-2"
                    >
                        <div class="flex items-center gap-2 font-bold text-red-900">
                            <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Pendaftaran Belum Lengkap</span>
                        </div>
                        <p v-if="globalErrorMessage" class="text-xs font-semibold text-red-800 bg-red-100/70 p-2.5 rounded-xl border border-red-200/70">
                            {{ globalErrorMessage }}
                        </p>
                        <ul v-if="hasAnyErrors" class="list-disc list-inside text-xs space-y-1 text-red-700">
                            <li v-for="(msg, field) in activeErrors" :key="field">
                                {{ msg }}
                            </li>
                        </ul>
                        <p class="text-[11px] text-slate-500 pt-1 border-t border-red-200/70">
                            Silakan lengkapi atau perbaiki bagian yang bertanda merah di atas sebelum mengirim formulir.
                        </p>
                    </div>

                    <!-- Indikator Upload Progres -->
                    <div v-if="form.progress" class="p-3 rounded-xl bg-blue-50 border border-blue-200 space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#355982]">
                            <span>Mengunggah Berkas CV ke Server...</span>
                            <span>{{ form.progress.percentage }}%</span>
                        </div>
                        <div class="w-full bg-blue-200/60 rounded-full h-2 overflow-hidden">
                            <div class="bg-[#355982] h-2 rounded-full transition-all duration-300" :style="{ width: `${form.progress.percentage}%` }"></div>
                        </div>
                        <p class="text-[11px] text-slate-500">Mohon tunggu hingga proses unggah berkas selesai.</p>
                    </div>

                    <!-- SUBMIT BUTTON -->
                    <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <Link
                            :href="isPortalLocked ? route('login') : route('login', { role: activeRole })"
                            class="text-sm font-semibold text-slate-600 hover:text-[#355982] underline"
                        >
                            Sudah memiliki akun? Masuk di sini
                        </Link>

                        <PrimaryButton
                            class="w-full sm:w-auto py-3.5 px-8 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-sm shadow-md transition disabled:cursor-not-allowed"
                            :class="{ 'opacity-75 cursor-wait': form.processing }"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing" class="flex items-center justify-center gap-2">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span v-if="form.progress">Mengunggah CV ({{ form.progress.percentage }}%)...</span>
                                <span v-else>Memproses Pendaftaran...</span>
                            </span>
                            <span v-else>
                                {{ activeRole === 'STUDENT' ? 'Daftar Akun Murid' : 'Kirim Pendaftaran Tentor' }}
                            </span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>
</template>
