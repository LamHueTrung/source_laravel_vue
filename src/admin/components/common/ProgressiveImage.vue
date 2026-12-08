<template>
    <div class="progressive-img-wrap" :style="wrapStyle">
        <img
            v-if="thumb && !loaded"
            :src="thumb"
            :alt="alt"
            class="progressive-img-thumb"
            :style="{ objectFit: fit }"
            aria-hidden="true"
        />
        <div v-else-if="!loaded" class="progressive-img-skeleton" />
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            loading="lazy"
            decoding="async"
            class="progressive-img-main"
            :class="{ 'is-loaded': loaded }"
            :style="{ objectFit: fit }"
            @load="loaded = true"
            @error="loaded = true"
        />
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    src: { type: String, default: '' },
    thumb: { type: String, default: '' },
    alt: { type: String, default: '' },
    fit: { type: String, default: 'cover' },
    height: { type: [String, Number], default: '100%' },
    width: { type: [String, Number], default: '100%' },
    rounded: { type: String, default: '0px' },
});

const loaded = ref(false);

watch(
    () => props.src,
    () => {
        loaded.value = false;
    }
);

const wrapStyle = computed(() => ({
    width: typeof props.width === 'number' ? `${props.width}px` : props.width,
    height: typeof props.height === 'number' ? `${props.height}px` : props.height,
    borderRadius: props.rounded,
}));
</script>

<style scoped>
.progressive-img-wrap {
    position: relative;
    overflow: hidden;
    background: #e2e8f0;
    display: block;
}

.progressive-img-thumb {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    filter: blur(10px);
    transform: scale(1.08);
    pointer-events: none;
}

.progressive-img-skeleton {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
    background-size: 200% 100%;
    animation: progressive-shimmer 1.2s infinite linear;
}

.progressive-img-main {
    position: relative;
    width: 100%;
    height: 100%;
    display: block;
    opacity: 0;
    transition: opacity 0.25s ease-out;
}

.progressive-img-main.is-loaded {
    opacity: 1;
}

@keyframes progressive-shimmer {
    0% {
        background-position: 200% 0;
    }
    100% {
        background-position: -200% 0;
    }
}
</style>
