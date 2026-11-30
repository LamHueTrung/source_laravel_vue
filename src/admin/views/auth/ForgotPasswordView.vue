<template>
    <v-app>
        <div class="neo-auth-shell" :class="{ 'neo-auth-dark': isDark }">
            <!-- 3D Soft Embossed Orbs -->
            <div class="neo-orb neo-orb-tl" />
            <div class="neo-orb neo-orb-mr" />
            <div class="neo-orb neo-orb-bl" />
            <div class="neo-orb neo-orb-br" />

            <!-- Top-right Floating Controls -->
            <div class="neo-top-actions">
                <button type="button" class="neo-icon-btn" :title="locale === 'vi' ? 'English' : 'Tiếng Việt'" @click="toggleLocale">
                    <span class="text-caption font-weight-bold">{{ locale.toUpperCase() }}</span>
                </button>
                <button type="button" class="neo-icon-btn" @click="isDark = !isDark">
                    <v-icon :icon="isDark ? 'mdi-white-balance-sunny' : 'mdi-weather-night'" size="20" />
                </button>
            </div>

            <div class="neo-auth-container">
                <div class="neo-auth-card">
                    <!-- 3D Squircle Emblem -->
                    <div class="neo-emblem mx-auto mb-5">
                        <v-icon :icon="step === 1 ? 'mdi-lock-reset' : 'mdi-shield-key-outline'" size="40" color="white" />
                    </div>

                    <div class="text-center mb-5">
                        <h1 class="neo-auth-title">{{ t('auth.forgotPassword') }}</h1>
                        <p class="neo-auth-subtitle">
                            {{ step === 1 ? 'Nhập email tài khoản để nhận mã xác thực OTP' : 'Nhập mã OTP 6 số và thiết lập mật khẩu mới' }}
                        </p>
                    </div>

                    <!-- Step Indicator -->
                    <div class="neo-steps mb-6">
                        <div class="neo-step" :class="{ active: step >= 1 }">
                            <span class="neo-step-num">1</span>
                            <span>Gửi OTP</span>
                        </div>
                        <div class="neo-step-line" :class="{ active: step === 2 }" />
                        <div class="neo-step" :class="{ active: step === 2 }">
                            <span class="neo-step-num">2</span>
                            <span>Đặt lại mật khẩu</span>
                        </div>
                    </div>

                    <v-alert v-if="debugOtp" type="info" variant="tonal" rounded="xl" density="compact" class="mb-4">
                        Mã OTP kiểm thử (Local): <strong>{{ debugOtp }}</strong>
                    </v-alert>

                    <!-- Bước 1: Nhập Email -->
                    <v-form v-if="step === 1" @submit.prevent="sendOtp">
                        <div class="neo-field mb-5">
                            <v-icon icon="mdi-email-outline" size="20" class="neo-field-icon" />
                            <input
                                v-model="email"
                                type="email"
                                placeholder="Nhập địa chỉ email đăng ký"
                                autocomplete="email"
                                required
                                class="neo-field-input"
                            />
                        </div>

                        <button type="submit" class="neo-submit-btn" :disabled="loading">
                            <span class="neo-submit-label">
                                <v-progress-circular v-if="loading" indeterminate size="18" width="2" color="white" class="mr-2" />
                                {{ t('auth.sendOtp') }}
                            </span>
                            <span class="neo-submit-arrow">
                                <v-icon icon="mdi-arrow-right" size="18" color="white" />
                            </span>
                        </button>
                    </v-form>

                    <!-- Bước 2: Nhập OTP & Mật khẩu mới -->
                    <v-form v-else @submit.prevent="resetPassword">
                        <div class="mb-4">
                            <div class="text-caption text-center text-medium-emphasis mb-2">Mã xác thực OTP (6 chữ số)</div>
                            <v-otp-input v-model="otp" :length="6" variant="outlined" />
                        </div>

                        <div class="neo-field mb-3">
                            <v-icon icon="mdi-lock-outline" size="20" class="neo-field-icon" />
                            <input
                                v-model="password"
                                :type="showPass ? 'text' : 'password'"
                                :placeholder="t('auth.newPassword')"
                                required
                                class="neo-field-input"
                            />
                            <button type="button" class="neo-eye-btn" @click="showPass = !showPass">
                                <v-icon :icon="showPass ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" size="20" />
                            </button>
                        </div>

                        <div class="neo-field mb-5">
                            <v-icon icon="mdi-lock-check-outline" size="20" class="neo-field-icon" />
                            <input
                                v-model="passwordConfirmation"
                                :type="showPass ? 'text' : 'password'"
                                :placeholder="t('auth.confirmPassword')"
                                required
                                class="neo-field-input"
                            />
                        </div>

                        <button type="submit" class="neo-submit-btn" :disabled="loading || otp.length < 6">
                            <span class="neo-submit-label">
                                <v-progress-circular v-if="loading" indeterminate size="18" width="2" color="white" class="mr-2" />
                                {{ t('auth.resetPassword') }}
                            </span>
                            <span class="neo-submit-arrow">
                                <v-icon icon="mdi-check" size="18" color="white" />
                            </span>
                        </button>

                        <div class="text-center mt-3">
                            <button type="button" class="neo-link-btn" @click="step = 1">
                                Gửi lại mã OTP khác
                            </button>
                        </div>
                    </v-form>

                    <div class="text-center mt-6 pt-4 border-t">
                        <router-link to="/login" class="neo-back-link">
                            <v-icon icon="mdi-arrow-left" size="16" />
                            <span>{{ t('auth.backToLogin') }}</span>
                        </router-link>
                    </div>
                </div>
            </div>
        </div>
    </v-app>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';
import { showRequestError, showSuccess } from '@/utils/swal';

const { t, locale } = useI18n();
const router = useRouter();

const step = ref(1);
const email = ref('');
const otp = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const showPass = ref(false);
const isDark = ref(false);
const loading = ref(false);
const debugOtp = ref('');

function toggleLocale() {
    const next = locale.value === 'vi' ? 'en' : 'vi';
    locale.value = next;
    localStorage.setItem('app_locale', next);
}

async function sendOtp() {
    loading.value = true;
    debugOtp.value = '';
    try {
        const { data } = await api.post('/auth/forgot-password', { email: email.value.trim() });
        if (data.debug_otp) debugOtp.value = data.debug_otp;
        await showSuccess('Đã gửi mã OTP', data.message || 'Vui lòng kiểm tra email để lấy mã OTP.');
        step.value = 2;
    } catch (err) {
        showRequestError(err, 'Gửi OTP thất bại', 'Không thể gửi mã OTP.');
    } finally {
        loading.value = false;
    }
}

async function resetPassword() {
    loading.value = true;
    try {
        await api.post('/auth/reset-password', {
            email: email.value.trim(),
            otp: otp.value,
            password: password.value,
            password_confirmation: passwordConfirmation.value,
        });
        await showSuccess('Thành công', 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.');
        router.push({ name: 'login' });
    } catch (err) {
        showRequestError(err, 'Đặt lại mật khẩu thất bại', 'Mã OTP không hợp lệ hoặc mật khẩu chưa đúng định dạng.');
    } finally {
        loading.value = false;
    }
}
</script>

<style scoped>
.neo-auth-shell {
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

.neo-auth-dark {
    background: linear-gradient(155deg, #0b1222 0%, #111d38 55%, #0d162b 100%);
    color: #f1f5f9;
}

.neo-orb {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.88), rgba(196, 217, 252, 0.55));
    border: 2px solid rgba(255, 255, 255, 0.78);
    box-shadow: 18px 18px 40px rgba(140, 168, 224, 0.35), -14px -14px 36px rgba(255, 255, 255, 0.85);
    pointer-events: none;
}

.neo-auth-dark .neo-orb {
    background: linear-gradient(145deg, rgba(37, 62, 118, 0.5), rgba(15, 23, 42, 0.8));
    border-color: rgba(96, 165, 250, 0.22);
    box-shadow: 16px 16px 38px rgba(0, 0, 0, 0.55);
}

.neo-orb-tl { width: 250px; height: 250px; top: -85px; left: -85px; }
.neo-orb-mr { width: 145px; height: 145px; top: 20%; right: -50px; }
.neo-orb-bl { width: 200px; height: 200px; bottom: -85px; left: -65px; }
.neo-orb-br { width: 270px; height: 270px; bottom: -105px; right: -90px; }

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
}

.neo-auth-container {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 450px;
}

.neo-auth-card {
    background: rgba(255, 255, 255, 0.84);
    backdrop-filter: blur(18px);
    border: 2px solid rgba(255, 255, 255, 0.95);
    border-radius: 28px;
    padding: 36px 32px 28px;
    box-shadow: 20px 24px 52px rgba(145, 170, 214, 0.38), -12px -12px 32px rgba(255, 255, 255, 0.95);
}

.neo-auth-dark .neo-auth-card {
    background: rgba(15, 23, 42, 0.82);
    border-color: rgba(148, 163, 184, 0.2);
    box-shadow: 20px 24px 52px rgba(0, 0, 0, 0.55);
}

.neo-emblem {
    width: 82px;
    height: 82px;
    border-radius: 24px;
    background: linear-gradient(135deg, #22a7ff 0%, #1d5fe8 52%, #3b38d9 100%);
    box-shadow: 0 14px 28px -6px rgba(29, 95, 232, 0.55), inset 0 2px 6px rgba(255, 255, 255, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
}

.neo-auth-title {
    font-size: 24px;
    font-weight: 700;
    color: #0b132b;
    margin: 0 0 6px;
}
.neo-auth-dark .neo-auth-title { color: #f8fafc; }

.neo-auth-subtitle {
    font-size: 13px;
    color: #64748b;
    margin: 0;
}
.neo-auth-dark .neo-auth-subtitle { color: #94a3b8; }

.neo-steps {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.neo-step {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    color: #94a3b8;
    font-weight: 600;
}

.neo-step.active {
    color: #1d5fe8;
}

.neo-step-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11.5px;
    font-weight: 700;
}

.neo-step.active .neo-step-num {
    background: #1d5fe8;
    color: #ffffff;
}

.neo-step-line {
    width: 36px;
    height: 2px;
    background: #dbe6f7;
    border-radius: 2px;
}

.neo-step-line.active {
    background: #1d5fe8;
}

.neo-field {
    display: flex;
    align-items: center;
    height: 50px;
    padding: 0 16px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.9);
    border: 1.5px solid #dbe6f7;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}

.neo-field:focus-within {
    border-color: #1d5fe8;
    box-shadow: 0 0 0 3px rgba(29, 95, 232, 0.14);
}

.neo-field-icon { color: #64748b; margin-right: 10px; }

.neo-field-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 14px;
    color: #0f172a;
}

.neo-eye-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    display: inline-flex;
}

.neo-submit-btn {
    position: relative;
    width: 100%;
    height: 50px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #22a7ff 0%, #1d5fe8 52%, #3b38d9 100%);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 12px 24px -6px rgba(29, 95, 232, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
}

.neo-submit-btn:disabled { opacity: 0.65; cursor: not-allowed; }

.neo-submit-arrow {
    position: absolute;
    right: 7px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.22);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.neo-link-btn {
    border: none;
    background: transparent;
    color: #1d5fe8;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.neo-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13.5px;
    font-weight: 600;
    color: #1d5fe8;
    text-decoration: none;
}
</style>
