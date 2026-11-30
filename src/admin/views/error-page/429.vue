<template>
    <StatusPageLayout
        code="429"
        title="Quá nhiều yêu cầu"
        description="Hệ thống đang tạm giới hạn tần suất gửi yêu cầu từ thiết bị của bạn để đảm bảo an toàn. Vui lòng thử lại sau ít phút."
        icon="mdi-timer-sand"
        accent-color="warning"
    />
</template>

<script setup>
import StatusPageLayout from './StatusPageLayout.vue';
</script>
