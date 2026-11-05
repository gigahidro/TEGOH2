<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useSlots, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    placeholder: {
        type: String,
        default: 'Pilih opsi',
    },
    searchPlaceholder: {
        type: String,
        default: 'Cari...',
    },
    emptyText: {
        type: String,
        default: 'Tidak ada hasil',
    },
});

const emit = defineEmits(['update:modelValue']);
const slots = useSlots();

const listboxId = `searchable-select-${Math.random().toString(36).slice(2, 9)}`;

const open = ref(false);
const query = ref('');
const activeIndex = ref(-1);
const dropUp = ref(false);
const inputRef = ref(null);
const listRef = ref(null);
const optionRefs = ref([]);

// Set while focus is being restored after a pick, so the focus handler does not
// immediately reopen the panel.
let suppressFocusOpen = false;

const selected = computed(
    () => props.options.find((option) => String(option.value) === String(props.modelValue ?? '')) ?? null,
);

const filteredOptions = computed(() => {
    const needle = normalize(query.value);
    if (!needle) return props.options;

    return props.options.filter((option) => normalize(option.label).includes(needle));
});

// Closed: show the chosen label. Open: show what the user is typing.
const displayValue = computed(() => (open.value ? query.value : (selected.value?.label ?? '')));

const activeDescendant = computed(() =>
    open.value && activeIndex.value >= 0 ? `${listboxId}-option-${activeIndex.value}` : undefined,
);

function normalize(value) {
    return String(value ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}

function updateDirection() {
    const element = inputRef.value;
    if (!element) return;

    const rect = element.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.bottom;
    dropUp.value = spaceBelow < 280 && rect.top > spaceBelow;
}

async function openPanel() {
    if (open.value || suppressFocusOpen) return;

    updateDirection();
    open.value = true;
    query.value = '';
    activeIndex.value = Math.max(
        0,
        filteredOptions.value.findIndex((option) => String(option.value) === String(props.modelValue ?? '')),
    );

    await nextTick();
    scrollActiveIntoView();
}

function closePanel() {
    open.value = false;
    query.value = '';
    activeIndex.value = -1;
}

function choose(option) {
    emit('update:modelValue', option.value);
    closePanel();

    // Browsers keep the click target focused on mouseup, so the options prevent
    // the default mousedown. Guard anyway: refocusing fires a focus event that
    // would reopen the panel right after a selection.
    suppressFocusOpen = true;
    nextTick(() => {
        inputRef.value?.focus();
        suppressFocusOpen = false;
    });
}

function moveActive(step) {
    const total = filteredOptions.value.length;
    if (total === 0) return;

    const next = activeIndex.value + step;
    activeIndex.value = next < 0 ? total - 1 : next >= total ? 0 : next;
    scrollActiveIntoView();
}

function scrollActiveIntoView() {
    nextTick(() => optionRefs.value[activeIndex.value]?.scrollIntoView({ block: 'nearest' }));
}

function onInput(event) {
    if (!open.value) {
        updateDirection();
        open.value = true;
        activeIndex.value = 0;
    }

    query.value = event.target.value;
}

function onKeydown(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        open.value ? moveActive(1) : openPanel();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        open.value ? moveActive(-1) : openPanel();
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (!open.value) {
            openPanel();
            return;
        }

        const option = filteredOptions.value[activeIndex.value];
        if (option) choose(option);
    } else if (event.key === 'Escape') {
        if (!open.value) return;

        event.preventDefault();
        closePanel();
    } else if (event.key === 'Tab') {
        closePanel();
    }
}

// Keep the highlighted row valid while the query changes.
watch(filteredOptions, (options) => {
    if (!open.value) return;
    activeIndex.value = options.length > 0 ? 0 : -1;
});

function handleResize() {
    if (open.value) updateDirection();
}

onMounted(() => window.addEventListener('resize', handleResize));
onBeforeUnmount(() => window.removeEventListener('resize', handleResize));
</script>

<template>
    <div class="relative">
        <input
            ref="inputRef"
            type="text"
            role="combobox"
            :value="displayValue"
            :placeholder="open ? searchPlaceholder : placeholder"
            :aria-expanded="open"
            :aria-controls="listboxId"
            :aria-activedescendant="activeDescendant"
            aria-autocomplete="list"
            aria-haspopup="listbox"
            autocomplete="off"
            spellcheck="false"
            class="w-full rounded-xl border border-slate-300 bg-white py-3 pr-10 text-base text-slate-800 transition placeholder:text-slate-500 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#355982] sm:text-sm"
            :class="slots.icon ? 'pl-10' : 'pl-4'"
            @focus="openPanel"
            @click="openPanel"
            @input="onInput"
            @keydown="onKeydown"
        />

        <span v-if="slots.icon" class="pointer-events-none absolute left-3.5 top-3.5 text-slate-400">
            <slot name="icon" />
        </span>

        <span class="pointer-events-none absolute right-3.5 top-3.5 text-slate-400">
            <svg
                class="h-4 w-4 transition-transform duration-200"
                :class="open ? 'rotate-180' : ''"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </span>

        <!-- Click-away layer stays behind the panel but above the page. -->
        <div v-show="open" class="fixed inset-0 z-40" @click="closePanel()"></div>

        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-show="open"
                class="absolute left-0 right-0 z-50 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-blue-950/10"
                :class="dropUp ? 'bottom-full mb-2' : 'top-full mt-2'"
            >
                <ul
                    :id="listboxId"
                    ref="listRef"
                    role="listbox"
                    class="max-h-[45vh] overflow-y-auto py-1 overscroll-contain sm:max-h-64"
                >
                    <li
                        v-for="(option, index) in filteredOptions"
                        :key="option.value"
                        :id="`${listboxId}-option-${index}`"
                        :ref="(element) => (optionRefs[index] = element)"
                        role="option"
                        :aria-selected="String(option.value) === String(modelValue ?? '')"
                        class="flex cursor-pointer items-center justify-between gap-2 px-3.5 py-2.5 text-sm"
                        :class="[
                            index === activeIndex ? 'bg-slate-100' : 'bg-white',
                            String(option.value) === String(modelValue ?? '')
                                ? 'font-semibold text-[#355982]'
                                : 'text-slate-700',
                        ]"
                        @mouseenter="activeIndex = index"
                        @mousedown.prevent
                        @click="choose(option)"
                    >
                        <span class="truncate">{{ option.label }}</span>
                        <svg
                            v-if="String(option.value) === String(modelValue ?? '')"
                            class="h-4 w-4 shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </li>

                    <li v-if="filteredOptions.length === 0" class="px-3.5 py-6 text-center text-sm text-slate-500">
                        {{ emptyText }}
                    </li>
                </ul>
            </div>
        </Transition>
    </div>
</template>
