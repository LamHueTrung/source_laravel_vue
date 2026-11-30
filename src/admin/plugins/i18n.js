import { createI18n } from 'vue-i18n';
import vi from '@locales/vi.json';
import en from '@locales/en.json';

const savedLocale = localStorage.getItem('app_locale') || 'vi';

export default createI18n({
    legacy: false,
    locale: savedLocale,
    fallbackLocale: 'vi',
    messages: { vi, en },
});
