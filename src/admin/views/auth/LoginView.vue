<template>
    <v-app>
        <div class="neo-login-shell" :class="{ 'neo-login-dark': isDark }">
            <!-- Decorative 3D Soft Embossed Orbs -->
            <div class="neo-orb neo-orb-tl" />
            <div class="neo-orb neo-orb-mr" />
            <div class="neo-orb neo-orb-bl" />
            <div class="neo-orb neo-orb-br" />

            <!-- Top-right Floating Controls (Locale + Theme) -->
            <div class="neo-top-actions">
                <button type="button" class="neo-icon-btn" :title="locale === 'vi' ? 'English' : 'Tiếng Việt'" @click="toggleLocale">
                    <span class="text-caption font-weight-bold">{{ locale.toUpperCase() }}</span>
                </button>
                <button type="button" class="neo-icon-btn" @click="isDark = !isDark">
                    <v-icon :icon="isDark ? 'mdi-white-balance-sunny' : 'mdi-weather-night'" size="20" />
                </button>
            </div>

            <div class="neo-login-container">
                <!-- 3D Squircle Brand Emblem -->
                <div class="neo-logo-box mx-auto mb-6">
                    <img
                        v-if="systemConfig.appLogo && !logoError"
                        :src="systemConfig.appLogo"
                        :alt="systemConfig.appName"
                        class="neo-logo-img"
                        @error="logoError = true"
                    />
                    <svg v-else width="56" height="56" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="wave1" x1="12" y1="12" x2="50" y2="52" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#38bdf8" />
                                <stop offset="0.55" stop-color="#1d5fe8" />
                                <stop offset="1" stop-color="#1e3a8a" />
                            </linearGradient>
                            <linearGradient id="wave2" x1="20" y1="8" x2="54" y2="44" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#ffffff" />
                                <stop offset="1" stop-color="#bfdbfe" />
                            </linearGradient>
                        </defs>
                        <path d="M26 14C19 22 20 31 28 37C35 42 36 49 30 56C41 51 44 40 36 31C30 25 28 19 32 12L26 14Z" fill="url(#wave1)" />
                        <path d="M18 24C13 31 15 40 23 45C29 49 30 54 27 58C35 54 37 45 30 38C24 33 22 28 24 22L18 24Z" fill="#1d4ed8" fill-opacity="0.92" />
                        <path d="M36 8C31 15 32 23 39 29C45 34 46 40 43 45C51 40 52 30 45 22C40 17 38 13 40 7L36 8Z" fill="url(#wave2)" />
                    </svg>
                </div>

                <!-- Heading -->
                <div class="text-center mb-7">
                    <h1 class="neo-login-title">{{ systemConfig.appName }}</h1>
                    <p class="neo-login-subtitle">{{ systemConfig.appSubtitle }}</p>
                </div>

                <v-alert v-if="errorMsg" type="error" variant="tonal" rounded="xl" class="mb-4" density="compact">
                    {{ errorMsg }}
                </v-alert>

                <!-- Soft Neumorphic Form -->
                <v-form @submit.prevent="submit">
                    <div class="neo-field mb-4">
                        <v-icon icon="mdi-account-outline" size="20" class="neo-field-icon" />
                        <input
                            v-model="form.login"
                            type="text"
                            :placeholder="t('auth.usernameOrEmail')"
                            autocomplete="username"
                            required
                            class="neo-field-input"
                        />
                    </div>

                    <div class="neo-field mb-4">
                        <v-icon icon="mdi-lock-outline" size="20" class="neo-field-icon" />
                        <input
                            v-model="form.password"
                            :type="showPass ? 'text' : 'password'"
                            :placeholder="t('auth.password')"
                            autocomplete="current-password"
                            required
                            class="neo-field-input"
                        />
                        <button type="button" class="neo-eye-btn" @click="showPass = !showPass">
                            <v-icon :icon="showPass ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" size="20" />
                        </button>
                    </div>

                    <div class="d-flex align-center justify-space-between mb-6 px-1">
                        <label class="neo-remember">
                            <input v-model="form.remember" type="checkbox" />
                            <span>{{ t('auth.remember') }}</span>
                        </label>
                        <router-link to="/forgot-password" class="neo-forgot-link">
                            {{ t('auth.forgotPassword') }}
                        </router-link>
                    </div>

                    <button type="submit" class="neo-submit-btn" :disabled="loading">
                        <span class="neo-submit-label">
                            <v-progress-circular v-if="loading" indeterminate size="18" width="2" color="white" class="mr-2" />
                            {{ t('auth.login') }}
                        </span>
                        <span class="neo-submit-arrow">
                            <v-icon icon="mdi-arrow-right" size="18" color="white" />
                        </span>
                    </button>
                </v-form>

                <div class="neo-footer-tag mt-8">
                    SECURE &bull; ISO 27001 &bull; REALTIME SYNC
                </div>
            </div>
        </div>
    </v-app>
</template>

<script setup>
import { reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';
import { useSystemConfigStore } from '@/stores/systemConfig';

const { t, locale } = useI18n();
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const systemConfig = useSystemConfigStore();

const form = reactive({ login: '', password: '', remember: false });
const showPass = ref(false);
const loading = ref(false);
const errorMsg = ref('');
const isDark = ref(false);
const logoError = ref(false);

watch(() => systemConfig.appLogo, () => {
    logoError.value = false;
});

function toggleLocale() {
    const next = locale.value === 'vi' ? 'en' : 'vi';
    locale.value = next;
    localStorage.setItem('app_locale', next);
}

async function submit() {
    loading.value = true;
    errorMsg.value = '';
    try {
        await auth.login({
            login: String(form.login || '').trim(),
            password: form.password,
            remember: form.remember,
        });
        await router.replace(route.query.redirect || auth.defaultRoute || '/');
    } catch (err) {
        const data = err.response?.data;
        const firstFieldError = data?.errors ? Object.values(data.errors).flat()[0] : null;
        errorMsg.value = firstFieldError || data?.message || t('auth.loginFailed');
    } finally {
        loading.value = false;
    }
}
</script>

<style scoped>
.neo-login-shell {
    position: relative;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    overflow: hidden;
    background: linear-gradient(155deg, #eef3fc 0%, #e2ecfc 50%, #edf2fc 100%);
    transition: background 0.3s ease;
}

.neo-login-dark {
    background: linear-gradient(155deg, #0b1222 0%, #111d38 55%, #0d162b 100%);
    color: #f1f5f9;
}

/* Soft 3D Orbs */
.neo-orb {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.85), rgba(196, 217, 252, 0.55));
    border: 2px solid rgba(255, 255, 255, 0.75);
    box-shadow: 18px 18px 40px rgba(140, 168, 224, 0.35), -14px -14px 36px rgba(255, 255, 255, 0.85);
    pointer-events: none;
}

.neo-login-dark .neo-orb {
    background: linear-gradient(145deg, rgba(37, 62, 118, 0.5), rgba(15, 23, 42, 0.8));
    border-color: rgba(96, 165, 250, 0.22);
    box-shadow: 16px 16px 38px rgba(0, 0, 0, 0.55), -10px -10px 28px rgba(59, 130, 246, 0.12);
}

.neo-orb-tl { width: 260px; height: 260px; top: -90px; left: -90px; }
.neo-orb-mr { width: 150px; height: 150px; top: 22%; right: -55px; background: linear-gradient(145deg, #dbeafe, #93c5fd); }
.neo-orb-bl { width: 210px; height: 210px; bottom: -90px; left: -70px; }
.neo-orb-br { width: 280px; height: 280px; bottom: -110px; right: -95px; }

.neo-top-actions {
    position: absolute;
    top: 24px;
    right: 24px;
    display: flex;
    gap: 10px;
    z-index: 2;
}

.neo-icon-btn {
    width: 42px;
    height: 42px;
    border-radius: 14px;
    border: 1.5px solid rgba(255, 255, 255, 0.9);
    background: linear-gradient(145deg, #ffffff, #e8f0fe);
    color: #1e3a8a;
    box-shadow: 6px 6px 14px rgba(162, 183, 220, 0.38), -5px -5px 12px rgba(255, 255, 255, 0.92);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: transform 0.15s ease;
}

.neo-icon-btn:hover { transform: translateY(-1px); }

.neo-login-dark .neo-icon-btn {
    background: linear-gradient(145deg, #1b2a4a, #121d35);
    border-color: rgba(148, 163, 184, 0.25);
    color: #e2e8f0;
    box-shadow: 6px 6px 14px rgba(0, 0, 0, 0.45);
}

.neo-login-container {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 400px;
}

.neo-logo-box {
    width: 104px;
    height: 104px;
    border-radius: 30px;
    background: linear-gradient(145deg, #ffffff 0%, #eaf1fe 100%);
    border: 2px solid rgba(255, 255, 255, 0.95);
    box-shadow: 14px 14px 32px rgba(154, 178, 220, 0.42), -10px -10px 26px rgba(255, 255, 255, 0.95);
    display: flex;
    align-items: center;
    justify-content: center;
}

.neo-logo-img {
    width: 68px;
    height: 68px;
    object-fit: contain;
}

.neo-login-dark .neo-logo-box {
    background: linear-gradient(145deg, #1e293b, #0f172a);
    border-color: rgba(96, 165, 250, 0.25);
    box-shadow: 12px 12px 28px rgba(0, 0, 0, 0.55);
}

.neo-login-title {
    font-size: 28px;
    font-weight: 700;
    color: #0b132b;
    letter-spacing: -0.3px;
    margin: 0 0 6px;
}

.neo-login-dark .neo-login-title { color: #f8fafc; }

.neo-login-subtitle {
    font-size: 13px;
    color: #64748b;
    letter-spacing: 0.8px;
    margin: 0;
}

.neo-login-dark .neo-login-subtitle { color: #94a3b8; }

.neo-field {
    display: flex;
    align-items: center;
    height: 54px;
    padding: 0 18px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.78);
    border: 1.5px solid rgba(255, 255, 255, 0.95);
    box-shadow: 8px 8px 18px rgba(162, 183, 220, 0.3), -6px -6px 16px rgba(255, 255, 255, 0.9);
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}

.neo-field:focus-within {
    border-color: #3b82f6;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.14), 8px 8px 18px rgba(162, 183, 220, 0.28);
}

.neo-login-dark .neo-field {
    background: rgba(30, 41, 59, 0.78);
    border-color: rgba(148, 163, 184, 0.2);
    box-shadow: 6px 6px 16px rgba(0, 0, 0, 0.35);
}

.neo-field-icon { color: #64748b; margin-right: 12px; }

.neo-field-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 14px;
    color: #0f172a;
}

.neo-login-dark .neo-field-input { color: #f8fafc; }
.neo-field-input::placeholder { color: #8a9bb5; }

.neo-eye-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    padding: 4px;
    display: inline-flex;
}

.neo-remember {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #475569;
    cursor: pointer;
}

.neo-login-dark .neo-remember { color: #cbd5e1; }
.neo-remember input { accent-color: #1d5fe8; width: 16px; height: 16px; }

.neo-forgot-link {
    font-size: 13px;
    font-weight: 700;
    color: #1d5fe8;
    text-decoration: none;
}

.neo-forgot-link:hover { text-decoration: underline; }

.neo-submit-btn {
    position: relative;
    width: 100%;
    height: 54px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #22a7ff 0%, #1d5fe8 52%, #3b38d9 100%);
    color: #ffffff;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 14px 28px -6px rgba(29, 95, 232, 0.55);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.neo-submit-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 18px 32px -6px rgba(29, 95, 232, 0.65);
}

.neo-submit-btn:disabled { opacity: 0.7; cursor: not-allowed; }

.neo-submit-arrow {
    position: absolute;
    right: 8px;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.22);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.neo-footer-tag {
    text-align: center;
    font-size: 11px;
    letter-spacing: 2px;
    color: #7c8ea8;
    font-weight: 700;
}
</style>
