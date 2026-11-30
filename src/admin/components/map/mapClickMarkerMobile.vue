<template>
    <mapClickMarkerComponent v-bind="$attrs" :height="height" />
</template>

<script setup>
import mapClickMarkerComponent from './mapClickMarkerComponent.vue';

defineProps({
    height: { type: String, default: '300px' },
});
</script>
