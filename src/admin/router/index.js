import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import AdminLayout from '@/layouts/AdminLayout.vue';

const routes = [
    {
        path: '/',
        name: 'portfolio',
        component: () => import('@/views/guest/PortfolioView.vue'),
        meta: { title: 'Lâm Huệ Trung — Senior Software Engineer' },
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/auth/LoginView.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: () => import('@/views/auth/ForgotPasswordView.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            {
                path: 'admin',
                name: 'dashboard',
                redirect: { name: 'tong-quan-ban-do' },
            },
            {
                path: 'geo-workbench',
                name: 'geo-workbench',
                component: () => import('@/views/geo-workbench/GeoWorkbenchView.vue'),
                meta: { title: 'FastSAM-OBIA GeoWorkbench' },
            },
            {
                path: 'profile',
                name: 'profile',
                component: () => import('@/views/system/ProfileView.vue'),
                meta: { title: 'Thông tin cá nhân' },
            },
            {
                path: 'users',
                name: 'users',
                component: () => import('@/views/system/UsersView.vue'),
                meta: { permission: 'users.view', title: 'Quản lý tài khoản' },
            },
            {
                path: 'users/create',
                name: 'users-create',
                component: () => import('@/views/system/users/createOrUpdate.vue'),
                meta: { permission: 'users.create', title: 'Thêm mới tài khoản' },
            },
            {
                path: 'users/:id/edit',
                name: 'users-edit',
                component: () => import('@/views/system/users/createOrUpdate.vue'),
                meta: { permission: 'users.update', title: 'Cập nhật tài khoản' },
            },
            {
                path: 'roles',
                name: 'roles',
                component: () => import('@/views/system/RolesView.vue'),
                meta: { permission: 'roles.view', title: 'Phân quyền động' },
            },
            {
                path: 'roles/create',
                name: 'roles-create',
                component: () => import('@/views/system/roles/createOrUpdate.vue'),
                meta: { permission: 'roles.create', title: 'Thêm mới vai trò' },
            },
            {
                path: 'roles/:id/edit',
                name: 'roles-edit',
                component: () => import('@/views/system/roles/createOrUpdate.vue'),
                meta: { permission: 'roles.update', title: 'Cập nhật vai trò' },
            },
            {
                path: 'system/modules',
                name: 'system-modules',
                component: () => import('@/views/system/modules/index.vue'),
                meta: { permission: 'modules.view', title: 'Quản lý Module' },
            },
            {
                path: 'system/modules/create',
                name: 'system-modules-create',
                component: () => import('@/views/system/modules/createOrUpdate.vue'),
                meta: { permission: 'modules.create', title: 'Thêm mới Module' },
            },
            {
                path: 'system/modules/:id/edit',
                name: 'system-modules-edit',
                component: () => import('@/views/system/modules/createOrUpdate.vue'),
                meta: { permission: 'modules.update', title: 'Cập nhật Module' },
            },
            {
                path: 'system/actions',
                name: 'system-actions',
                component: () => import('@/views/system/actions/index.vue'),
                meta: { permission: 'actions.view', title: 'Quản lý Action' },
            },
            {
                path: 'system/actions/create',
                name: 'system-actions-create',
                component: () => import('@/views/system/actions/createOrUpdate.vue'),
                meta: { permission: 'actions.create', title: 'Thêm mới Action' },
            },
            {
                path: 'system/actions/:id/edit',
                name: 'system-actions-edit',
                component: () => import('@/views/system/actions/createOrUpdate.vue'),
                meta: { permission: 'actions.update', title: 'Cập nhật Action' },
            },
            {
                path: 'system-config',
                name: 'system-config',
                component: () => import('@/views/system/SystemConfigView.vue'),
                meta: { permission: 'system.config|system.view', title: 'Cấu hình hệ thống' },
            },
            {
                path: 'security',
                name: 'security',
                component: () => import('@/views/system/SecurityView.vue'),
                meta: { permission: 'security.view', title: 'An toàn thông tin' },
            },
            {
                path: 'don-vi-hanh-chinh',
                name: 'don-vi-hanh-chinh',
                component: () => import('@/views/don-vi-hanh-chinh/index.vue'),
                meta: { permission: 'don_vi_hanh_chinh.view', title: 'Quản lý đơn vị hành chính' },
            },
            {
                path: 'don-vi-hanh-chinh/create',
                name: 'don-vi-hanh-chinh-create',
                component: () => import('@/views/don-vi-hanh-chinh/createOrUpdate.vue'),
                meta: { permission: 'don_vi_hanh_chinh.create', title: 'Thêm mới đơn vị hành chính' },
            },
            {
                path: 'don-vi-hanh-chinh/edit/:id',
                name: 'don-vi-hanh-chinh-edit',
                component: () => import('@/views/don-vi-hanh-chinh/createOrUpdate.vue'),
                meta: { permission: 'don_vi_hanh_chinh.update', title: 'Cập nhật đơn vị hành chính' },
            },
            {
                path: 'song-kenh-rach',
                name: 'song-kenh-rach',
                component: () => import('@/views/song-kenh-rach/index.vue'),
                meta: { permission: 'song_kenh_rach.view', title: 'Quản lý sông, kênh rạch' },
            },
            {
                path: 'song-kenh-rach/create',
                name: 'song-kenh-rach-create',
                component: () => import('@/views/song-kenh-rach/createOrUpdate.vue'),
                meta: { permission: 'song_kenh_rach.create', title: 'Thêm mới sông, kênh rạch' },
            },
            {
                path: 'song-kenh-rach/edit/:id',
                name: 'song-kenh-rach-edit',
                component: () => import('@/views/song-kenh-rach/createOrUpdate.vue'),
                meta: { permission: 'song_kenh_rach.update', title: 'Cập nhật sông, kênh rạch' },
            },
            {
                path: 'map-tile-cache',
                name: 'map-tile-cache',
                component: () => import('@/views/map-tile-cache/index.vue'),
                meta: { permission: 'map_tile_cache.view', title: 'Quản lý Cache bản đồ' },
            },
            {
                path: 'satellite-ai',
                name: 'satellite-ai',
                component: () => import('@/views/satellite-ai/index.vue'),
                meta: { title: 'Nhận diện Vệ tinh AI' },
            },
            {
                path: 'vung-dua',
                name: 'vung-dua',
                component: () => import('@/views/vung-dua/index.vue'),
                meta: { permission: 'vung_dua.view', title: 'Quản lý Vùng dừa' },
            },
            {
                path: 'vung-dua/create',
                name: 'vung-dua-create',
                component: () => import('@/views/vung-dua/createOrUpdate.vue'),
                meta: { permission: 'vung_dua.create', title: 'Thêm mới vùng dừa' },
            },
            {
                path: 'vung-dua/edit/:id',
                name: 'vung-dua-edit',
                component: () => import('@/views/vung-dua/createOrUpdate.vue'),
                meta: { permission: 'vung_dua.update', title: 'Cập nhật vùng dừa' },
            },
            {
                path: 'dia-diem-gis',
                name: 'dia-diem-gis',
                component: () => import('@/views/dia-diem-gis/index.vue'),
                meta: { permission: 'dia_diem_gis.view', title: 'Quản lý Địa điểm GIS' },
            },
            {
                path: 'dia-diem-gis/create',
                name: 'dia-diem-gis-create',
                component: () => import('@/views/dia-diem-gis/createOrUpdate.vue'),
                meta: { permission: 'dia_diem_gis.create', title: 'Thêm mới địa điểm GIS' },
            },
            {
                path: 'dia-diem-gis/edit/:id',
                name: 'dia-diem-gis-edit',
                component: () => import('@/views/dia-diem-gis/createOrUpdate.vue'),
                meta: { permission: 'dia_diem_gis.update', title: 'Cập nhật địa điểm GIS' },
            },
            {
                path: 'tong-quan-ban-do',
                name: 'tong-quan-ban-do',
                component: () => import('@/views/01_tongquanbando/index.vue'),
                meta: { permission: 'don_vi_hanh_chinh.view', title: 'Tổng quan bản đồ' },
            },
        ],
    },
    {
        path: '/403',
        name: 'forbidden',
        component: () => import('@/views/error-page/403.vue'),
        meta: { title: 'Không có quyền truy cập' },
    },
    {
        path: '/429',
        name: 'too-many-requests',
        component: () => import('@/views/error-page/429.vue'),
        meta: { title: 'Quá nhiều yêu cầu' },
    },
    {
        path: '/500',
        name: 'server-error',
        component: () => import('@/views/error-page/500.vue'),
        meta: { title: 'Lỗi hệ thống' },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/views/error-page/404.vue'),
        meta: { title: 'Không tìm thấy trang' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.initialized) {
        try {
            await auth.fetchMe();
        } catch {
            // Session expired or unauthenticated
        }
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { path: '/tong-quan-ban-do', replace: true };
    }
    if (to.meta.permission && !auth.hasPermission(to.meta.permission)) {
        if (to.name !== 'forbidden') {
            return { name: 'forbidden', replace: true };
        }
    }
    return true;
});

export default router;
