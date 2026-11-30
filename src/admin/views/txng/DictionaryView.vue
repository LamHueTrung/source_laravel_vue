<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4 flex-wrap ga-2">
            <div>
                <div class="text-h6 font-weight-bold">Từ điển Danh mục chuẩn (Lookup Dictionaries)</div>
                <div class="text-caption text-medium-emphasis">Ánh xạ giá trị tự do từ nguồn sang mã chuẩn của Bộ (Cây trồng, Giống, Chứng nhận, Công việc...)</div>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="dialog = true">Thêm mục từ điển</v-btn>
        </div>

        <v-card class="pa-4" style="border-color: #D1E7D8;">
            <v-row dense class="mb-3">
                <v-col cols="12" sm="4">
                    <v-select v-model="filterCategory" :items="categories" clearable label="Lọc theo nhóm danh mục" @update:model-value="load" />
                </v-col>
                <v-col cols="12" sm="5">
                    <v-text-field v-model="search" label="Tìm giá trị nguồn / mã chuẩn..." prepend-inner-icon="mdi-magnify" @keyup.enter="load" />
                </v-col>
                <v-col cols="12" sm="3" class="d-flex align-center">
                    <v-btn color="primary" variant="tonal" block @click="load">Lọc</v-btn>
                </v-col>
            </v-row>

            <v-table density="comfortable">
                <thead>
                    <tr class="bg-surface-variant">
                        <th>Nhóm</th>
                        <th>Giá trị nguồn</th>
                        <th>Mã chuẩn đích</th>
                        <th>Tên chuẩn đích</th>
                        <th>Trạng thái</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in items" :key="item.id">
                        <td><v-chip size="x-small" color="primary" variant="tonal">{{ item.category }}</v-chip></td>
                        <td>{{ item.source_value }}</td>
                        <td style="font-family: 'Fira Code', monospace;">{{ item.target_code || '—' }}</td>
                        <td class="font-weight-medium">{{ item.target_name }}</td>
                        <td><v-chip size="x-small" color="success" variant="tonal">{{ item.status }}</v-chip></td>
                        <td class="text-right">
                            <v-btn icon="mdi-delete-outline" size="small" variant="text" color="error" @click="remove(item)" />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialog" max-width="520">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-4">Thêm / Cập nhật mục Từ điển</div>
                <v-row dense>
                    <v-col cols="12"><v-select v-model="form.category" :items="categories" label="Nhóm danh mục *" /></v-col>
                    <v-col cols="12"><v-text-field v-model="form.source_value" label="Giá trị từ nguồn *" /></v-col>
                    <v-col cols="12" sm="5"><v-text-field v-model="form.target_code" label="Mã chuẩn (nếu có)" /></v-col>
                    <v-col cols="12" sm="7"><v-text-field v-model="form.target_name" label="Tên chuẩn đích *" /></v-col>
                </v-row>
                <div class="d-flex justify-end ga-2 mt-4">
                    <v-btn variant="text" @click="dialog = false">Hủy</v-btn>
                    <v-btn color="primary" @click="save">Lưu</v-btn>
                </div>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { txngService } from '@/services/txng.service';

const categories = ['LOAI_CAY', 'GIONG', 'CONG_VIEC', 'CHUNG_NHAN', 'QUOC_GIA', 'LOAI_DAT'];
const items = ref([]);
const filterCategory = ref(null);
const search = ref('');
const dialog = ref(false);
const form = ref({ category: 'LOAI_CAY', source_value: '', target_code: '', target_name: '', status: 'approved' });

async function load() {
    const { data } = await txngService.listDictionaries({ category: filterCategory.value, search: search.value });
    items.value = data.data || [];
}

async function save() {
    await txngService.saveDictionary(form.value);
    dialog.value = false;
    form.value = { category: 'LOAI_CAY', source_value: '', target_code: '', target_name: '', status: 'approved' };
    await load();
}

async function remove(item) {
    await txngService.deleteDictionary(item.id);
    await load();
}

onMounted(load);
</script>
