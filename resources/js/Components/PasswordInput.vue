<script setup>
import { onMounted, ref, useAttrs } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const model = defineModel({
    type: String,
    required: false,
    default: '',
});

const props = defineProps({
    id: {
        type: String,
        default: undefined,
    },
    placeholder: {
        type: String,
        default: 'Masukkan kata sandi',
    },
    autocomplete: {
        type: String,
        default: undefined,
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const attrs = useAttrs();
const input = ref(null);
const show = ref(false);

const toggleShow = () => {
    show.value = !show.value;
};

onMounted(() => {
    if (input.value && input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({
    focus: () => input.value?.focus(),
    input,
});
</script>

<template>
    <div :class="['relative', attrs.class]">
        <input
            :id="id"
            ref="input"
            :type="show ? 'text' : 'password'"
            v-model="model"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :required="required"
            autocapitalize="none"
            autocorrect="off"
            spellcheck="false"
            v-bind="{ ...attrs, class: undefined }"
            class="block w-full rounded-xl border-slate-300 shadow-sm focus:border-[#355982] focus:ring-[#355982] pr-11 text-sm sm:text-base placeholder:text-slate-400 transition"
        />
        <button
            type="button"
            @click.prevent="toggleShow"
            tabindex="-1"
            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-[#355982] focus:outline-none transition-colors cursor-pointer"
            :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            :title="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
        >
            <!-- Tampilkan kata sandi (Mata terbuka saat password sedang disembunyikan) -->
            <svg v-if="!show" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <!-- Sembunyikan kata sandi (Mata dicoret saat password sedang terlihat) -->
            <svg v-else class="w-5 h-5 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
        </button>
    </div>
</template>
