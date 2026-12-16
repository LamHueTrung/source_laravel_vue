<template>
    <div
        ref="rootRef"
        class="swiss-portfolio"
        :class="{ 'is-desktop-stage': isDesktopStage, 'reduced-motion': prefersReducedMotion }"
        @mousemove="onMouseMove"
        @wheel="onWheel"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <!-- Kinetic Architectural Background (creates real depth behind frosted glass) -->
        <div class="kinetic-backdrop" aria-hidden="true">
            <div class="swiss-columns">
                <span v-for="n in 12" :key="n" class="swiss-col-line"></span>
            </div>
            <div ref="blobPrimaryRef" class="arch-blob arch-blob-primary"></div>
            <div ref="blobAccentRef" class="arch-blob arch-blob-accent"></div>
            <div ref="watermarkRef" class="chapter-watermark">
                {{ currentChapterMeta.index }}
            </div>
        </div>

        <!-- Minimalist Custom Cursor Ring (Desktop only) -->
        <div
            v-if="isDesktopStage && !prefersReducedMotion"
            ref="cursorRingRef"
            class="cursor-ring"
            :class="{ 'is-hovering': isCursorHover }"
            aria-hidden="true"
        ></div>

        <!-- Top Frosted Swiss Bar -->
        <header class="swiss-header">
            <div class="swiss-header-inner">
                <button
                    type="button"
                    class="brand-btn"
                    @click="goToChapter(0)"
                    @mouseenter="isCursorHover = true"
                    @mouseleave="isCursorHover = false"
                >
                    <span class="brand-square"></span>
                    <span class="brand-name">LÂM HUỆ TRUNG</span>
                    <span class="brand-sep">/</span>
                    <span class="brand-role-mini">SENIOR ENGINEER</span>
                </button>

                <div class="header-progress hidden lg:flex">
                    <span class="progress-index">{{ currentChapterMeta.index }}</span>
                    <div class="progress-track">
                        <div
                            class="progress-fill"
                            :style="{ width: `${((activeChapter + 1) / chapters.length) * 100}%` }"
                        ></div>
                    </div>
                    <span class="progress-label">{{ currentChapterMeta.label }}</span>
                </div>

                <div class="header-right">
                    <div class="lang-pill" role="group" aria-label="Language">
                        <button
                            type="button"
                            class="lang-opt"
                            :class="{ active: currentLocale === 'vi' }"
                            @click="setLocale('vi')"
                        >
                            VI
                        </button>
                        <button
                            type="button"
                            class="lang-opt"
                            :class="{ active: currentLocale === 'en' }"
                            @click="setLocale('en')"
                        >
                            EN
                        </button>
                    </div>

                    <router-link
                        :to="authStore.isAuthenticated ? '/tong-quan-ban-do' : '/login'"
                        class="portal-link"
                        @mouseenter="isCursorHover = true"
                        @mouseleave="isCursorHover = false"
                    >
                        <Lock class="w-3.5 h-3.5" />
                        <span>{{ t.nav.adminLogin }}</span>
                    </router-link>
                </div>
            </div>
        </header>

        <!-- Right Swiss Chapter Index Rail -->
        <nav class="swiss-rail" aria-label="Chapters">
            <button
                v-for="(ch, idx) in chapters"
                :key="ch.id"
                type="button"
                class="rail-step"
                :class="{ active: activeChapter === idx }"
                @click="goToChapter(idx)"
                @mouseenter="isCursorHover = true"
                @mouseleave="isCursorHover = false"
                :aria-label="`${ch.index} ${ch.label}`"
            >
                <span class="rail-text">{{ ch.label }}</span>
                <span class="rail-num">{{ ch.index }}</span>
                <span class="rail-bar"></span>
            </button>
        </nav>

        <!-- Layered Cinematic Stage -->
        <main ref="stageRef" class="cinematic-stage">
            <!-- ==================== CHAPTER 01: HERO ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 0)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 0 }"
                data-chapter="0"
            >
                <div class="swiss-container hero-grid">
                    <div class="hero-left">
                        <div class="eyebrow-row anim-fade">
                            <span class="live-dot"></span>
                            <span class="mono-eyebrow">{{ t.hero.eyebrow }}</span>
                        </div>

                        <h1 class="hero-display">
                            <span class="mask-line">
                                <span class="mask-inner">{{ t.hero.name }}</span>
                            </span>
                            <span class="mask-line">
                                <span class="mask-inner hero-display-accent">{{ t.hero.role }}</span>
                            </span>
                        </h1>

                        <p class="hero-kicker anim-fade">{{ t.hero.subtitle }}</p>
                        <p class="hero-desc anim-fade">{{ t.hero.summary }}</p>

                        <div class="hero-actions anim-fade">
                            <button
                                type="button"
                                class="cta-solid magnetic-target"
                                @click="goToChapter(3)"
                                @mousemove="onMagneticMove"
                                @mouseleave="onMagneticLeave"
                                @mouseenter="isCursorHover = true"
                            >
                                <span>{{ t.hero.ctaPrimary }}</span>
                                <ArrowUpRight class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                class="cta-frosted magnetic-target"
                                @click="goToChapter(5)"
                                @mousemove="onMagneticMove"
                                @mouseleave="onMagneticLeave"
                                @mouseenter="isCursorHover = true"
                            >
                                <span>{{ t.hero.ctaSecondary }}</span>
                                <Mail class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div class="hero-right anim-card">
                        <div class="frosted-panel hero-metrics-panel" @mousemove="onSheenMove">
                            <div class="panel-top-meta">
                                <span class="mono-tag">IMPACT METRICS · 2025–2026</span>
                                <span class="mono-tag text-blue-600">PRODUCTION</span>
                            </div>

                            <div class="metrics-swiss-list">
                                <div v-for="(m, i) in t.hero.metrics" :key="i" class="metric-row">
                                    <div class="metric-num">{{ m.value }}</div>
                                    <div class="metric-info">
                                        <div class="metric-name">{{ m.label }}</div>
                                        <div class="metric-detail">{{ m.sub }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="hero-bottom-cue anim-fade">
                        <span class="cue-line"></span>
                        <span class="mono-cue">{{ t.nav.scrollHint }}</span>
                    </div>
                </div>
            </section>

            <!-- ==================== CHAPTER 02: SENIOR JOURNEY ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 1)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 1 }"
                data-chapter="1"
            >
                <div class="swiss-container">
                    <div class="chapter-header">
                        <span class="mono-eyebrow anim-fade">{{ t.about.eyebrow }}</span>
                        <h2 class="chapter-heading">
                            <span class="mask-line">
                                <span class="mask-inner">{{ t.about.title }}</span>
                            </span>
                        </h2>
                        <p class="chapter-lead anim-fade">{{ t.about.lead }}</p>
                    </div>

                    <div class="about-asymmetric">
                        <div class="about-pillars">
                            <article
                                v-for="(p, idx) in t.about.pillars"
                                :key="idx"
                                class="frosted-panel pillar-row anim-card"
                                @mousemove="onSheenMove"
                            >
                                <span class="pillar-badge">{{ p.code }}</span>
                                <div>
                                    <h3 class="pillar-h">{{ p.title }}</h3>
                                    <p class="pillar-p">{{ p.desc }}</p>
                                </div>
                            </article>
                        </div>

                        <aside class="frosted-panel timeline-panel anim-card" @mousemove="onSheenMove">
                            <div class="panel-top-meta">
                                <span class="mono-tag flex items-center gap-2">
                                    <Briefcase class="w-3.5 h-3.5 text-blue-600" />
                                    CAREER TIMELINE
                                </span>
                                <span class="mono-tag">02</span>
                            </div>

                            <div class="timeline-entries">
                                <div v-for="(item, idx) in t.about.timeline" :key="idx" class="t-entry">
                                    <div class="t-period">{{ item.period }}</div>
                                    <div class="t-role">{{ item.role }}</div>
                                    <p class="t-desc">{{ item.detail }}</p>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- ==================== CHAPTER 03: CORE STACK ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 2)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 2 }"
                data-chapter="2"
            >
                <div class="swiss-container">
                    <div class="chapter-header">
                        <span class="mono-eyebrow anim-fade">{{ t.skills.eyebrow }}</span>
                        <h2 class="chapter-heading">
                            <span class="mask-line">
                                <span class="mask-inner">{{ t.skills.title }}</span>
                            </span>
                        </h2>
                        <p class="chapter-lead anim-fade">{{ t.skills.subtitle }}</p>
                    </div>

                    <div class="skills-swiss-grid">
                        <article
                            v-for="group in t.skills.groups"
                            :key="group.index"
                            class="frosted-panel skill-tile anim-card"
                            @mousemove="onSheenMove"
                        >
                            <div class="skill-tile-head">
                                <span class="skill-num">{{ group.index }}</span>
                                <component :is="skillIcon(group.index)" class="w-5 h-5 text-blue-600" />
                            </div>
                            <h3 class="skill-h">{{ group.title }}</h3>
                            <p class="skill-p">{{ group.desc }}</p>
                            <div class="chip-wrap">
                                <span v-for="tag in group.tags" :key="tag" class="swiss-chip">
                                    {{ tag }}
                                </span>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <!-- ==================== CHAPTER 04: RYNAN CASE STUDIES ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 3)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 3 }"
                data-chapter="3"
            >
                <div class="swiss-container">
                    <div class="chapter-header compact">
                        <span class="mono-eyebrow anim-fade">{{ t.cases.eyebrow }}</span>
                        <h2 class="chapter-heading">
                            <span class="mask-line">
                                <span class="mask-inner">{{ t.cases.title }}</span>
                            </span>
                        </h2>
                    </div>

                    <div class="cases-stage anim-card">
                        <!-- Left Index List -->
                        <div class="cases-list" role="tablist">
                            <button
                                v-for="(item, idx) in t.cases.items"
                                :key="item.id"
                                type="button"
                                role="tab"
                                :aria-selected="selectedCaseIndex === idx"
                                class="case-index-btn"
                                :class="{ active: selectedCaseIndex === idx }"
                                @click="selectCase(idx)"
                                @mouseenter="isCursorHover = true"
                                @mouseleave="isCursorHover = false"
                            >
                                <span class="case-idx">0{{ idx + 1 }}</span>
                                <div class="case-idx-text">
                                    <div class="case-idx-title">{{ item.title }}</div>
                                    <div class="case-idx-tag">{{ item.tag }}</div>
                                </div>
                                <ArrowRight class="w-4 h-4 case-idx-arrow" />
                            </button>
                        </div>

                        <!-- Right Showcase Stage -->
                        <div class="frosted-panel case-showcase" @mousemove="onSheenMove">
                            <div
                                class="showcase-media"
                                @click="openCaseModal(activeCase)"
                                @mouseenter="isCursorHover = true"
                                @mouseleave="isCursorHover = false"
                            >
                                <Transition name="media-wipe" mode="out-in">
                                    <img
                                        :key="activeCase.id"
                                        :src="activeCase.image"
                                        :alt="activeCase.title"
                                        class="showcase-img"
                                    />
                                </Transition>
                                <div class="showcase-badge">
                                    <Maximize2 class="w-3.5 h-3.5" />
                                    <span>{{ activeCase.year }}</span>
                                </div>
                            </div>

                            <div class="showcase-body">
                                <div class="showcase-pills">
                                    <span v-for="m in activeCase.metrics" :key="m" class="accent-pill">
                                        {{ m }}
                                    </span>
                                </div>
                                <h3 class="showcase-title">{{ activeCase.title }}</h3>
                                <p class="showcase-desc">{{ activeCase.shortDesc }}</p>

                                <div class="showcase-foot">
                                    <div class="chip-wrap">
                                        <span
                                            v-for="tech in activeCase.stack.slice(0, 4)"
                                            :key="tech"
                                            class="swiss-chip"
                                        >
                                            {{ tech }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        class="cta-solid cta-sm"
                                        @click="openCaseModal(activeCase)"
                                        @mouseenter="isCursorHover = true"
                                        @mouseleave="isCursorHover = false"
                                    >
                                        <span>{{ t.cases.viewDetail }}</span>
                                        <ArrowUpRight class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== CHAPTER 05: EARLIER & EDUCATION ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 4)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 4 }"
                data-chapter="4"
            >
                <div class="swiss-container">
                    <div class="chapter-header compact">
                        <span class="mono-eyebrow anim-fade">{{ t.earlier.eyebrow }}</span>
                        <h2 class="chapter-heading">
                            <span class="mask-line">
                                <span class="mask-inner">{{ t.earlier.title }}</span>
                            </span>
                        </h2>
                        <p class="chapter-lead anim-fade">{{ t.earlier.subtitle }}</p>
                    </div>

                    <div class="earlier-swiss-grid">
                        <a
                            v-for="proj in t.earlier.projects"
                            :key="proj.title"
                            :href="proj.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="frosted-panel earlier-tile anim-card"
                            @mousemove="onSheenMove"
                            @mouseenter="isCursorHover = true"
                            @mouseleave="isCursorHover = false"
                        >
                            <div class="earlier-img-box">
                                <img :src="proj.image" :alt="proj.title" loading="lazy" />
                            </div>
                            <div class="earlier-content">
                                <span class="mono-tag text-blue-600">{{ proj.category }}</span>
                                <h3 class="earlier-h">
                                    <span>{{ proj.title }}</span>
                                    <ExternalLink class="w-3.5 h-3.5 shrink-0" />
                                </h3>
                                <p class="earlier-p">{{ proj.desc }}</p>
                            </div>
                        </a>
                    </div>

                    <div class="frosted-panel edu-strip anim-card" @mousemove="onSheenMove">
                        <div class="edu-badge">
                            <GraduationCap class="w-5 h-5 text-blue-600" />
                        </div>
                        <div>
                            <div class="edu-title">{{ t.earlier.education.school }}</div>
                            <div class="edu-sub">
                                {{ t.earlier.education.major }} — {{ t.earlier.education.note }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==================== CHAPTER 06: CONTACT ==================== -->
            <section
                :ref="(el) => setSlideRef(el, 5)"
                class="stage-slide"
                :class="{ 'is-active': activeChapter === 5 }"
                data-chapter="5"
            >
                <div class="swiss-container contact-wrap">
                    <div class="frosted-panel contact-panel anim-card" @mousemove="onSheenMove">
                        <span class="mono-eyebrow">{{ t.contact.eyebrow }}</span>
                        <h2 class="contact-heading">{{ t.contact.title }}</h2>
                        <p class="contact-lead">{{ t.contact.subtitle }}</p>

                        <div class="contact-grid">
                            <div class="contact-cell">
                                <span class="mono-tag">{{ t.contact.emailLabel }}</span>
                                <div class="email-line">
                                    <a :href="`mailto:${contactEmail}`" class="email-val">
                                        {{ contactEmail }}
                                    </a>
                                    <button
                                        type="button"
                                        class="copy-pill"
                                        @click="copyEmail"
                                        @mouseenter="isCursorHover = true"
                                        @mouseleave="isCursorHover = false"
                                    >
                                        <Check v-if="emailCopied" class="w-3.5 h-3.5 text-emerald-600" />
                                        <Copy v-else class="w-3.5 h-3.5" />
                                        <span>{{ emailCopied ? t.contact.copied : t.contact.copyEmail }}</span>
                                    </button>
                                </div>
                            </div>

                            <div class="contact-cell">
                                <span class="mono-tag">{{ t.contact.locationLabel }}</span>
                                <div class="cell-val">{{ t.contact.locationValue }}</div>
                            </div>

                            <div class="contact-cell">
                                <span class="mono-tag">{{ t.contact.statusLabel }}</span>
                                <div class="cell-val flex items-center gap-2">
                                    <span class="live-dot"></span>
                                    <span>{{ t.contact.statusValue }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="contact-foot-actions">
                            <div class="social-links">
                                <a
                                    v-for="s in socialLinks"
                                    :key="s.label"
                                    :href="s.href"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="cta-frosted cta-sm"
                                    @mouseenter="isCursorHover = true"
                                    @mouseleave="isCursorHover = false"
                                >
                                    <span>{{ s.label }}</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </a>
                            </div>

                            <router-link
                                :to="authStore.isAuthenticated ? '/tong-quan-ban-do' : '/login'"
                                class="cta-solid cta-sm"
                                @mouseenter="isCursorHover = true"
                                @mouseleave="isCursorHover = false"
                            >
                                <Lock class="w-3.5 h-3.5" />
                                <span>{{ t.contact.adminCta }}</span>
                            </router-link>
                        </div>
                    </div>

                    <footer class="swiss-footer anim-fade">
                        <span>{{ t.contact.footerNote }}</span>
                        <button
                            type="button"
                            class="top-btn"
                            @click="goToChapter(0)"
                            @mouseenter="isCursorHover = true"
                            @mouseleave="isCursorHover = false"
                        >
                            <ArrowUp class="w-3.5 h-3.5" />
                            <span>01</span>
                        </button>
                    </footer>
                </div>
            </section>
        </main>

        <!-- Case Study Architecture Modal -->
        <Transition name="modal-fade">
            <div
                v-if="modalCase"
                class="modal-overlay"
                role="dialog"
                aria-modal="true"
                :aria-label="modalCase.title"
                @click.self="closeCaseModal"
            >
                <div class="modal-sheet">
                    <div class="modal-top">
                        <div>
                            <span class="mono-eyebrow">{{ modalCase.tag }} · {{ modalCase.year }}</span>
                            <h3 class="modal-h">{{ modalCase.title }}</h3>
                        </div>
                        <button
                            type="button"
                            class="modal-x"
                            @click="closeCaseModal"
                            :aria-label="t.cases.closeDetail"
                        >
                            <X class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="modal-imgs">
                        <img :src="modalCase.image" :alt="modalCase.title" class="modal-photo" />
                        <img
                            v-if="modalCase.secondaryImage"
                            :src="modalCase.secondaryImage"
                            :alt="`${modalCase.title} GIS`"
                            class="modal-photo"
                        />
                    </div>

                    <div class="showcase-pills mb-4">
                        <span v-for="m in modalCase.metrics" :key="m" class="accent-pill">
                            {{ m }}
                        </span>
                    </div>

                    <div class="modal-cols">
                        <div class="modal-col">
                            <h4>{{ t.cases.problemLabel }}</h4>
                            <p>{{ modalCase.problem }}</p>
                        </div>
                        <div class="modal-col">
                            <h4>{{ t.cases.solutionLabel }}</h4>
                            <p>{{ modalCase.solution }}</p>
                        </div>
                        <div class="modal-col">
                            <h4>{{ t.cases.impactLabel }}</h4>
                            <p>{{ modalCase.impact }}</p>
                        </div>
                    </div>

                    <div class="chip-wrap mt-4">
                        <span v-for="tech in modalCase.stack" :key="tech" class="swiss-chip">
                            {{ tech }}
                        </span>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { useI18n } from 'vue-i18n';
import gsap from 'gsap';
import {
    ArrowUpRight,
    ArrowRight,
    ArrowUp,
    Mail,
    Lock,
    Briefcase,
    Server,
    Layout,
    Globe,
    Smartphone,
    Maximize2,
    ExternalLink,
    GraduationCap,
    Copy,
    Check,
    X,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { PORTFOLIO_CONTENT, SOCIAL_LINKS, CONTACT_EMAIL } from './portfolioData';

const { locale } = useI18n();
const authStore = useAuthStore();

const rootRef = ref(null);
const stageRef = ref(null);
const blobPrimaryRef = ref(null);
const blobAccentRef = ref(null);
const watermarkRef = ref(null);
const cursorRingRef = ref(null);
const slideRefs = ref([]);

const currentLocale = ref(locale.value === 'en' ? 'en' : 'vi');
const activeChapter = ref(0);
const selectedCaseIndex = ref(0);
const modalCase = ref(null);
const emailCopied = ref(false);
const isDesktopStage = ref(false);
const prefersReducedMotion = ref(false);
const isCursorHover = ref(false);

let isTransitioning = false;
let wheelCooldown = 0;
let touchStartY = 0;
let quickCursorX = null;
let quickCursorY = null;

// Per-chapter architectural background positions for smooth depth shift
const BLOB_STATES = [
    { pX: '58vw', pY: '-12vh', aX: '-8vw', aY: '58vh' },
    { pX: '8vw', pY: '8vh', aX: '64vw', aY: '52vh' },
    { pX: '62vw', pY: '42vh', aX: '10vw', aY: '-10vh' },
    { pX: '44vw', pY: '-16vh', aX: '-6vw', aY: '46vh' },
    { pX: '12vw', pY: '48vh', aX: '66vw', aY: '-8vh' },
    { pX: '52vw', pY: '18vh', aX: '14vw', aY: '56vh' },
];

const socialLinks = SOCIAL_LINKS;
const contactEmail = CONTACT_EMAIL;

const t = computed(() => PORTFOLIO_CONTENT[currentLocale.value] || PORTFOLIO_CONTENT.vi);
const chapters = computed(() => t.value.nav.chapters);
const currentChapterMeta = computed(() => chapters.value[activeChapter.value] || chapters.value[0]);
const activeCase = computed(() => t.value.cases.items[selectedCaseIndex.value] || t.value.cases.items[0]);

function setSlideRef(el, idx) {
    if (el) slideRefs.value[idx] = el;
}

function setLocale(lang) {
    currentLocale.value = lang;
    locale.value = lang;
}

function skillIcon(index) {
    const map = { '01': Server, '02': Layout, '03': Globe, '04': Smartphone };
    return map[index] || Server;
}

function selectCase(idx) {
    selectedCaseIndex.value = idx;
}

function animateBackdrop(index) {
    const st = BLOB_STATES[index] || BLOB_STATES[0];
    const dur = prefersReducedMotion.value ? 0 : 1.1;
    if (blobPrimaryRef.value) {
        gsap.to(blobPrimaryRef.value, { x: st.pX, y: st.pY, duration: dur, ease: 'expo.out' });
    }
    if (blobAccentRef.value) {
        gsap.to(blobAccentRef.value, { x: st.aX, y: st.aY, duration: dur, ease: 'expo.out' });
    }
    if (watermarkRef.value && !prefersReducedMotion.value) {
        gsap.fromTo(
            watermarkRef.value,
            { y: 40, opacity: 0 },
            { y: 0, opacity: 0.045, duration: 0.9, ease: 'expo.out' }
        );
    }
}

function playSlideEntrance(slideEl) {
    if (!slideEl || prefersReducedMotion.value) return;
    const masks = slideEl.querySelectorAll('.mask-inner');
    const fades = slideEl.querySelectorAll('.anim-fade');
    const cards = slideEl.querySelectorAll('.anim-card');

    if (masks.length) {
        gsap.fromTo(
            masks,
            { yPercent: 110, opacity: 0 },
            { yPercent: 0, opacity: 1, duration: 0.85, stagger: 0.08, ease: 'expo.out' }
        );
    }
    if (fades.length) {
        gsap.fromTo(
            fades,
            { y: 20, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.65, stagger: 0.06, delay: 0.12, ease: 'power3.out' }
        );
    }
    if (cards.length) {
        gsap.fromTo(
            cards,
            { y: 28, opacity: 0, scale: 0.98 },
            { y: 0, opacity: 1, scale: 1, duration: 0.75, stagger: 0.07, delay: 0.15, ease: 'expo.out' }
        );
    }
}

function goToChapter(index) {
    const max = chapters.value.length - 1;
    const target = Math.max(0, Math.min(max, index));

    if (!isDesktopStage.value) {
        activeChapter.value = target;
        slideRefs.value[target]?.scrollIntoView({ behavior: prefersReducedMotion.value ? 'auto' : 'smooth' });
        return;
    }

    if (isTransitioning || target === activeChapter.value) return;
    isTransitioning = true;

    const prevIdx = activeChapter.value;
    const dir = target > prevIdx ? 1 : -1;
    const prevEl = slideRefs.value[prevIdx];
    const nextEl = slideRefs.value[target];

    activeChapter.value = target;
    animateBackdrop(target);

    if (prefersReducedMotion.value) {
        if (prevEl) gsap.set(prevEl, { autoAlpha: 0 });
        if (nextEl) gsap.set(nextEl, { autoAlpha: 1, y: 0, scale: 1 });
        isTransitioning = false;
        return;
    }

    const tl = gsap.timeline({
        onComplete: () => {
            isTransitioning = false;
        },
    });

    // Asymmetric fast exit for outgoing slide
    if (prevEl) {
        tl.to(
            prevEl,
            {
                y: -dir * 54,
                scale: 0.96,
                autoAlpha: 0,
                duration: 0.42,
                ease: 'power3.inOut',
            },
            0
        );
    }

    // Overlapping cinematic entrance for incoming slide
    if (nextEl) {
        tl.fromTo(
            nextEl,
            { y: dir * 64, scale: 1.02, autoAlpha: 0 },
            {
                y: 0,
                scale: 1,
                autoAlpha: 1,
                duration: 0.72,
                ease: 'expo.out',
                onStart: () => playSlideEntrance(nextEl),
            },
            0.18
        );
    }
}

function onWheel(e) {
    if (!isDesktopStage.value || modalCase.value) return;
    e.preventDefault();
    const now = Date.now();
    if (isTransitioning || now - wheelCooldown < 550 || Math.abs(e.deltaY) < 16) return;
    wheelCooldown = now;
    goToChapter(activeChapter.value + (e.deltaY > 0 ? 1 : -1));
}

function onTouchStart(e) {
    if (!isDesktopStage.value || modalCase.value) return;
    touchStartY = e.touches[0].clientY;
}

function onTouchEnd(e) {
    if (!isDesktopStage.value || modalCase.value) return;
    const delta = touchStartY - e.changedTouches[0].clientY;
    if (Math.abs(delta) > 48) {
        goToChapter(activeChapter.value + (delta > 0 ? 1 : -1));
    }
}

function onKeydown(e) {
    if (e.key === 'Escape' && modalCase.value) {
        closeCaseModal();
        return;
    }
    if (!isDesktopStage.value || modalCase.value) return;
    if (['ArrowDown', 'PageDown', ' '].includes(e.key)) {
        e.preventDefault();
        goToChapter(activeChapter.value + 1);
    } else if (['ArrowUp', 'PageUp'].includes(e.key)) {
        e.preventDefault();
        goToChapter(activeChapter.value - 1);
    } else if (e.key === 'Home') {
        e.preventDefault();
        goToChapter(0);
    } else if (e.key === 'End') {
        e.preventDefault();
        goToChapter(chapters.value.length - 1);
    }
}

function onMouseMove(e) {
    if (prefersReducedMotion.value || !isDesktopStage.value) return;
    quickCursorX?.(e.clientX);
    quickCursorY?.(e.clientY);
}

function onSheenMove(e) {
    if (prefersReducedMotion.value) return;
    const rect = e.currentTarget.getBoundingClientRect();
    e.currentTarget.style.setProperty('--mx', `${e.clientX - rect.left}px`);
    e.currentTarget.style.setProperty('--my', `${e.clientY - rect.top}px`);
}

function onMagneticMove(e) {
    if (prefersReducedMotion.value || !isDesktopStage.value) return;
    const el = e.currentTarget;
    const rect = el.getBoundingClientRect();
    const dx = (e.clientX - (rect.left + rect.width / 2)) * 0.22;
    const dy = (e.clientY - (rect.top + rect.height / 2)) * 0.22;
    gsap.to(el, { x: dx, y: dy, duration: 0.28, ease: 'power3.out' });
}

function onMagneticLeave(e) {
    isCursorHover.value = false;
    gsap.to(e.currentTarget, { x: 0, y: 0, duration: 0.45, ease: 'elastic.out(1, 0.5)' });
}

function openCaseModal(item) {
    modalCase.value = item;
}

function closeCaseModal() {
    modalCase.value = null;
}

async function copyEmail() {
    try {
        await navigator.clipboard.writeText(contactEmail);
        emailCopied.value = true;
        setTimeout(() => {
            emailCopied.value = false;
        }, 2000);
    } catch {
        // Clipboard unavailable
    }
}

function syncStageMode() {
    const desktop = window.innerWidth >= 1024 && window.innerHeight >= 680;
    isDesktopStage.value = desktop;

    slideRefs.value.forEach((el, idx) => {
        if (!el) return;
        if (desktop) {
            gsap.set(el, {
                autoAlpha: idx === activeChapter.value ? 1 : 0,
                y: 0,
                scale: 1,
            });
        } else {
            gsap.set(el, { clearProps: 'all' });
        }
    });
}

onMounted(async () => {
    prefersReducedMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    await nextTick();
    syncStageMode();
    animateBackdrop(0);

    if (!prefersReducedMotion.value && cursorRingRef.value) {
        quickCursorX = gsap.quickTo(cursorRingRef.value, 'x', { duration: 0.24, ease: 'power3.out' });
        quickCursorY = gsap.quickTo(cursorRingRef.value, 'y', { duration: 0.24, ease: 'power3.out' });
    }

    if (isDesktopStage.value && slideRefs.value[0]) {
        playSlideEntrance(slideRefs.value[0]);
    }

    window.addEventListener('resize', syncStageMode);
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', syncStageMode);
    window.removeEventListener('keydown', onKeydown);
});
</script>

<style scoped>
/* =========================================================================
   SWISS MODERNISM 2.0 + HIGH-CONTRAST FROSTED GLASS + CINEMATIC STAGE
   ========================================================================= */
.swiss-portfolio {
    --paper: #f3f3f0;
    --ink: #09090b;
    --ink-2: #3f3f46;
    --ink-3: #71717a;
    --accent: #2563eb;
    --emerald: #059669;
    --glass: rgba(255, 255, 255, 0.58);
    --glass-strong: rgba(255, 255, 255, 0.78);
    --line: rgba(9, 9, 11, 0.1);

    position: relative;
    width: 100%;
    min-height: 100vh;
    background: var(--paper);
    color: var(--ink);
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
}

.swiss-portfolio.is-desktop-stage {
    height: 100vh;
    overflow: hidden;
}

/* Kinetic Architectural Backdrop */
.kinetic-backdrop {
    position: fixed;
    inset: 0;
    z-index: 0;
    pointer-events: none;
    overflow: hidden;
}

.swiss-columns {
    position: absolute;
    inset: 0;
    max-width: 1280px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    padding: 0 32px;
}

.swiss-col-line {
    border-right: 1px solid rgba(9, 9, 11, 0.04);
}

.swiss-col-line:first-child {
    border-left: 1px solid rgba(9, 9, 11, 0.04);
}

.arch-blob {
    position: absolute;
    top: 0;
    left: 0;
    border-radius: 9999px;
    filter: blur(88px);
    will-change: transform;
}

.arch-blob-primary {
    width: 48vw;
    height: 48vw;
    max-width: 680px;
    max-height: 680px;
    background: radial-gradient(circle, rgba(37, 99, 235, 0.32) 0%, rgba(37, 99, 235, 0.08) 48%, transparent 72%);
}

.arch-blob-accent {
    width: 42vw;
    height: 42vw;
    max-width: 580px;
    max-height: 580px;
    background: radial-gradient(circle, rgba(13, 148, 136, 0.28) 0%, rgba(13, 148, 136, 0.06) 50%, transparent 72%);
}

.chapter-watermark {
    position: absolute;
    right: 6vw;
    bottom: -4vh;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: clamp(14rem, 28vw, 26rem);
    font-weight: 900;
    line-height: 0.8;
    letter-spacing: -0.06em;
    color: var(--ink);
    opacity: 0.045;
    user-select: none;
}

/* Minimalist Cursor Ring */
.cursor-ring {
    position: fixed;
    top: -16px;
    left: -16px;
    width: 32px;
    height: 32px;
    border-radius: 9999px;
    border: 1.5px solid rgba(9, 9, 11, 0.35);
    pointer-events: none;
    z-index: 80;
    transition: width 0.2s ease, height 0.2s ease, top 0.2s ease, left 0.2s ease, border-color 0.2s ease, background 0.2s ease;
    will-change: transform;
}

.cursor-ring.is-hovering {
    top: -24px;
    left: -24px;
    width: 48px;
    height: 48px;
    border-color: var(--accent);
    background: rgba(37, 99, 235, 0.07);
}

/* Fixed Swiss Frosted Header */
.swiss-header {
    position: fixed;
    top: 18px;
    left: 50%;
    transform: translateX(-50%);
    width: min(1240px, calc(100% - 32px));
    z-index: 40;
}

.swiss-header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 18px;
    background: rgba(255, 255, 255, 0.62);
    backdrop-filter: blur(22px) saturate(180%);
    -webkit-backdrop-filter: blur(22px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.85);
    box-shadow: 0 8px 30px -12px rgba(9, 9, 11, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);
    border-radius: 12px;
}

.brand-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    color: var(--ink);
}

.brand-square {
    width: 10px;
    height: 10px;
    background: var(--ink);
}

.brand-name {
    font-weight: 800;
    font-size: 0.84rem;
    letter-spacing: 0.08em;
}

.brand-sep {
    color: var(--ink-3);
}

.brand-role-mini {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--ink-2);
    letter-spacing: 0.08em;
}

.header-progress {
    align-items: center;
    gap: 12px;
}

.progress-index {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.74rem;
    font-weight: 700;
    color: var(--accent);
}

.progress-track {
    width: 96px;
    height: 2px;
    background: rgba(9, 9, 11, 0.12);
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: var(--ink);
    transition: width 0.55s cubic-bezier(0.16, 1, 0.3, 1);
}

.progress-label {
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--ink-2);
}

.header-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.lang-pill {
    display: inline-flex;
    padding: 3px;
    border-radius: 8px;
    background: rgba(9, 9, 11, 0.06);
}

.lang-opt {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 4px 8px;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: var(--ink-3);
    cursor: pointer;
    transition: all 0.2s ease;
}

.lang-opt.active {
    background: #ffffff;
    color: var(--ink);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.portal-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--ink);
    text-decoration: none;
    border: 1px solid var(--line);
    background: rgba(255, 255, 255, 0.75);
    transition: all 0.2s ease;
}

.portal-link:hover {
    background: var(--ink);
    color: #ffffff;
    border-color: var(--ink);
}

/* Right Swiss Chapter Rail */
.swiss-rail {
    position: fixed;
    right: 22px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 35;
    display: none;
    flex-direction: column;
    gap: 14px;
}

@media (min-width: 1024px) {
    .swiss-rail {
        display: flex;
    }
}

.rail-step {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
}

.rail-text {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--ink);
    opacity: 0;
    transform: translateX(6px);
    transition: all 0.22s ease;
    pointer-events: none;
}

.rail-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.68rem;
    font-weight: 600;
    color: var(--ink-3);
    transition: color 0.2s ease;
}

.rail-bar {
    width: 14px;
    height: 2px;
    background: rgba(9, 9, 11, 0.2);
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.rail-step:hover .rail-text,
.rail-step.active .rail-text {
    opacity: 1;
    transform: translateX(0);
}

.rail-step.active .rail-num {
    color: var(--accent);
}

.rail-step.active .rail-bar {
    width: 30px;
    background: var(--ink);
}

/* Cinematic Stage & Slides */
.cinematic-stage {
    position: relative;
    z-index: 10;
    width: 100%;
    min-height: 100vh;
}

.is-desktop-stage .cinematic-stage {
    height: 100vh;
    overflow: hidden;
}

.stage-slide {
    width: 100%;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 96px 24px 48px;
}

.is-desktop-stage .stage-slide {
    position: absolute;
    inset: 0;
    height: 100vh;
    padding: 84px 80px 36px;
    visibility: hidden;
}

.is-desktop-stage .stage-slide.is-active {
    visibility: visible;
    z-index: 5;
}

.swiss-container {
    width: 100%;
    max-width: 1180px;
    margin: 0 auto;
}

/* Frosted Glass Panel with Interactive Cursor Sheen */
.frosted-panel {
    position: relative;
    background: var(--glass);
    backdrop-filter: blur(24px) saturate(180%);
    -webkit-backdrop-filter: blur(24px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.82);
    box-shadow:
        0 18px 40px -20px rgba(9, 9, 11, 0.14),
        inset 0 1px 0 rgba(255, 255, 255, 0.92);
    border-radius: 16px;
    overflow: hidden;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
}

.frosted-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(
        340px circle at var(--mx, -200px) var(--my, -200px),
        rgba(255, 255, 255, 0.55),
        transparent 60%
    );
    opacity: 0;
    transition: opacity 0.25s ease;
    pointer-events: none;
}

.frosted-panel:hover::before {
    opacity: 1;
}

.frosted-panel:hover {
    border-color: rgba(37, 99, 235, 0.3);
    box-shadow:
        0 24px 48px -20px rgba(9, 9, 11, 0.18),
        inset 0 1px 0 rgba(255, 255, 255, 1);
}

/* Typography & Mask Lines */
.mask-line {
    display: block;
    overflow: hidden;
    padding: 0.08em 0 0.14em;
    margin: -0.08em 0 -0.14em;
}

.mask-inner {
    display: block;
}

.mono-eyebrow {
    display: inline-block;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: var(--accent);
    text-transform: uppercase;
}

.mono-tag {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    color: var(--ink-3);
    text-transform: uppercase;
}

.chapter-header {
    margin-bottom: 28px;
}

.chapter-header.compact {
    margin-bottom: 18px;
}

.chapter-heading {
    font-size: clamp(1.9rem, 3.4vw, 3rem);
    font-weight: 900;
    line-height: 1.22;
    letter-spacing: -0.03em;
    color: var(--ink);
    margin: 8px 0 10px;
}

.chapter-lead {
    font-size: 0.98rem;
    line-height: 1.6;
    color: var(--ink-2);
    max-width: 720px;
    margin: 0;
}

/* Buttons */
.cta-solid {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 24px;
    border-radius: 10px;
    background: var(--ink);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.86rem;
    border: 1px solid var(--ink);
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.cta-solid:hover {
    background: var(--accent);
    border-color: var(--accent);
}

.cta-frosted {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 24px;
    border-radius: 10px;
    background: var(--glass-strong);
    backdrop-filter: blur(16px);
    color: var(--ink);
    font-weight: 700;
    font-size: 0.86rem;
    border: 1px solid var(--line);
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s ease;
}

.cta-frosted:hover {
    background: #ffffff;
    border-color: var(--ink);
}

.cta-sm {
    padding: 9px 15px;
    font-size: 0.78rem;
    border-radius: 8px;
}

.swiss-chip {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.69rem;
    font-weight: 600;
    padding: 4px 9px;
    border-radius: 6px;
    background: rgba(9, 9, 11, 0.055);
    color: var(--ink-2);
}

.accent-pill {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.1);
    color: var(--accent);
}

/* ==================== CHAPTER 01: HERO ==================== */
.hero-grid {
    display: grid;
    grid-template-columns: 1.35fr 0.95fr;
    gap: 36px;
    align-items: center;
}

.eyebrow-row {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 18px;
}

.live-dot {
    width: 8px;
    height: 8px;
    border-radius: 9999px;
    background: var(--emerald);
    box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.2);
}

.hero-display {
    font-size: clamp(2.9rem, 6.2vw, 5.4rem);
    font-weight: 900;
    line-height: 1.14;
    letter-spacing: -0.04em;
    color: var(--ink);
    margin: 0 0 18px;
}

.hero-display-accent {
    font-size: clamp(1.45rem, 2.8vw, 2.35rem);
    font-weight: 700;
    letter-spacing: -0.03em;
    color: var(--accent);
    margin-top: 10px;
}

.hero-kicker {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--ink-3);
    margin: 0 0 14px;
}

.hero-desc {
    font-size: 1rem;
    line-height: 1.65;
    color: var(--ink-2);
    max-width: 580px;
    margin: 0 0 26px;
}

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.hero-metrics-panel {
    padding: 24px 26px;
}

.panel-top-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--line);
    margin-bottom: 16px;
}

.metrics-swiss-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.metric-row {
    display: grid;
    grid-template-columns: 112px 1fr;
    gap: 14px;
    align-items: baseline;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(9, 9, 11, 0.06);
}

.metric-row:last-child {
    padding-bottom: 0;
    border-bottom: none;
}

.metric-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 1.35rem;
    font-weight: 800;
    color: var(--ink);
    letter-spacing: -0.03em;
}

.metric-name {
    font-size: 0.86rem;
    font-weight: 700;
    color: var(--ink);
}

.metric-detail {
    font-size: 0.74rem;
    color: var(--ink-3);
    margin-top: 2px;
}

.hero-bottom-cue {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 8px;
}

.cue-line {
    width: 36px;
    height: 1px;
    background: var(--ink);
}

.mono-cue {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    color: var(--ink-3);
}

/* ==================== CHAPTER 02: ABOUT ==================== */
.about-asymmetric {
    display: grid;
    grid-template-columns: 1.35fr 0.95fr;
    gap: 20px;
    align-items: stretch;
}

.about-pillars {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.pillar-row {
    display: grid;
    grid-template-columns: 64px 1fr;
    gap: 16px;
    padding: 18px 22px;
    align-items: start;
}

.pillar-badge {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    font-weight: 800;
    padding: 6px 0;
    text-align: center;
    border-radius: 6px;
    background: var(--ink);
    color: #ffffff;
}

.pillar-h {
    font-size: 0.98rem;
    font-weight: 800;
    margin: 0 0 6px;
    color: var(--ink);
}

.pillar-p {
    font-size: 0.84rem;
    line-height: 1.55;
    color: var(--ink-2);
    margin: 0;
}

.timeline-panel {
    padding: 22px 24px;
    display: flex;
    flex-direction: column;
}

.timeline-entries {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.t-entry {
    padding-left: 16px;
    border-left: 2px solid var(--ink);
}

.t-period {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--accent);
    margin-bottom: 4px;
}

.t-role {
    font-size: 0.94rem;
    font-weight: 800;
    color: var(--ink);
    margin-bottom: 6px;
}

.t-desc {
    font-size: 0.83rem;
    line-height: 1.55;
    color: var(--ink-2);
    margin: 0;
}

/* ==================== CHAPTER 03: SKILLS ==================== */
.skills-swiss-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.skill-tile {
    padding: 22px 24px;
}

.skill-tile-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.skill-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.78rem;
    font-weight: 800;
    color: var(--ink-3);
}

.skill-h {
    font-size: 1.08rem;
    font-weight: 800;
    margin: 0 0 6px;
    color: var(--ink);
}

.skill-p {
    font-size: 0.84rem;
    line-height: 1.5;
    color: var(--ink-2);
    margin: 0 0 14px;
}

.chip-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

/* ==================== CHAPTER 04: CASE STUDIES ==================== */
.cases-stage {
    display: grid;
    grid-template-columns: 0.88fr 1.32fr;
    gap: 20px;
    align-items: stretch;
}

.cases-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.case-index-btn {
    display: flex;
    align-items: center;
    gap: 14px;
    text-align: left;
    padding: 14px 16px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.5);
    backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.75);
    cursor: pointer;
    transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
}

.case-index-btn:hover {
    background: rgba(255, 255, 255, 0.85);
    transform: translateX(4px);
}

.case-index-btn.active {
    background: var(--ink);
    color: #ffffff;
    border-color: var(--ink);
    transform: translateX(6px);
    box-shadow: 0 14px 28px -12px rgba(9, 9, 11, 0.35);
}

.case-idx {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.76rem;
    font-weight: 700;
    opacity: 0.6;
}

.case-idx-text {
    flex: 1;
    min-width: 0;
}

.case-idx-title {
    font-size: 0.88rem;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.case-idx-tag {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.68rem;
    opacity: 0.68;
    margin-top: 2px;
}

.case-idx-arrow {
    opacity: 0.35;
    transition: transform 0.25s ease;
}

.case-index-btn.active .case-idx-arrow {
    opacity: 1;
    transform: translateX(4px);
}

.case-showcase {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.showcase-media {
    position: relative;
    width: 100%;
    height: 245px;
    border-radius: 10px;
    overflow: hidden;
    background: #e4e4e7;
    cursor: pointer;
}

.showcase-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.55s cubic-bezier(0.16, 1, 0.3, 1);
}

.showcase-media:hover .showcase-img {
    transform: scale(1.04);
}

.showcase-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 6px;
    background: rgba(9, 9, 11, 0.8);
    color: #ffffff;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
}

.showcase-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 8px;
}

.showcase-title {
    font-size: 1.2rem;
    font-weight: 800;
    margin: 0 0 6px;
    color: var(--ink);
}

.showcase-desc {
    font-size: 0.86rem;
    line-height: 1.55;
    color: var(--ink-2);
    margin: 0 0 14px;
}

.showcase-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.media-wipe-enter-active,
.media-wipe-leave-active {
    transition: opacity 0.28s ease, transform 0.36s cubic-bezier(0.16, 1, 0.3, 1);
}

.media-wipe-enter-from {
    opacity: 0;
    transform: scale(1.04);
}

.media-wipe-leave-to {
    opacity: 0;
    transform: scale(0.98);
}

/* ==================== CHAPTER 05: EARLIER ==================== */
.earlier-swiss-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}

.earlier-tile {
    display: flex;
    flex-direction: column;
    text-decoration: none;
    color: inherit;
}

.earlier-img-box {
    width: 100%;
    height: 126px;
    overflow: hidden;
    background: #e4e4e7;
}

.earlier-img-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
}

.earlier-tile:hover .earlier-img-box img {
    transform: scale(1.06);
}

.earlier-content {
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}

.earlier-h {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    font-size: 0.9rem;
    font-weight: 800;
    margin: 0;
    color: var(--ink);
}

.earlier-p {
    font-size: 0.78rem;
    line-height: 1.5;
    color: var(--ink-2);
    margin: 0;
}

.edu-strip {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px 20px;
}

.edu-badge {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: rgba(37, 99, 235, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    shrink: 0;
}

.edu-title {
    font-size: 0.94rem;
    font-weight: 800;
    color: var(--ink);
}

.edu-sub {
    font-size: 0.82rem;
    color: var(--ink-2);
}

/* ==================== CHAPTER 06: CONTACT ==================== */
.contact-wrap {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.contact-panel {
    padding: 36px 40px;
}

.contact-heading {
    font-size: clamp(1.85rem, 3.4vw, 2.8rem);
    font-weight: 900;
    letter-spacing: -0.03em;
    line-height: 1.22;
    margin: 8px 0 12px;
    color: var(--ink);
}

.contact-lead {
    font-size: 0.98rem;
    line-height: 1.6;
    color: var(--ink-2);
    max-width: 660px;
    margin: 0 0 26px;
}

.contact-grid {
    display: grid;
    grid-template-columns: 1.35fr 1fr 1fr;
    gap: 14px;
    margin-bottom: 26px;
}

.contact-cell {
    padding: 16px 18px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.72);
    border: 1px solid var(--line);
}

.email-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 6px;
}

.email-val {
    font-weight: 800;
    font-size: 0.92rem;
    color: var(--ink);
    text-decoration: none;
}

.email-val:hover {
    color: var(--accent);
}

.copy-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid var(--line);
    background: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--ink-2);
    cursor: pointer;
}

.cell-val {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--ink);
    margin-top: 6px;
}

.contact-foot-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
}

.social-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.swiss-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.78rem;
    color: var(--ink-3);
    padding: 0 4px;
}

.top-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    background: var(--glass-strong);
    border: 1px solid var(--line);
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--ink);
    cursor: pointer;
}

/* ==================== MODAL ==================== */
.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 70;
    background: rgba(9, 9, 11, 0.56);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-sheet {
    width: min(880px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.96);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 32px 64px -18px rgba(9, 9, 11, 0.35);
    padding: 24px 28px;
}

.modal-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--line);
    margin-bottom: 18px;
}

.modal-h {
    font-size: 1.38rem;
    font-weight: 900;
    margin: 4px 0 0;
    color: var(--ink);
}

.modal-x {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid var(--line);
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: var(--ink);
}

.modal-imgs {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}

.modal-photo {
    width: 100%;
    max-height: 290px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--line);
}

.modal-cols {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.modal-col {
    padding: 14px 16px;
    border-radius: 10px;
    background: #f4f4f5;
}

.modal-col h4 {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--accent);
    margin: 0 0 6px;
}

.modal-col p {
    font-size: 0.84rem;
    line-height: 1.55;
    color: var(--ink-2);
    margin: 0;
}

.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.22s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}

/* Responsive */
@media (max-width: 1023px) {
    .hero-grid,
    .about-asymmetric,
    .cases-stage,
    .contact-grid,
    .modal-cols {
        grid-template-columns: 1fr;
    }

    .skills-swiss-grid,
    .earlier-swiss-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .contact-panel {
        padding: 24px 20px;
    }
}

@media (max-width: 639px) {
    .skills-swiss-grid,
    .earlier-swiss-grid {
        grid-template-columns: 1fr;
    }

    .brand-sep,
    .brand-role-mini {
        display: none;
    }

    .metric-row {
        grid-template-columns: 92px 1fr;
    }
}
</style>
