<template>
    <div class="status-3d-shell" :class="`theme-${accentColor}`">
        <!-- Floating 3D Soft Embossed Orbs -->
        <div class="orb orb-1" />
        <div class="orb orb-2" />
        <div class="orb orb-3" />
        <div class="orb orb-4" />

        <div class="status-3d-stage">
            <div class="status-3d-card">
                <!-- 3D Squircle Floating Emblem -->
                <div class="emblem-wrap">
                    <div class="emblem-halo" />
                    <div class="emblem-squircle">
                        <v-icon :icon="icon" size="46" color="white" />
                    </div>
                </div>

                <!-- 3D Extruded Status Code -->
                <div class="status-code-3d" :data-code="code">
                    {{ code }}
                </div>

                <div class="status-pill-badge">
                    <span class="status-dot" />
                    <span>HTTP {{ code }}</span>
                </div>

                <h1 class="status-title">{{ title }}</h1>
                <p class="status-desc">{{ description }}</p>

                <slot />

                <div class="status-actions">
                    <button v-if="showBack" type="button" class="btn-3d-secondary" @click="router.back()">
                        <v-icon icon="mdi-arrow-left" size="18" />
                        <span>Quay lại</span>
                    </button>
                    <router-link :to="homeRoute" class="btn-3d-primary">
                        <v-icon icon="mdi-home-outline" size="18" color="white" />
                        <span>{{ homeLabel }}</span>
                    </router-link>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

defineProps({
    code: { type: [String, Number], required: true },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    icon: { type: String, default: 'mdi-alert-circle-outline' },
    accentColor: { type: String, default: 'primary' },
    showBack: { type: Boolean, default: true },
    homeLabel: { type: String, default: 'Về trang chủ' },
});

const router = useRouter();
const auth = useAuthStore();
const homeRoute = computed(() => auth.defaultRoute || '/');
</script>

<style scoped>
.status-3d-shell {
    --accent-1: #38bdf8;
    --accent-2: #1d5fe8;
    --accent-3: #3b38d9;
    --accent-soft: rgba(29, 95, 232, 0.14);
    --accent-shadow: rgba(29, 95, 232, 0.42);
    --accent-depth: #1e3a8a;

    position: relative;
    min-height: 100vh;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 20px;
    overflow: hidden;
    border-radius: 0;
    background: radial-gradient(circle at 20% 20%, #f5f9ff 0%, #e6effd 55%, #edf3ff 100%);
}

.status-3d-shell.theme-error {
    --accent-1: #fb7185;
    --accent-2: #e11d48;
    --accent-3: #be123c;
    --accent-soft: rgba(225, 29, 72, 0.13);
    --accent-shadow: rgba(225, 29, 72, 0.4);
    --accent-depth: #881337;
    background: radial-gradient(circle at 20% 20%, #fff5f7 0%, #ffe8ee 55%, #f6eff9 100%);
}

.status-3d-shell.theme-warning {
    --accent-1: #fbbf24;
    --accent-2: #ea580c;
    --accent-3: #c2410c;
    --accent-soft: rgba(234, 88, 12, 0.14);
    --accent-shadow: rgba(234, 88, 12, 0.38);
    --accent-depth: #7c2d12;
    background: radial-gradient(circle at 20% 20%, #fffbeb 0%, #fef3c7 55%, #fff7ed 100%);
}

/* Floating 3D Orbs */
.orb {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.92), var(--accent-soft));
    border: 2px solid rgba(255, 255, 255, 0.85);
    box-shadow: 20px 24px 48px rgba(130, 155, 200, 0.32), -14px -14px 36px rgba(255, 255, 255, 0.95);
    pointer-events: none;
    animation: floatOrb 7s ease-in-out infinite;
}

.orb-1 { width: 220px; height: 220px; top: -60px; left: -50px; animation-delay: 0s; }
.orb-2 { width: 130px; height: 130px; top: 18%; right: 8%; animation-delay: 1.5s; }
.orb-3 { width: 170px; height: 170px; bottom: -55px; left: 10%; animation-delay: 3s; }
.orb-4 { width: 250px; height: 250px; bottom: -85px; right: -60px; animation-delay: 2s; }

.status-3d-stage {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 540px;
    perspective: 1100px;
}

.status-3d-card {
    background: rgba(255, 255, 255, 0.82);
    backdrop-filter: blur(20px);
    border: 2px solid rgba(255, 255, 255, 0.95);
    border-radius: 30px;
    padding: 44px 36px 40px;
    text-align: center;
    box-shadow:
        24px 28px 60px rgba(136, 160, 205, 0.36),
        -16px -16px 40px rgba(255, 255, 255, 0.96),
        inset 0 1px 0 rgba(255, 255, 255, 1);
    transform: rotateX(1.5deg);
    transition: transform 0.35s ease, box-shadow 0.35s ease;
}

.status-3d-card:hover {
    transform: rotateX(0deg) translateY(-4px);
    box-shadow:
        28px 34px 68px rgba(136, 160, 205, 0.42),
        -16px -16px 44px rgba(255, 255, 255, 0.98);
}

/* 3D Emblem */
.emblem-wrap {
    position: relative;
    width: 104px;
    height: 104px;
    margin: 0 auto 22px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.emblem-halo {
    position: absolute;
    inset: -10px;
    border-radius: 34px;
    background: var(--accent-soft);
    animation: pulseHalo 3s ease-in-out infinite;
}

.emblem-squircle {
    position: relative;
    width: 92px;
    height: 92px;
    border-radius: 28px;
    background: linear-gradient(145deg, var(--accent-1) 0%, var(--accent-2) 55%, var(--accent-3) 100%);
    border: 2px solid rgba(255, 255, 255, 0.7);
    box-shadow:
        0 18px 34px -8px var(--accent-shadow),
        inset 0 3px 6px rgba(255, 255, 255, 0.55),
        inset 0 -6px 12px rgba(0, 0, 0, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
    animation: floatBadge 4s ease-in-out infinite;
}

/* 3D Extruded Code */
.status-code-3d {
    font-size: 5.2rem;
    font-weight: 900;
    line-height: 1;
    letter-spacing: -0.03em;
    background: linear-gradient(180deg, var(--accent-1) 0%, var(--accent-2) 60%, var(--accent-3) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    filter: drop-shadow(0 6px 0 var(--accent-soft)) drop-shadow(0 14px 20px var(--accent-shadow));
    margin-bottom: 12px;
}

.status-pill-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 14px;
    border-radius: 999px;
    background: var(--accent-soft);
    color: var(--accent-2);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.08em;
    margin-bottom: 16px;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--accent-2);
    box-shadow: 0 0 0 3px var(--accent-soft);
}

.status-title {
    font-size: 1.55rem;
    font-weight: 700;
    color: #0b132b;
    margin: 0 0 10px;
}

.status-desc {
    font-size: 0.94rem;
    line-height: 1.6;
    color: #53647e;
    max-width: 420px;
    margin: 0 auto 28px;
}

.status-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 14px;
}

.btn-3d-secondary,
.btn-3d-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 46px;
    padding: 0 24px;
    border-radius: 999px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.btn-3d-secondary {
    background: linear-gradient(145deg, #ffffff, #edf3ff);
    color: #1e293b;
    border: 1.5px solid rgba(255, 255, 255, 0.95);
    box-shadow: 6px 8px 18px rgba(154, 178, 220, 0.35), -4px -4px 12px rgba(255, 255, 255, 0.95);
}

.btn-3d-secondary:hover {
    transform: translateY(-2px);
}

.btn-3d-primary {
    background: linear-gradient(135deg, var(--accent-1) 0%, var(--accent-2) 55%, var(--accent-3) 100%);
    color: #ffffff;
    border: none;
    box-shadow: 0 12px 24px -6px var(--accent-shadow), inset 0 2px 4px rgba(255, 255, 255, 0.4);
}

.btn-3d-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 28px -6px var(--accent-shadow), inset 0 2px 4px rgba(255, 255, 255, 0.45);
}

@keyframes floatOrb {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-14px) scale(1.03); }
}

@keyframes floatBadge {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}

@keyframes pulseHalo {
    0%, 100% { transform: scale(1); opacity: 0.7; }
    50% { transform: scale(1.1); opacity: 0.35; }
}
</style>
