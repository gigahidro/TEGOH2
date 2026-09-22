<script setup>
import { ref, computed } from 'vue';
import { useForm, router, usePage } from '@inertiajs/vue3';
import UserAvatar from '@/Components/UserAvatar.vue';

const page = usePage();

const user = computed(() => page.props.auth.user);
const avatarUrl = computed(() => user.value.avatar_full_url ?? null);
const hasAvatar = computed(() => !!user.value.avatar_url);

// ── state ──────────────────────────────────────────────
const fileInput = ref(null);
const previewSrc = ref(null);
const selectedFile = ref(null);
const clientError = ref('');
const deleteLoading = ref(false);

const form = useForm({ avatar: null });

// ── displayed src: prefer live preview > server url > null (fallback) ──
const displaySrc = computed(() => previewSrc.value ?? avatarUrl.value);

// ── file selection & validation ────────────────────────
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

function openFilePicker() {
    fileInput.value?.click();
}

function onFileChange(e) {
    clientError.value = '';
    previewSrc.value = null;
    selectedFile.value = null;
    form.avatar = null;

    const file = e.target.files?.[0];
    if (!file) return;

    if (!ALLOWED_TYPES.includes(file.type)) {
        clientError.value = 'Format tidak didukung. Gunakan JPEG, PNG, atau WebP.';
        return;
    }
    if (file.size > MAX_BYTES) {
        clientError.value = 'Ukuran file maksimal 5 MB.';
        return;
    }

    selectedFile.value = file;
    previewSrc.value = URL.createObjectURL(file);
    form.avatar = file;
}

// ── upload ─────────────────────────────────────────────
function uploadAvatar() {
    if (!selectedFile.value) return;
    clientError.value = '';

    form.post(route('profile.avatar.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            previewSrc.value = null;
            selectedFile.value = null;
            form.avatar = null;
            if (fileInput.value) fileInput.value.value = '';
        },
        onError: (errors) => {
            clientError.value = errors.avatar ?? 'Gagal mengunggah foto.';
        },
    });
}

// ── delete ─────────────────────────────────────────────
function deleteAvatar() {
    if (!hasAvatar.value) return;
    if (!confirm('Hapus foto profil?')) return;

    deleteLoading.value = true;
    router.delete(route('profile.avatar.delete'), {
        preserveScroll: true,
        onFinish: () => {
            deleteLoading.value = false;
            previewSrc.value = null;
            selectedFile.value = null;
        },
    });
}
</script>

<template>
    <section class="flex flex-col items-center gap-4">
        <!-- Avatar + overlay trigger -->
        <div class="relative group cursor-pointer" @click="openFilePicker">
            <UserAvatar
                :src="displaySrc"
                :name="user.name"
                size="xl"
                alt="Foto profil"
            />
            <!-- hover overlay -->
            <div
                class="absolute inset-0 rounded-full bg-black/40 flex items-center justify-center
                       opacity-0 group-hover:opacity-100 transition-opacity"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-white" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
        </div>

        <!-- hidden file input -->
        <input
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="hidden"
            @change="onFileChange"
        />

        <!-- client-side error -->
        <p v-if="clientError" class="text-sm text-red-600">{{ clientError }}</p>

        <!-- server-side success flash -->
        <p v-if="$page.props.flash?.status" class="text-sm text-green-600">
            {{ $page.props.flash.status }}
        </p>

        <!-- server-side form error -->
        <p v-if="form.errors.avatar" class="text-sm text-red-600">{{ form.errors.avatar }}</p>

        <!-- action buttons -->
        <div class="flex gap-3">
            <!-- Simpan Foto: only shown when a file is chosen -->
            <button
                v-if="selectedFile"
                type="button"
                :disabled="form.processing"
                @click="uploadAvatar"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#6981A4] text-white
                       text-sm font-medium hover:bg-[#5a6f8f] disabled:opacity-60 transition-colors"
            >
                <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none"
                     viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
                {{ form.processing ? 'Menyimpan...' : 'Simpan Foto' }}
            </button>

            <!-- Hapus Foto: only shown when user has an uploaded avatar -->
            <button
                v-if="hasAvatar"
                type="button"
                :disabled="deleteLoading || form.processing"
                @click="deleteAvatar"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-red-300
                       text-red-600 text-sm font-medium hover:bg-red-50 disabled:opacity-60 transition-colors"
            >
                <svg v-if="deleteLoading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
                {{ deleteLoading ? 'Menghapus...' : 'Hapus Foto' }}
            </button>

            <!-- Ganti Foto: shown when user has avatar but hasn't picked a new file -->
            <button
                v-if="!selectedFile"
                type="button"
                @click="openFilePicker"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-gray-300
                       text-gray-700 text-sm font-medium hover:bg-gray-50 transition-colors"
            >
                Ganti Foto
            </button>
        </div>

        <p class="text-xs text-gray-400">JPEG, PNG, atau WebP · Maks. 5 MB</p>
    </section>
</template>
