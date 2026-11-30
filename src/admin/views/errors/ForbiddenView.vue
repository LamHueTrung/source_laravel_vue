<template>
    <v-container class="fill-height justify-center">
        <v-card max-width="460" rounded="lg" elevation="2" class="pa-8 text-center">
            <v-avatar color="error" variant="tonal" size="72" class="mb-4">
                <v-icon icon="mdi-shield-lock-outline" size="40" />
            </v-avatar>
            <h1 class="text-h5 font-weight-bold mb-2">403 — Không có quyền truy cập</h1>
            <p class="text-body-2 text-medium-emphasis mb-6">
                Tài khoản của bạn chưa được cấp quyền truy cập chức năng này. Vui lòng liên hệ quản trị viên nếu cần hỗ trợ.
            </p>
            <div class="d-flex justify-center ga-3">
                <v-btn variant="outlined" prepend-icon="mdi-arrow-left" @click="router.back()">
                    Quay lại
                </v-btn>
                <v-btn color="primary" prepend-icon="mdi-home-outline" :to="auth.defaultRoute || '/'">
                    Về trang chủ
                </v-btn>
            </div>
        </v-card>
    </v-container>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const auth = useAuthStore();
</script>
