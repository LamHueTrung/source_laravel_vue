<template>
    <StatusPageLayout
        code="403"
        title="Không có quyền truy cập"
        description="Tài khoản của bạn chưa được cấp quyền truy cập chức năng này. Vui lòng liên hệ quản trị viên để được hỗ trợ."
        icon="mdi-shield-lock-outline"
        accent-color="error"
    />
</template>

<script setup>
import StatusPageLayout from './StatusPageLayout.vue';
</script>
