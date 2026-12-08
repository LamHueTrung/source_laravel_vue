<template>
    <div class="media-gallery-input">
        <div class="d-flex align-center justify-space-between mb-2">
            <div class="text-body-2 font-weight-medium">
                {{ label }}
                <span class="text-caption text-medium-emphasis">({{ images.length }}/{{ maxFiles }} ảnh)</span>
            </div>
            <v-btn
                v-if="images.length < maxFiles"
                size="small"
                variant="tonal"
                color="primary"
                prepend-icon="mdi-image-plus-outline"
                :loading="uploading"
                :disabled="disabled"
                @click="triggerPick"
            >
                Tải ảnh lên
            </v-btn>
        </div>

        <input
            ref="fileInputRef"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            class="d-none"
            @change="handleFileChange"
        />

        <div v-if="images.length > 0" class="gallery-grid">
            <div v-for="(img, idx) in images" :key="img.uuid || img.url || idx" class="gallery-thumb">
                <ProgressiveImage
                    :src="img.url"
                    :thumb="img.thumb || ''"
                    :alt="img.name || 'image'"
                    fit="cover"
                />
                <v-chip
                    v-if="idx === 0"
                    size="x-small"
                    color="primary"
                    variant="flat"
                    class="gallery-cover-badge"
                >
                    Ảnh đại diện
                </v-chip>
                <v-btn
                    v-if="!disabled"
                    icon="mdi-close"
                    size="x-small"
                    color="error"
                    variant="flat"
                    class="gallery-remove-btn"
                    title="Xóa ảnh"
                    @click="removeImage(idx)"
                />
            </div>
        </div>

        <div v-else class="gallery-empty text-caption text-medium-emphasis">
            Chưa có hình ảnh nào. Hỗ trợ JPG, PNG, WebP (tối đa {{ maxFiles }} ảnh, ảnh đầu tiên làm ảnh đại diện trên bản đồ).
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api from '@/plugins/axios';
import ProgressiveImage from '@/components/common/ProgressiveImage.vue';
import { showRequestError, showWarning } from '@/utils/swal';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    label: { type: String, default: 'Hình ảnh' },
    maxFiles: { type: Number, default: 5 },
    moduleCode: { type: String, default: 'general' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const fileInputRef = ref(null);
const uploading = ref(false);

const images = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : []));

function triggerPick() {
    fileInputRef.value?.click();
}

function generateLqipThumb(file, maxWidth = 32) {
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onerror = () => resolve('');
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => resolve('');
            img.onload = () => {
                try {
                    const ratio = img.width > 0 ? Math.min(1, maxWidth / img.width) : 1;
                    const w = Math.max(1, Math.round(img.width * ratio));
                    const h = Math.max(1, Math.round(img.height * ratio));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return resolve('');
                    ctx.drawImage(img, 0, 0, w, h);
                    const dataUrl = canvas.toDataURL('image/jpeg', 0.55);
                    resolve(dataUrl.length <= 4500 ? dataUrl : '');
                } catch {
                    resolve('');
                }
            };
            img.src = String(reader.result || '');
        };
        reader.readAsDataURL(file);
    });
}

async function handleFileChange(event) {
    const picked = Array.from(event.target?.files || []);
    if (event.target) event.target.value = '';
    if (!picked.length) return;

    const remaining = props.maxFiles - images.value.length;
    if (remaining <= 0) {
        showWarning('Giới hạn hình ảnh', `Chỉ được tải tối đa ${props.maxFiles} ảnh.`);
        return;
    }

    const toUpload = picked.slice(0, remaining);
    if (picked.length > remaining) {
        showWarning('Giới hạn hình ảnh', `Chỉ tải lên ${remaining} ảnh đầu tiên (tối đa ${props.maxFiles} ảnh).`);
    }

    uploading.value = true;
    const nextList = [...images.value];

    try {
        for (const file of toUpload) {
            const thumb = await generateLqipThumb(file);

            // 1. Xin Presigned PUT URL
            const { data: presignRes } = await api.post('/media/presign', {
                original_name: file.name,
                mime_type: file.type || 'image/jpeg',
                size_bytes: file.size,
                category: 'image',
                visibility: 'public',
            });

            const presigned = presignRes?.data;
            if (!presigned?.upload_url || !presigned?.temp_key) {
                throw new Error('Không nhận được đường dẫn tải lên hợp lệ.');
            }

            // 2. PUT binary trực tiếp lên Storage (Local signed URL khi dev / Supabase S3 khi prod)
            const putResp = await fetch(presigned.upload_url, {
                method: 'PUT',
                headers: presigned.headers || { 'Content-Type': file.type || 'image/jpeg' },
                body: file,
            });
            if (!putResp.ok) {
                throw new Error(`Tải ảnh "${file.name}" lên kho lưu trữ thất bại (${putResp.status}).`);
            }

            // 3. Confirm move từ temp/ -> uploads/ và lưu MediaFile
            const { data: confirmRes } = await api.post('/media/confirm', {
                temp_key: presigned.temp_key,
                original_name: file.name,
                category: 'image',
                visibility: 'public',
                module_code: props.moduleCode,
            });

            const saved = confirmRes?.data;
            if (saved?.uuid && saved?.url) {
                nextList.push({
                    uuid: saved.uuid,
                    url: saved.url,
                    thumb: thumb || undefined,
                    name: saved.original_name || file.name,
                });
            }
        }

        emit('update:modelValue', nextList);
    } catch (e) {
        showRequestError(e, 'Tải ảnh thất bại', e?.message || 'Không thể tải ảnh lên.');
    } finally {
        uploading.value = false;
    }
}

async function removeImage(index) {
    const target = images.value[index];
    const nextList = images.value.filter((_, i) => i !== index);
    emit('update:modelValue', nextList);

    if (target?.uuid) {
        try {
            await api.delete(`/media/${target.uuid}`);
        } catch {
            // Bỏ qua nếu file đã bị xóa trước đó
        }
    }
}
</script>

<style scoped>
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(104px, 1fr));
    gap: 10px;
}

.gallery-thumb {
    position: relative;
    aspect-ratio: 4 / 3;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid rgba(0, 0, 0, 0.12);
    background: #f5f7fa;
}

.gallery-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.gallery-cover-badge {
    position: absolute;
    left: 4px;
    bottom: 4px;
    font-size: 10px !important;
}

.gallery-remove-btn {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 22px !important;
    height: 22px !important;
}

.gallery-empty {
    border: 1px dashed rgba(0, 0, 0, 0.2);
    border-radius: 8px;
    padding: 12px;
    text-align: center;
    background: rgba(0, 0, 0, 0.015);
}
</style>
