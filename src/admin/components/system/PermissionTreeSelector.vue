<template>
    <div class="perm-matrix">
        <!-- Toolbar -->
        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
            <div class="d-flex flex-wrap align-center ga-2">
                <v-text-field
                    v-model="keyword"
                    placeholder="Tìm module hoặc quyền..."
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="width: 240px"
                />
                <v-btn-toggle v-model="filterMode" mandatory density="compact" variant="outlined" color="primary">
                    <v-btn value="all" size="x-small">Tất cả</v-btn>
                    <v-btn value="selected" size="x-small">Đã chọn</v-btn>
                    <v-btn value="unselected" size="x-small">Chưa chọn</v-btn>
                </v-btn-toggle>
            </div>

            <div class="d-flex align-center ga-2">
                <v-chip size="small" color="primary" variant="tonal">
                    {{ modelValue.length }} / {{ allPermissionIds.length }} quyền
                </v-chip>
                <v-btn
                    v-if="!readonly"
                    size="small"
                    variant="tonal"
                    color="primary"
                    prepend-icon="mdi-checkbox-multiple-marked-outline"
                    @click="selectAll"
                >
                    Chọn hết
                </v-btn>
                <v-btn
                    v-if="!readonly"
                    size="small"
                    variant="text"
                    color="secondary"
                    prepend-icon="mdi-checkbox-multiple-blank-outline"
                    @click="clearAll"
                >
                    Bỏ chọn
                </v-btn>
            </div>
        </div>

        <!-- Tree Matrix -->
        <div class="perm-matrix-scroll">
            <div v-if="filteredTree.length === 0" class="text-center text-medium-emphasis py-8 text-body-2">
                Không tìm thấy module hoặc quyền phù hợp.
            </div>

            <div v-for="group in filteredTree" :key="group.id" class="perm-group-card mb-3">
                <div class="perm-group-header" @click="toggleCollapse(group.id)">
                    <div class="d-flex align-center ga-2">
                        <v-icon :icon="collapsed[group.id] ? 'mdi-chevron-right' : 'mdi-chevron-down'" size="18" color="primary" />
                        <v-icon :icon="group.icon || 'mdi-folder-outline'" size="18" color="primary" />
                        <span class="text-subtitle-2 font-weight-bold">{{ group.name_vi }}</span>
                        <v-chip size="x-small" :color="countSelectedInNode(group) > 0 ? 'primary' : 'grey'" variant="tonal">
                            {{ countSelectedInNode(group) }}/{{ countTotalInNode(group) }}
                        </v-chip>
                    </div>
                    <div class="d-flex align-center ga-1" @click.stop>
                        <v-btn
                            v-if="group.route_path && !readonly"
                            :icon="defaultRoute === group.route_path ? 'mdi-star' : 'mdi-star-outline'"
                            :color="defaultRoute === group.route_path ? 'amber-darken-2' : 'grey'"
                            size="x-small"
                            variant="text"
                            title="Đặt làm trang mặc định sau đăng nhập"
                            @click="emit('update:defaultRoute', group.route_path)"
                        />
                        <v-btn
                            v-if="!readonly"
                            size="x-small"
                            variant="text"
                            color="primary"
                            @click="toggleNodeAll(group)"
                        >
                            {{ isNodeFullySelected(group) ? 'Bỏ nhóm' : 'Chọn nhóm' }}
                        </v-btn>
                    </div>
                </div>

                <div v-show="!collapsed[group.id]" class="perm-group-body">
                    <!-- Quyền trực tiếp của nhóm cha (nếu có) -->
                    <div v-if="group.permissions && group.permissions.length > 0" class="perm-row">
                        <div class="perm-row-module">
                            <v-icon :icon="group.icon || 'mdi-cube-outline'" size="16" color="secondary" />
                            <div>
                                <div class="text-body-2">{{ group.name_vi }}</div>
                                <div class="text-caption text-medium-emphasis">{{ group.code }}</div>
                            </div>
                        </div>
                        <div class="perm-row-actions">
                            <label
                                v-for="perm in group.permissions"
                                :key="perm.id"
                                class="perm-pill"
                                :class="{ 'is-checked': modelValue.includes(perm.id), 'is-readonly': readonly }"
                            >
                                <input
                                    type="checkbox"
                                    :checked="modelValue.includes(perm.id)"
                                    :disabled="readonly"
                                    @change="togglePermission(perm.id, $event.target.checked)"
                                />
                                <span>{{ perm.action_name_vi || perm.name }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Các Module con -->
                    <div v-for="child in group.children" :key="child.id" class="perm-row">
                        <div class="perm-row-module">
                            <v-icon :icon="child.icon || 'mdi-circle-small'" size="16" color="primary" />
                            <div class="min-w-0">
                                <div class="text-body-2 text-truncate">{{ child.name_vi }}</div>
                                <div class="text-caption text-medium-emphasis">{{ child.code }}</div>
                            </div>
                        </div>

                        <div class="perm-row-actions">
                            <label
                                v-for="perm in child.permissions"
                                :key="perm.id"
                                class="perm-pill"
                                :class="{ 'is-checked': modelValue.includes(perm.id), 'is-readonly': readonly }"
                            >
                                <input
                                    type="checkbox"
                                    :checked="modelValue.includes(perm.id)"
                                    :disabled="readonly"
                                    @change="togglePermission(perm.id, $event.target.checked)"
                                />
                                <span>{{ perm.action_name_vi || perm.name }}</span>
                            </label>
                        </div>

                        <div class="perm-row-tools">
                            <v-btn
                                v-if="child.route_path && !readonly"
                                :icon="defaultRoute === child.route_path ? 'mdi-star' : 'mdi-star-outline'"
                                :color="defaultRoute === child.route_path ? 'amber-darken-2' : 'grey-lighten-1'"
                                size="x-small"
                                variant="text"
                                title="Đặt làm trang mặc định sau đăng nhập"
                                @click="emit('update:defaultRoute', child.route_path)"
                            />
                            <v-btn
                                v-if="!readonly"
                                :icon="isNodeFullySelected(child) ? 'mdi-checkbox-marked' : 'mdi-checkbox-blank-outline'"
                                :color="isNodeFullySelected(child) ? 'primary' : 'grey'"
                                size="x-small"
                                variant="text"
                                :title="isNodeFullySelected(child) ? 'Bỏ chọn hàng này' : 'Chọn tất cả hàng này'"
                                @click="toggleNodeAll(child)"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    tree: { type: Array, default: () => [] },
    modelValue: { type: Array, default: () => [] },
    defaultRoute: { type: String, default: '/' },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'update:defaultRoute']);

const keyword = ref('');
const filterMode = ref('all');
const collapsed = reactive({});

function toggleCollapse(id) {
    collapsed[id] = !collapsed[id];
}

function collectIds(node) {
    const ids = (node.permissions || []).map((p) => p.id);
    for (const child of node.children || []) {
        ids.push(...collectIds(child));
    }
    return ids;
}

const allPermissionIds = computed(() => {
    const ids = [];
    for (const node of props.tree) {
        ids.push(...collectIds(node));
    }
    return [...new Set(ids)];
});

function matchFilterMode(node) {
    if (filterMode.value === 'all') return true;
    const ids = collectIds(node);
    const selectedSet = new Set(props.modelValue);
    const selectedCount = ids.filter((id) => selectedSet.has(id)).length;
    if (filterMode.value === 'selected') return selectedCount > 0;
    return selectedCount < ids.length;
}

function filterNode(node, q) {
    const matchSelf =
        !q ||
        (node.name_vi || '').toLowerCase().includes(q) ||
        (node.code || '').toLowerCase().includes(q) ||
        (node.permissions || []).some(
            (p) => (p.code || '').toLowerCase().includes(q) || (p.name || '').toLowerCase().includes(q)
        );

    const filteredChildren = (node.children || [])
        .map((c) => filterNode(c, q))
        .filter(Boolean);

    if ((matchSelf || filteredChildren.length > 0) && matchFilterMode(node)) {
        return {
            ...node,
            children: q && matchSelf && filteredChildren.length === 0 ? node.children : filteredChildren,
        };
    }
    return null;
}

const filteredTree = computed(() => {
    const q = (keyword.value || '').trim().toLowerCase();
    return props.tree.map((n) => filterNode(n, q)).filter(Boolean);
});

function countTotalInNode(node) {
    return collectIds(node).length;
}

function countSelectedInNode(node) {
    const selected = new Set(props.modelValue);
    return collectIds(node).filter((id) => selected.has(id)).length;
}

function isNodeFullySelected(node) {
    const ids = collectIds(node);
    if (ids.length === 0) return false;
    const selected = new Set(props.modelValue);
    return ids.every((id) => selected.has(id));
}

function togglePermission(id, checked) {
    if (props.readonly) return;
    const next = new Set(props.modelValue);
    if (checked) next.add(id);
    else next.delete(id);
    emit('update:modelValue', [...next]);
}

function toggleNodeAll(node) {
    if (props.readonly) return;
    const ids = collectIds(node);
    const next = new Set(props.modelValue);
    const fullySelected = isNodeFullySelected(node);
    for (const id of ids) {
        if (fullySelected) next.delete(id);
        else next.add(id);
    }
    emit('update:modelValue', [...next]);
}

function selectAll() {
    emit('update:modelValue', [...allPermissionIds.value]);
}

function clearAll() {
    emit('update:modelValue', []);
}
</script>

<style scoped>
.perm-matrix-scroll {
    max-height: 540px;
    overflow-y: auto;
    padding-right: 4px;
}

.perm-group-card {
    border: 1px solid #dbe6f7;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
}

.perm-group-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #f4f8ff;
    border-bottom: 1px solid #e5eefc;
    cursor: pointer;
    user-select: none;
}

.perm-row {
    display: grid;
    grid-template-columns: 220px minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-top: 1px solid #f0f4fa;
}

.perm-row:first-child {
    border-top: none;
}

.perm-row-module {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}

.perm-row-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.perm-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid #dbe6f7;
    background: #f8fafd;
    font-size: 12.5px;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
    user-select: none;
}

.perm-pill input {
    accent-color: #1d5fe8;
    cursor: pointer;
}

.perm-pill.is-checked {
    background: #e7f0ff;
    border-color: #1d5fe8;
    color: #1e3a8a;
}

.perm-pill.is-readonly {
    cursor: default;
    opacity: 0.85;
}

.perm-row-tools {
    display: flex;
    align-items: center;
    gap: 2px;
}

@media (max-width: 900px) {
    .perm-row {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}
</style>
