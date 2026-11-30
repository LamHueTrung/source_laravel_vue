<template>
    <v-dialog :model-value="modelValue" max-width="920" @update:model-value="emit('update:modelValue', $event)">
        <v-card class="bg-black">
            <v-toolbar density="compact" color="transparent">
                <v-toolbar-title class="text-white text-body-2">{{ title }}</v-toolbar-title>
                <v-spacer />
                <v-btn icon="mdi-close" color="white" @click="emit('update:modelValue', false)" />
            </v-toolbar>
            <div class="d-flex justify-center align-center pa-4">
                <v-img :src="src" max-height="75vh" contain />
            </div>
        </v-card>
    </v-dialog>
</template>

<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    src: { type: String, default: '' },
    title: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
</script>
