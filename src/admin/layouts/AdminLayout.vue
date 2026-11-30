<template>
    <v-app>
        <v-navigation-drawer
            v-model="drawer"
            :rail="!mdAndDown && rail"
            :temporary="mdAndDown"
            :rail-width="72"
            :width="lgAndUp ? 272 : 248"
            color="white"
            class="txng-sidebar"
        >
            <div class="pa-3 d-flex align-center ga-3 border-b" :class="{ 'justify-center': rail }" style="border-color: #dbe6f7 !important; min-height: 64px;">
                <v-avatar :color="systemConfig.appLogo ? 'transparent' : 'primary'" size="40" rounded="lg">
                    <v-img v-if="systemConfig.appLogo" :src="systemConfig.appLogo" contain />
                    <v-icon v-else icon="mdi-sprout" color="white" />
                </v-avatar>
                <div v-show="!rail" class="overflow-hidden">
                    <div class="text-subtitle-1 font-weight-bold text-primary text-truncate">{{ systemConfig.appName }}</div>
                    <div class="text-caption text-medium-emphasis text-truncate">{{ systemConfig.appSubtitle }}</div>
                </div>
            </div>

            <v-list density="compact" nav class="pa-2">
                <!-- Menu động từ DB theo quyền -->
                <template v-if="dynamicMenus.length > 0">
                    <template v-for="(group, gIdx) in dynamicMenus" :key="group.id">
                        <template v-if="group.children && group.children.length > 0">
                            <v-list-subheader
                                v-if="!rail"
                                class="text-uppercase text-caption font-weight-bold text-medium-emphasis"
                                :class="{ 'mt-3': gIdx > 0 }"
                            >
                                {{ getMenuTitle(group) }}
                            </v-list-subheader>
                            <v-divider v-else-if="gIdx > 0" class="my-2" />

                            <v-tooltip
                                v-for="child in group.children"
                                :key="child.id"
                                :text="getMenuTitle(child)"
                                location="end"
                                :disabled="!rail"
                            >
                                <template #activator="{ props: tipProps }">
                                    <v-list-item
                                        v-bind="tipProps"
                                        :prepend-icon="child.icon || 'mdi-circle-small'"
                                        :title="getMenuTitle(child)"
                                        :to="child.route_path || '/'"
                                        :exact="child.route_path === '/'"
                                        active-class="txng-nav-active"
                                    />
                                </template>
                            </v-tooltip>
                        </template>

                        <v-tooltip
                            v-else-if="group.route_path"
                            :text="getMenuTitle(group)"
                            location="end"
                            :disabled="!rail"
                        >
                            <template #activator="{ props: tipProps }">
                                <v-list-item
                                    v-bind="tipProps"
                                    :prepend-icon="group.icon || 'mdi-circle-small'"
                                    :title="getMenuTitle(group)"
                                    :to="group.route_path"
                                    :exact="group.route_path === '/'"
                                    active-class="txng-nav-active"
                                />
                            </template>
                        </v-tooltip>
                    </template>
                </template>

                <!-- Fallback menu khi DB chưa seed bảng modules -->
                <template v-else>
                    <v-list-subheader v-if="!rail" class="text-uppercase text-caption font-weight-bold text-medium-emphasis">
                        {{ t('menu.operations') }}
                    </v-list-subheader>
                    <v-tooltip v-for="item in fallbackMenus" :key="item.to" :text="item.title" location="end" :disabled="!rail">
                        <template #activator="{ props: tipProps }">
                            <v-list-item
                                v-if="!item.permission || auth.hasPermission(item.permission)"
                                v-bind="tipProps"
                                :prepend-icon="item.icon"
                                :title="item.title"
                                :to="item.to"
                                :exact="item.to === '/'"
                                active-class="txng-nav-active"
                            />
                        </template>
                    </v-tooltip>
                </template>
            </v-list>
        </v-navigation-drawer>

        <v-app-bar flat border="b" color="white" height="58" style="border-color: #dbe6f7 !important;">
            <v-app-bar-nav-icon color="primary" @click="toggleSidebar" />
            <v-toolbar-title class="text-subtitle-1 font-weight-semibold text-truncate">
                {{ route.meta?.title || t('app.subtitle') }}
            </v-toolbar-title>
            <v-spacer />

            <v-btn
                v-if="!smAndDown"
                variant="tonal"
                color="primary"
                size="small"
                prepend-icon="mdi-help-circle-outline"
                class="mr-2"
                @click="helpOpen = true"
            >
                {{ t('common.help') }}
            </v-btn>
            <v-btn
                v-else
                icon="mdi-help-circle-outline"
                variant="tonal"
                color="primary"
                size="small"
                class="mr-1"
                :title="t('common.help')"
                @click="helpOpen = true"
            />

            <v-btn
                variant="tonal"
                color="primary"
                size="small"
                :prepend-icon="smAndDown ? undefined : 'mdi-translate'"
                class="mr-2 font-weight-bold px-2"
                :title="locale === 'vi' ? 'Switch to English' : 'Chuyển sang Tiếng Việt'"
                @click="toggleLocale"
            >
                {{ locale.toUpperCase() }}
            </v-btn>

            <v-menu location="bottom end" :offset="10">
                <template #activator="{ props }">
                    <button type="button" v-bind="props" class="user-menu-trigger mr-2" :class="{ 'is-compact': smAndDown }">
                        <v-avatar size="30" color="primary" variant="tonal" class="user-trigger-avatar">
                            <v-img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" cover />
                            <v-icon v-else icon="mdi-account" size="18" />
                        </v-avatar>
                        <span v-if="!smAndDown" class="user-trigger-name">{{ auth.user?.name || auth.user?.username }}</span>
                        <v-icon v-if="!smAndDown" icon="mdi-chevron-down" size="16" color="secondary" />
                    </button>
                </template>

                <v-card min-width="256" rounded="xl" elevation="6" class="user-dropdown-card overflow-hidden">
                    <div class="d-flex align-center ga-3 pa-4 bg-grey-lighten-5 border-b">
                        <v-avatar size="42" color="primary" variant="tonal">
                            <v-img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" cover />
                            <span v-else class="text-subtitle-2 font-weight-bold text-primary">
                                {{ (auth.user?.name || auth.user?.username || 'U').slice(0, 2).toUpperCase() }}
                            </span>
                        </v-avatar>
                        <div class="min-w-0">
                            <div class="text-body-2 font-weight-bold text-truncate">
                                {{ auth.user?.name || auth.user?.username }}
                            </div>
                            <div class="text-caption text-medium-emphasis text-truncate">
                                {{ auth.user?.email }}
                            </div>
                        </div>
                    </div>

                    <v-list density="compact" nav class="pa-2">
                        <v-list-item
                            prepend-icon="mdi-account-cog-outline"
                            title="Thông tin cá nhân"
                            rounded="lg"
                            :to="{ name: 'profile' }"
                        />
                        <v-divider class="my-1" />
                        <v-list-item
                            prepend-icon="mdi-logout"
                            :title="t('auth.logout')"
                            rounded="lg"
                            base-color="error"
                            @click="handleLogout"
                        />
                    </v-list>
                </v-card>
            </v-menu>
        </v-app-bar>

        <v-main class="bg-background">
            <v-container fluid class="pa-5">
                <router-view />
            </v-container>
        </v-main>

        <HelpDrawer v-model="helpOpen" :topic="route.meta?.helpTopic || 'overview'" />

        <!-- Mobile App Bottom Navigation (chỉ hiện trên màn hình <= 767px) -->
        <v-bottom-navigation v-if="smAndDown" grow height="64" color="primary" class="mobile-bottom-nav" elevation="10">
            <v-btn to="/users" class="mobile-nav-btn">
                <v-icon icon="mdi-account-group-outline" size="21" />
                <span class="mobile-nav-label">Tài khoản</span>
            </v-btn>
            <v-btn to="/roles" class="mobile-nav-btn">
                <v-icon icon="mdi-shield-account-outline" size="21" />
                <span class="mobile-nav-label">Phân quyền</span>
            </v-btn>
            <v-btn class="mobile-nav-btn" @click="drawer = !drawer">
                <v-icon icon="mdi-apps" size="21" />
                <span class="mobile-nav-label">Menu</span>
            </v-btn>
            <v-btn :to="{ name: 'profile' }" class="mobile-nav-btn">
                <v-icon icon="mdi-account-circle-outline" size="21" />
                <span class="mobile-nav-label">Cá nhân</span>
            </v-btn>
        </v-bottom-navigation>
    </v-app>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useDisplay } from 'vuetify';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';
import { useSystemConfigStore } from '@/stores/systemConfig';
import HelpDrawer from '@/views/txng/components/HelpDrawer.vue';

const { mdAndDown, smAndDown, lgAndUp } = useDisplay();
const drawer = ref(!mdAndDown.value);
const rail = ref(false);
const helpOpen = ref(false);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const systemConfig = useSystemConfigStore();
const { t, locale } = useI18n();

const dynamicMenus = computed(() => auth.menus || []);

const fallbackMenus = computed(() => [
    { to: '/users', icon: 'mdi-account-group-outline', title: t('menu.users'), permission: 'users.view' },
    { to: '/roles', icon: 'mdi-shield-account-outline', title: t('menu.roles'), permission: 'roles.view' },
    { to: '/system/modules', icon: 'mdi-view-grid-outline', title: 'Quản lý Module', permission: 'modules.view' },
    { to: '/system/actions', icon: 'mdi-lightning-bolt-outline', title: 'Quản lý Action', permission: 'actions.view' },
    { to: '/system-config', icon: 'mdi-cog-outline', title: 'Cấu hình hệ thống', permission: 'system.config|system.view' },
    { to: '/security', icon: 'mdi-shield-lock-outline', title: t('menu.security'), permission: 'security.view' },
    { to: '/don-vi-hanh-chinh', icon: 'mdi-map-marker-radius-outline', title: 'Đơn vị hành chính', permission: 'don_vi_hanh_chinh.view' },
]);

function toggleSidebar() {
    if (mdAndDown.value) {
        rail.value = false;
        drawer.value = !drawer.value;
    } else {
        drawer.value = true;
        rail.value = !rail.value;
    }
}

function getMenuTitle(item) {
    if (locale.value === 'en') {
        return item.name_en || item.name_vi;
    }
    return item.name_vi || item.name_en;
}

function toggleLocale() {
    auth.setLocale(locale.value === 'vi' ? 'en' : 'vi');
}

async function handleLogout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<style scoped>
.txng-sidebar {
    border-right: 1px solid #dbe6f7 !important;
}
:deep(.txng-nav-active) {
    background: var(--color-gradient-primary) !important;
    color: #ffffff !important;
    font-weight: 600;
    border-left: none !important;
    box-shadow: 0 6px 16px -4px color-mix(in srgb, var(--color-primary) 45%, transparent);
}
:deep(.txng-nav-active .v-list-item-title),
:deep(.txng-nav-active .v-icon) {
    color: #ffffff !important;
}
:deep(.txng-nav-active .v-list-item__overlay) {
    opacity: 0 !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item) {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding-inline: 0 !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__prepend),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__prepend > .v-icon),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__spacer) {
    margin-inline-end: 0 !important;
    width: auto !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__spacer),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__content) {
    display: none !important;
}

.user-menu-trigger {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 4px 12px 4px 5px;
    border-radius: 999px;
    border: 1px solid #dbe6f7;
    background: #f8fbff;
    color: #0b132b;
    cursor: pointer;
    transition: all 0.16s ease;
}

.user-menu-trigger:hover {
    background: #eef5ff;
    border-color: #93c5fd;
}

.user-trigger-name {
    font-size: 13.5px;
    font-weight: 600;
    max-width: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-dropdown-card {
    border: 1px solid #dbe6f7 !important;
}
:deep(.txng-nav-active .v-list-item-title),
:deep(.txng-nav-active .v-icon) {
    color: #ffffff !important;
}
:deep(.txng-nav-active .v-list-item__overlay) {
    opacity: 0 !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item) {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding-inline: 0 !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__prepend),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__prepend > .v-icon),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__spacer) {
    margin-inline-end: 0 !important;
    width: auto !important;
}

.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__spacer),
.txng-sidebar.v-navigation-drawer--rail :deep(.v-list-item__content) {
    display: none !important;
}

.user-menu-trigger {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 4px 12px 4px 5px;
    border-radius: 999px;
    border: 1px solid #dbe6f7;
    background: #f8fbff;
    color: #0b132b;
    cursor: pointer;
    transition: all 0.16s ease;
}

.user-menu-trigger:hover {
    background: #eef5ff;
    border-color: #93c5fd;
}

.user-trigger-name {
    font-size: 13.5px;
    font-weight: 600;
    max-width: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-menu-trigger.is-compact {
    padding: 3px;
    height: 36px;
    width: 36px;
    justify-content: center;
}

.user-dropdown-card {
    border: 1px solid #dbe6f7 !important;
}

.mobile-bottom-nav {
    padding-bottom: env(safe-area-inset-bottom, 0px);
    border-top: 1px solid #dbe6f7;
    background: rgba(255, 255, 255, 0.96) !important;
    backdrop-filter: blur(16px);
}

.mobile-nav-btn {
    min-width: 0 !important;
    padding-inline: 4px !important;
}

.mobile-nav-label {
    font-size: 10.5px;
    font-weight: 400;
    line-height: 1.25;
    margin-top: 3px;
    white-space: nowrap;
}
</style>
