<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">
                    {{ isEdit ? 'Cập nhật tài khoản' : 'Thêm mới tài khoản' }}
                </h1>
                <p class="base-page-subtitle">
                    {{ isEdit ? `Chỉnh sửa thông tin tài khoản ${form.username}` : 'Tạo tài khoản mới và gán vai trò phân quyền' }}
                </p>
            </div>
            <div class="d-flex align-center ga-2">
                <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" :to="{ name: 'users' }">Hủy</v-btn>
                <v-btn color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="submit">
                    {{ isEdit ? 'Lưu thay đổi' : 'Tạo tài khoản' }}
                </v-btn>
            </div>
        </div>

        <v-card rounded="lg" elevation="1" class="pa-6">
            <v-form ref="formRef" @submit.prevent="submit">
                <!-- Khối Upload Avatar -->
                <div class="d-flex flex-wrap align-center ga-5 pb-5 mb-5 border-b">
                    <v-avatar size="88" color="primary" variant="tonal" class="border">
                        <v-img v-if="displayAvatarUrl" :src="displayAvatarUrl" cover />
                        <span v-else class="text-h5 font-weight-bold text-primary">
                            {{ initials }}
                        </span>
                    </v-avatar>
                    <div>
                        <div class="text-subtitle-2 font-weight-bold mb-1">Ảnh đại diện (Avatar)</div>
                        <div class="text-caption text-medium-emphasis mb-3">
                            Hỗ trợ JPG, PNG, WEBP. Ảnh sẽ được tải lên khi bạn bấm lưu.
                        </div>
                        <div class="d-flex ga-2">
                            <v-btn
                                size="small"
                                color="primary"
                                variant="tonal"
                                prepend-icon="mdi-camera-outline"
                                @click="avatarInput?.click()"
                            >
                                Chọn ảnh đại diện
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

                <!-- Form 2 cột cân đối, label & input cùng 1 hàng -->
                <v-row class="app-form-grid">
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">Username <span class="required-star">*</span></label>
                            <v-text-field
                                v-model="form.username"
                                placeholder="Nhập tên đăng nhập"
                                :disabled="isEdit"
                                :rules="[(v) => Boolean(v) || 'Vui lòng nhập username']"
                                variant="outlined"
                                density="comfortable"
                                hide-details="auto"
                            />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">Họ tên <span class="required-star">*</span></label>
                            <v-text-field
                                v-model="form.name"
                                placeholder="Nhập họ và tên"
                                :rules="[(v) => Boolean(v) || 'Vui lòng nhập họ tên']"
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
                                v-model="form.email"
                                placeholder="example@domain.gov.vn"
                                type="email"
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
                                v-model="form.phone"
                                placeholder="Nhập số điện thoại"
                                variant="outlined"
                                density="comfortable"
                                hide-details="auto"
                            />
                        </div>
                    </v-col>
                    <DonViHanhChinhSelect
                        v-model:province-code="form.province_code"
                        v-model:ward-code="form.ward_code"
                    />
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">
                                {{ isEdit ? 'Mật khẩu mới' : 'Mật khẩu' }}
                                <span v-if="!isEdit" class="required-star">*</span>
                            </label>
                            <v-text-field
                                v-model="form.password"
                                :placeholder="isEdit ? 'Bỏ trống nếu không đổi' : 'Tối thiểu 8 ký tự'"
                                :rules="isEdit ? [] : [(v) => (v && v.length >= 8) || 'Mật khẩu tối thiểu 8 ký tự']"
                                type="password"
                                variant="outlined"
                                density="comfortable"
                                hide-details="auto"
                            />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">Vai trò</label>
                            <v-select
                                v-model="form.role_ids"
                                :items="roles"
                                item-title="name"
                                item-value="id"
                                placeholder="Chọn vai trò"
                                multiple
                                chips
                                variant="outlined"
                                density="comfortable"
                                hide-details="auto"
                            />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <v-switch v-model="form.is_active" label="Kích hoạt tài khoản" color="success" hide-details />
                    </v-col>
                </v-row>
            </v-form>
        </v-card>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/plugins/axios';
import { showRequestError, showSuccess } from '@/utils/swal';
import DonViHanhChinhSelect from '@/components/common/DonViHanhChinhSelect.vue';

const route = useRoute();
const router = useRouter();
const isEdit = computed(() => Boolean(route.params.id));

const formRef = ref(null);
const avatarInput = ref(null);
const roles = ref([]);
const saving = ref(false);
const pendingAvatarFile = ref(null);
const avatarPreviewUrl = ref(null);

const form = reactive({
    username: '',
    name: '',
    email: '',
    phone: '',
    province_code: null,
    ward_code: null,
    avatar_url: null,
    password: '',
    is_active: true,
    must_change_password: false,
    role_ids: [],
});

const displayAvatarUrl = computed(() => avatarPreviewUrl.value || form.avatar_url);

const initials = computed(() => {
    const src = (form.name || form.username || 'U').trim();
    return src.slice(0, 2).toUpperCase();
});

function revokePreview() {
    if (avatarPreviewUrl.value) {
        URL.revokeObjectURL(avatarPreviewUrl.value);
        avatarPreviewUrl.value = null;
    }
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
    form.avatar_url = null;
}

async function uploadPendingAvatar() {
    if (!pendingAvatarFile.value) return form.avatar_url;
    const fd = new FormData();
    fd.append('image', pendingAvatarFile.value);
    const { data } = await api.post('/uploads/image', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.url || data.data?.url || data.data?.path || null;
}

async function loadInitial() {
    try {
        const tasks = [api.get('/roles').catch(() => ({ data: { data: [] } }))];
        if (isEdit.value) {
            tasks.push(api.get(`/users/${route.params.id}`));
        }
        const [rolesRes, userRes] = await Promise.all(tasks);
        roles.value = rolesRes.data.data || [];

        if (userRes?.data?.data) {
            const u = userRes.data.data;
            Object.assign(form, {
                username: u.username || '',
                name: u.name || '',
                email: u.email || '',
                phone: u.phone || '',
                province_code: u.province_code || null,
                ward_code: u.ward_code || null,
                avatar_url: u.avatar_url || null,
                password: '',
                is_active: Boolean(u.is_active),
                must_change_password: Boolean(u.must_change_password),
                role_ids: (u.roles || []).map((r) => r.id),
            });
        }
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải thông tin tài khoản.');
    }
}

async function submit() {
    if (formRef.value) {
        const { valid } = await formRef.value.validate();
        if (!valid) return;
    }
    saving.value = true;
    try {
        if (pendingAvatarFile.value) {
            form.avatar_url = await uploadPendingAvatar();
            pendingAvatarFile.value = null;
            revokePreview();
        }

        if (isEdit.value) {
            await api.put(`/users/${route.params.id}`, form);
            await showSuccess('Thành công', 'Cập nhật tài khoản thành công.');
        } else {
            await api.post('/users', form);
            await showSuccess('Thành công', 'Tạo tài khoản thành công.');
        }
        router.push({ name: 'users' });
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Không thể lưu thông tin tài khoản.');
    } finally {
        saving.value = false;
    }
}

onMounted(loadInitial);
onBeforeUnmount(revokePreview);
</script>
