<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">Thông tin cá nhân</h1>
                <p class="base-page-subtitle">
                    Cập nhật ảnh đại diện, thông tin liên hệ và bảo mật mật khẩu tài khoản của bạn
                </p>
            </div>
        </div>

        <v-card rounded="lg" elevation="1">
            <v-tabs v-model="activeTab" color="primary" class="border-b px-4">
                <v-tab value="info" prepend-icon="mdi-account-outline">Hồ sơ cá nhân</v-tab>
                <v-tab value="password" prepend-icon="mdi-lock-reset">Đổi mật khẩu</v-tab>
                <v-tab value="twofa" prepend-icon="mdi-two-factor-authentication">Xác thực 2 lớp (2FA)</v-tab>
            </v-tabs>

            <v-window v-model="activeTab">
                <!-- Tab 1: Hồ sơ cá nhân -->
                <v-window-item value="info">
                    <div class="pa-6">
                        <div class="d-flex flex-wrap align-center ga-5 pb-5 mb-5 border-b">
                            <v-avatar size="92" color="primary" variant="tonal" class="border">
                                <v-img v-if="displayAvatarUrl" :src="displayAvatarUrl" cover />
                                <span v-else class="text-h5 font-weight-bold text-primary">{{ initials }}</span>
                            </v-avatar>
                            <div>
                                <div class="text-subtitle-1 font-weight-bold">{{ auth.user?.name || auth.user?.username }}</div>
                                <div class="text-caption text-medium-emphasis mb-3">
                                    @{{ auth.user?.username }}
                                    <template v-if="roleNames"> · {{ roleNames }}</template>
                                </div>
                                <div class="d-flex ga-2">
                                    <v-btn
                                        size="small"
                                        color="primary"
                                        variant="tonal"
                                        prepend-icon="mdi-camera-outline"
                                        @click="avatarInput?.click()"
                                    >
                                        Đổi ảnh đại diện
                                    </v-btn>
                                    <v-btn
                                        v-if="displayAvatarUrl"
                                        size="small"
                                        color="error"
                                        variant="text"
                                        prepend-icon="mdi-delete-outline"
                                        @click="clearAvatar"
                                    >
                                        Xóa ảnh
                                    </v-btn>
                                    <input
                                        ref="avatarInput"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="d-none"
                                        @change="onAvatarSelected"
                                    />
                                </div>
                            </div>
                        </div>

                        <v-form ref="profileFormRef" autocomplete="off" @submit.prevent="saveProfile">
                            <v-row class="app-form-grid">
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Tên đăng nhập <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="profileForm.username"
                                            name="profile_username"
                                            autocomplete="off"
                                            placeholder="Nhập tên đăng nhập"
                                            :rules="[
                                                (v) => Boolean(v && String(v).trim()) || 'Vui lòng nhập tên đăng nhập',
                                                (v) => /^[a-zA-Z0-9_-]+$/.test(String(v || '')) || 'Chỉ gồm chữ, số, dấu gạch ngang (-) và gạch dưới (_)',
                                            ]"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Họ và tên <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="profileForm.name"
                                            name="profile_name"
                                            autocomplete="name"
                                            placeholder="Nhập họ và tên"
                                            :rules="[(v) => Boolean(v) || 'Vui lòng nhập họ và tên']"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Email <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="profileForm.email"
                                            name="profile_email"
                                            type="email"
                                            autocomplete="off"
                                            placeholder="Nhập email"
                                            :rules="[(v) => Boolean(v) || 'Vui lòng nhập email']"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Số điện thoại</label>
                                        <v-text-field
                                            v-model="profileForm.phone"
                                            placeholder="Nhập số điện thoại"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Ngôn ngữ</label>
                                        <v-select
                                            v-model="profileForm.locale"
                                            :items="[
                                                { title: 'Tiếng Việt', value: 'vi' },
                                                { title: 'English', value: 'en' },
                                            ]"
                                            item-title="title"
                                            item-value="value"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                        />
                                    </div>
                                </v-col>
                            </v-row>

                            <div class="d-flex justify-end mt-5">
                                <v-btn type="submit" color="primary" :loading="savingProfile" prepend-icon="mdi-content-save-outline">
                                    Lưu thông tin cá nhân
                                </v-btn>
                            </div>
                        </v-form>
                    </div>
                </v-window-item>

                <!-- Tab 2: Đổi mật khẩu -->
                <v-window-item value="password">
                    <div class="pa-6">
                        <v-form ref="passwordFormRef" @submit.prevent="changePassword">
                            <v-row class="app-form-grid">
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Mật khẩu hiện tại <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="passwordForm.current_password"
                                            :type="showCurrentPassword ? 'text' : 'password'"
                                            :append-inner-icon="showCurrentPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            autocomplete="current-password"
                                            placeholder="Nhập mật khẩu hiện tại"
                                            :rules="[(v) => Boolean(v) || 'Vui lòng nhập mật khẩu hiện tại']"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                            @click:append-inner="showCurrentPassword = !showCurrentPassword"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6" />
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Mật khẩu mới <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="passwordForm.password"
                                            :type="showNewPassword ? 'text' : 'password'"
                                            :append-inner-icon="showNewPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            autocomplete="new-password"
                                            placeholder="Tối thiểu 8 ký tự, gồm chữ hoa, thường và số"
                                            :rules="[(v) => (v && v.length >= 8) || 'Mật khẩu tối thiểu 8 ký tự']"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                            @click:append-inner="showNewPassword = !showNewPassword"
                                        />
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="app-field-group">
                                        <label class="app-field-label">Xác nhận mật khẩu <span class="required-star">*</span></label>
                                        <v-text-field
                                            v-model="passwordForm.password_confirmation"
                                            :type="showConfirmPassword ? 'text' : 'password'"
                                            :append-inner-icon="showConfirmPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                                            autocomplete="new-password"
                                            placeholder="Nhập lại mật khẩu mới"
                                            :rules="[(v) => v === passwordForm.password || 'Mật khẩu xác nhận không khớp']"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                            @click:append-inner="showConfirmPassword = !showConfirmPassword"
                                        />
                                    </div>
                                </v-col>
                            </v-row>

                            <div class="d-flex justify-end mt-5">
                                <v-btn type="submit" color="primary" :loading="savingPassword" prepend-icon="mdi-lock-check-outline">
                                    Cập nhật mật khẩu
                                </v-btn>
                            </div>
                        </v-form>
                    </div>
                </v-window-item>

                <!-- Tab 3: Xác thực 2 lớp (2FA) -->
                <v-window-item value="twofa">
                    <div class="pa-6">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-4 pa-4 rounded-xl mb-5" style="background: #f4f8ff; border: 1px solid #dbe6f7;">
                            <div class="d-flex align-center ga-4">
                                <v-avatar :color="twoFa.enabled ? 'success' : 'warning'" variant="tonal" size="52" rounded="lg">
                                    <v-icon :icon="twoFa.enabled ? 'mdi-shield-check' : 'mdi-shield-alert-outline'" size="28" />
                                </v-avatar>
                                <div>
                                    <div class="d-flex align-center ga-2">
                                        <span class="text-subtitle-1 font-weight-bold">Xác thực 2 lớp (TOTP Authenticator)</span>
                                        <v-chip size="x-small" :color="twoFa.enabled ? 'success' : 'warning'" variant="tonal">
                                            {{ twoFa.enabled ? 'Đang bật' : 'Chưa kích hoạt' }}
                                        </v-chip>
                                    </div>
                                    <div class="text-caption text-medium-emphasis mt-1">
                                        Bảo vệ tài khoản bằng mã xác thực 6 số từ Google Authenticator / Microsoft Authenticator.
                                    </div>
                                </div>
                            </div>
                            <v-btn
                                v-if="!twoFa.enabled && !twoFa.setupSecret"
                                color="primary"
                                prepend-icon="mdi-shield-plus-outline"
                                :loading="twoFa.loading"
                                @click="startTwoFaSetup"
                            >
                                Thiết lập 2FA
                            </v-btn>
                            <v-btn
                                v-if="twoFa.enabled"
                                color="error"
                                variant="tonal"
                                prepend-icon="mdi-shield-off-outline"
                                :loading="twoFa.loading"
                                @click="disableTwoFa"
                            >
                                Tắt 2FA
                            </v-btn>
                        </div>

                        <!-- Khối thiết lập 2FA -->
                        <div v-if="!twoFa.enabled && twoFa.setupSecret" class="pa-5 rounded-xl border">
                            <v-row>
                                <v-col cols="12" md="6">
                                    <div class="text-subtitle-2 font-weight-bold mb-2">Bước 1: Nhập khóa bí mật vào ứng dụng Authenticator</div>
                                    <p class="text-caption text-medium-emphasis mb-3">
                                        Mở Google Authenticator hoặc Microsoft Authenticator, chọn thêm tài khoản bằng khóa thiết lập và dán mã bên dưới:
                                    </p>
                                    <div class="d-flex align-center ga-2 pa-3 rounded-lg" style="background: #f8fbff; border: 1px dashed #93c5fd;">
                                        <code class="text-body-2 font-weight-bold flex-grow-1">{{ twoFa.setupSecret }}</code>
                                        <v-btn size="x-small" color="primary" variant="tonal" prepend-icon="mdi-content-copy" @click="copyText(twoFa.setupSecret)">
                                            Sao chép
                                        </v-btn>
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="text-subtitle-2 font-weight-bold mb-2">Bước 2: Nhập mã OTP 6 số để xác nhận</div>
                                    <v-otp-input v-model="twoFa.otpCode" :length="6" variant="outlined" class="mb-3" />
                                    <div class="d-flex justify-end ga-2">
                                        <v-btn variant="tonal" color="secondary" @click="twoFa.setupSecret = ''">Hủy</v-btn>
                                        <v-btn
                                            color="primary"
                                            :loading="twoFa.loading"
                                            :disabled="twoFa.otpCode.length < 6"
                                            prepend-icon="mdi-check"
                                            @click="enableTwoFa"
                                        >
                                            Kích hoạt 2FA
                                        </v-btn>
                                    </div>
                                </v-col>
                            </v-row>
                        </div>

                        <!-- Hiển thị Recovery Codes sau khi kích hoạt -->
                        <div v-if="twoFa.recoveryCodes.length > 0" class="pa-5 rounded-xl mt-4" style="background: #fffbeb; border: 1px solid #fde68a;">
                            <div class="d-flex align-center justify-space-between mb-2">
                                <div class="text-subtitle-2 font-weight-bold text-warning-darken-2">
                                    Mã khôi phục dự phòng (Recovery Codes)
                                </div>
                                <v-btn size="x-small" color="warning" variant="tonal" prepend-icon="mdi-content-copy" @click="copyText(twoFa.recoveryCodes.join('\n'))">
                                    Sao chép tất cả
                                </v-btn>
                            </div>
                            <p class="text-caption text-medium-emphasis mb-3">
                                Hãy lưu lại các mã này ở nơi an toàn. Mỗi mã chỉ sử dụng được 1 lần khi bạn mất thiết bị Authenticator.
                            </p>
                            <div class="d-flex flex-wrap ga-2">
                                <v-chip v-for="code in twoFa.recoveryCodes" :key="code" size="small" variant="outlined">
                                    <code>{{ code }}</code>
                                </v-chip>
                            </div>
                        </div>
                    </div>
                </v-window-item>
            </v-window>
        </v-card>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const auth = useAuthStore();
const activeTab = ref('info');
const avatarInput = ref(null);
const profileFormRef = ref(null);
const passwordFormRef = ref(null);

const pendingAvatarFile = ref(null);
const avatarPreviewUrl = ref(null);
const savingProfile = ref(false);
const savingPassword = ref(false);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

const profileForm = reactive({
    username: '',
    name: '',
    email: '',
    phone: '',
    avatar_url: null,
    locale: 'vi',
});

const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const twoFa = reactive({
    enabled: false,
    loading: false,
    setupSecret: '',
    otpauthUrl: '',
    otpCode: '',
    recoveryCodes: [],
});

async function loadTwoFaStatus() {
    try {
        const { data } = await api.get('/auth/2fa/status');
        twoFa.enabled = Boolean(data?.data?.enabled ?? data?.enabled ?? auth.user?.two_factor_enabled);
    } catch {
        twoFa.enabled = Boolean(auth.user?.two_factor_enabled);
    }
}

async function startTwoFaSetup() {
    twoFa.loading = true;
    try {
        const { data } = await api.post('/auth/2fa/setup');
        const payload = data?.data || data;
        twoFa.setupSecret = payload.secret || '';
        twoFa.otpauthUrl = payload.otpauth_url || '';
        twoFa.otpCode = '';
    } catch (e) {
        showRequestError(e, 'Thiết lập 2FA thất bại', 'Không thể khởi tạo khóa 2FA.');
    } finally {
        twoFa.loading = false;
    }
}

async function enableTwoFa() {
    twoFa.loading = true;
    try {
        const { data } = await api.post('/auth/2fa/enable', { code: twoFa.otpCode });
        const payload = data?.data || data;
        twoFa.enabled = true;
        twoFa.setupSecret = '';
        twoFa.otpCode = '';
        twoFa.recoveryCodes = payload.recovery_codes || [];
        await auth.fetchMe();
        await showSuccess('Thành công', 'Đã kích hoạt xác thực 2 lớp (2FA) thành công.');
    } catch (e) {
        showRequestError(e, 'Kích hoạt 2FA thất bại', 'Mã OTP không chính xác hoặc đã hết hạn.');
    } finally {
        twoFa.loading = false;
    }
}

async function disableTwoFa() {
    const res = await modal({
        icon: 'warning',
        title: 'Tắt xác thực 2 lớp (2FA)',
        text: 'Bạn có chắc chắn muốn tắt bảo mật 2 lớp cho tài khoản này?',
        showCancelButton: true,
    });
    if (!res.isConfirmed) return;

    twoFa.loading = true;
    try {
        await api.post('/auth/2fa/disable');
        twoFa.enabled = false;
        twoFa.recoveryCodes = [];
        await auth.fetchMe();
        await showSuccess('Thành công', 'Đã tắt xác thực 2 lớp.');
    } catch (e) {
        showRequestError(e, 'Thất bại', 'Không thể tắt 2FA.');
    } finally {
        twoFa.loading = false;
    }
}

async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
        await showSuccess('Đã sao chép', 'Đã sao chép vào bộ nhớ tạm.');
    } catch {
        // Ignore clipboard permission errors
    }
}

const displayAvatarUrl = computed(() => avatarPreviewUrl.value || profileForm.avatar_url);

const initials = computed(() => {
    const src = (profileForm.name || auth.user?.username || 'U').trim();
    return src.slice(0, 2).toUpperCase();
});

const roleNames = computed(() => (auth.user?.roles || []).map((r) => r.name).join(', '));

function revokePreview() {
    if (avatarPreviewUrl.value) {
        URL.revokeObjectURL(avatarPreviewUrl.value);
        avatarPreviewUrl.value = null;
    }
}

function syncFromStore() {
    const u = auth.user || {};
    Object.assign(profileForm, {
        username: u.username || '',
        name: u.name || '',
        email: u.email || '',
        phone: u.phone || '',
        avatar_url: u.avatar_url || null,
        locale: u.locale || 'vi',
    });
}

function onAvatarSelected(evt) {
    const file = evt.target.files?.[0];
    if (!file) return;
    revokePreview();
    pendingAvatarFile.value = file;
    avatarPreviewUrl.value = URL.createObjectURL(file);
    evt.target.value = '';
}

function clearAvatar() {
    revokePreview();
    pendingAvatarFile.value = null;
    profileForm.avatar_url = null;
}

async function uploadPendingAvatar() {
    if (!pendingAvatarFile.value) return profileForm.avatar_url;
    const fd = new FormData();
    fd.append('image', pendingAvatarFile.value);
    const { data } = await api.post('/uploads/image', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.url || data.data?.url || data.data?.path || null;
}

async function saveProfile() {
    if (profileFormRef.value) {
        const { valid } = await profileFormRef.value.validate();
        if (!valid) return;
    }
    savingProfile.value = true;
    try {
        if (pendingAvatarFile.value) {
            profileForm.avatar_url = await uploadPendingAvatar();
            pendingAvatarFile.value = null;
            revokePreview();
        }
        const { data } = await api.put('/auth/profile', profileForm);
        if (data?.data?.user) {
            auth.user = data.data.user;
        } else {
            await auth.fetchMe();
        }
        await showSuccess('Thành công', data.message || 'Cập nhật thông tin cá nhân thành công.');
    } catch (e) {
        showRequestError(e, 'Cập nhật thất bại', 'Không thể cập nhật thông tin cá nhân.');
    } finally {
        savingProfile.value = false;
    }
}

async function changePassword() {
    if (passwordFormRef.value) {
        const { valid } = await passwordFormRef.value.validate();
        if (!valid) return;
    }
    savingPassword.value = true;
    try {
        const { data } = await api.post('/auth/change-password', passwordForm);
        await showSuccess('Thành công', data.message || 'Đổi mật khẩu thành công.');
        Object.assign(passwordForm, { current_password: '', password: '', password_confirmation: '' });
        passwordFormRef.value?.resetValidation();
    } catch (e) {
        showRequestError(e, 'Đổi mật khẩu thất bại', 'Không thể đổi mật khẩu.');
    } finally {
        savingPassword.value = false;
    }
}

watch(() => auth.user, () => {
    syncFromStore();
}, { immediate: true });

onMounted(async () => {
    await auth.fetchMe();
    syncFromStore();
    await loadTwoFaStatus();
});
onBeforeUnmount(revokePreview);
</script>
