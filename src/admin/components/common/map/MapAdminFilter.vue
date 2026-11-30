<template>
    <div class="map-admin-filter">
        <v-autocomplete
            :model-value="selectedCode"
            :items="units"
            item-title="ProvinceName"
            item-value="ProvinceCode"
            :loading="loading"
            placeholder="Chọn phường / xã để định vị..."
            prepend-inner-icon="mdi-map-marker-radius-outline"
            density="compact"
            variant="solo"
            bg-color="white"
            hide-details
            clearable
            rounded="lg"
            @update:model-value="$emit('update:selectedCode', $event); $emit('change', $event)"
        />
    </div>
</template>

<script>
export default {
    name: 'MapAdminFilter',
    props: {
        units: {
            type: Array,
            default: () => [],
        },
        selectedCode: {
            type: [String, Number],
            default: null,
        },
        loading: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['update:selectedCode', 'change'],
};
</script>

<style scoped>
.map-admin-filter {
    position: absolute;
    top: 12px;
    right: 60px;
    z-index: 21;
    width: 280px;
    max-width: calc(100% - 80px);
}
</style>
