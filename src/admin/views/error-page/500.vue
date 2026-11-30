<template>
    <StatusPageLayout
        code="500"
        title="Lỗi hệ thống"
        description="Máy chủ gặp sự cố ngoài ý muốn trong quá trình xử lý yêu cầu. Vui lòng thử lại sau hoặc báo cho quản trị viên."
        icon="mdi-server-network-off"
        accent-color="error"
    />
</template>

<script setup>
import StatusPageLayout from './StatusPageLayout.vue';
</script>
