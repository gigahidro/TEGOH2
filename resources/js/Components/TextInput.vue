<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-lg border-slate-300 shadow-xs focus:border-[#355982] focus:ring-[#355982] text-slate-900 placeholder-slate-400"
        v-model="model"
        ref="input"
    />
</template>
