<template>
    <div class="scroll-wheel-col">
        <div v-if="label" class="text-caption text-center text-medium-emphasis mb-1">{{ label }}</div>
        <div ref="listRef" class="wheel-list">
            <div
                v-for="item in items"
                :key="item"
                class="wheel-item"
                :class="{ 'is-active': item === modelValue }"
                @click="emit('update:modelValue', item)"
            >
                {{ String(item).padStart(2, '0') }}
            </div>
        </div>
    </div>
</template>

<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    modelValue: { type: [Number, String], default: 0 },
    label: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const listRef = ref(null);

function scrollToActive() {
    nextTick(() => {
        const active = listRef.value?.querySelector('.is-active');
        if (active) {
            active.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });
}

watch(() => props.modelValue, scrollToActive);
onMounted(scrollToActive);
</script>

<style scoped>
.wheel-list {
    max-height: 180px;
    overflow-y: auto;
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 8px;
    padding: 4px;
}
.wheel-item {
    text-align: center;
    padding: 6px 10px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: background-color 0.15s ease;
}
.wheel-item:hover {
    background: rgba(21, 128, 61, 0.08);
}
.wheel-item.is-active {
    background: #15803d;
    color: #fff;
    font-weight: 600;
}
</style>
