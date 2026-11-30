<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4">
            <div>
                <div class="text-h6 font-weight-bold">Loại thông điệp & Mẫu XML / XSD</div>
                <div class="text-caption text-medium-emphasis">Khai báo linh hoạt mã thông điệp (101, 201, 401 hoặc thủy sản/chăn nuôi), template XML và XSD kiểm chuẩn</div>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="openDialog()">Thêm mẫu thông điệp</v-btn>
        </div>

        <v-row>
            <v-col v-for="tpl in items" :key="tpl.id" cols="12" lg="6">
                <v-card class="pa-5" style="border-color: #D1E7D8;">
                    <div class="d-flex align-center justify-space-between mb-2">
                        <div class="d-flex align-center ga-2">
                            <v-chip color="primary" size="small" class="font-weight-bold">{{ tpl.type_code }}</v-chip>
                            <span class="text-subtitle-1 font-weight-bold">{{ tpl.name }}</span>
                        </div>
                        <v-chip size="x-small" variant="tonal" color="secondary">{{ tpl.domain_group }}</v-chip>
                    </div>
                    <div class="text-caption text-medium-emphasis mb-3">
                        {{ tpl.description }}
                        <span v-if="tpl.depends_on_type_code" class="ml-2 text-primary font-weight-medium">
                            (Phụ thuộc mã {{ tpl.depends_on_type_code }} đã DUYET)
                        </span>
                    </div>
                    <pre class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto mb-3" style="max-height: 160px; font-family: 'Fira Code', monospace;">{{ tpl.xml_template }}</pre>
                    <div class="d-flex ga-2">
                        <v-btn size="small" variant="tonal" color="primary" prepend-icon="mdi-pencil" @click="openDialog(tpl)">Chỉnh sửa Template / XSD</v-btn>
                        <v-btn size="small" variant="text" color="error" prepend-icon="mdi-delete" @click="remove(tpl)">Xóa</v-btn>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-dialog v-model="dialog" max-width="820">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-4">{{ editingId ? 'Chỉnh sửa Mẫu XML' : 'Thêm Mẫu thông điệp XML' }}</div>
                <v-row dense>
                    <v-col cols="12" sm="3"><v-text-field v-model="form.type_code" label="Mã loại (101, 201...) *" /></v-col>
                    <v-col cols="12" sm="5"><v-text-field v-model="form.name" label="Tên thông điệp *" /></v-col>
                    <v-col cols="12" sm="4">
                        <v-select v-model="form.domain_group" :items="['trong_trot', 'thuy_san', 'chan_nuoi', 'doanh_nghiep', 'chung']" label="Lĩnh vực" />
                    </v-col>
                    <v-col cols="12" sm="4"><v-text-field v-model="form.depends_on_type_code" label="Phụ thuộc mã (VD: 101)" /></v-col>
                    <v-col cols="12" sm="8"><v-text-field v-model="form.description" label="Mô tả nghiệp vụ" /></v-col>
                    <v-col cols="12">
                        <v-textarea
                            v-model="form.xml_template"
                            rows="10"
                            label="Mẫu XML (dùng {{ten_bien}} và {{#each ds}}...{{/each}}) *"
                            style="font-family: 'Fira Code', monospace;"
                        />
                    </v-col>
                    <v-col cols="12">
                        <v-textarea
                            v-model="form.xsd_content"
                            rows="5"
                            label="Nội dung XSD kiểm chuẩn (tùy chọn — dán từ tài liệu Cục CĐS)"
                            style="font-family: 'Fira Code', monospace;"
                        />
                    </v-col>
                </v-row>
                <div class="d-flex justify-end ga-2 mt-4">
                    <v-btn variant="text" @click="dialog = false">Hủy</v-btn>
                    <v-btn color="primary" :loading="saving" @click="save">Lưu mẫu</v-btn>
                </div>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snack.show" :color="snack.color">{{ snack.text }}</v-snackbar>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { txngService } from '@/services/txng.service';

const items = ref([]);
const dialog = ref(false);
const saving = ref(false);
const editingId = ref(null);
const snack = ref({ show: false, text: '', color: 'success' });

const defaultForm = () => ({
    type_code: '',
    name: '',
    domain_group: 'trong_trot',
    depends_on_type_code: '',
    description: '',
    xml_template: '<?xml version="1.0" encoding="UTF-8"?>\n<TDiep>\n  <DLieu>\n    <Ma>{{ma}}</Ma>\n  </DLieu>\n</TDiep>',
    xsd_content: '',
    is_active: true,
});
const form = ref(defaultForm());

async function load() {
    const { data } = await txngService.listTemplates();
    items.value = data.data || [];
}

function openDialog(tpl = null) {
    editingId.value = tpl?.id || null;
    form.value = tpl ? { ...tpl } : defaultForm();
    dialog.value = true;
}

async function save() {
    saving.value = true;
    try {
        if (editingId.value) {
            await txngService.updateTemplate(editingId.value, form.value);
        } else {
            await txngService.createTemplate(form.value);
        }
        dialog.value = false;
        snack.value = { show: true, text: 'Đã lưu mẫu thông điệp.', color: 'success' };
        await load();
    } finally {
        saving.value = false;
    }
}

async function remove(tpl) {
    await txngService.deleteTemplate(tpl.id);
    await load();
}

onMounted(load);
</script>
