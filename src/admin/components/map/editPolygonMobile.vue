<template>
    <editPolygon v-bind="$attrs" :height="height" />
</template>

<script setup>
import editPolygon from './editPolygon.vue';

defineProps({
    height: { type: String, default: '320px' },
});
</script>
