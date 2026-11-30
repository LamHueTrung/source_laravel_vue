import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import { createVuetify } from 'vuetify';

export default createVuetify({
    theme: {
        defaultTheme: 'light',
        themes: {
            light: {
                colors: {
                    primary: '#1D5FE8',
                    'primary-darken-1': '#1E3A8A',
                    secondary: '#0EA5E9',
                    accent: '#3B82F6',
                    success: '#16A34A',
                    warning: '#D97706',
                    error: '#E11D48',
                    info: '#0284C7',
                    background: '#EDF2FB',
                    surface: '#FFFFFF',
                    'surface-variant': '#EBF2FF',
                    'on-surface': '#0B132B',
                    'on-surface-variant': '#0B132B',
                    'on-background': '#0B132B',
                },
            },
        },
    },
    defaults: {
        VCard: {
            elevation: 0,
            rounded: 'xl',
            border: false,
        },
        VTextField: {
            variant: 'outlined',
            density: 'compact',
            color: 'primary',
            rounded: 'lg',
            hideDetails: 'auto',
        },
        VSelect: {
            variant: 'outlined',
            density: 'compact',
            color: 'primary',
            rounded: 'lg',
            hideDetails: 'auto',
        },
        VAutocomplete: {
            variant: 'outlined',
            density: 'compact',
            color: 'primary',
            rounded: 'lg',
            hideDetails: 'auto',
        },
        VTextarea: {
            variant: 'outlined',
            density: 'compact',
            color: 'primary',
            rounded: 'lg',
            hideDetails: 'auto',
        },
        VBtn: {
            variant: 'flat',
            rounded: 'pill',
            size: 'small',
        },
        VChip: {
            rounded: 'pill',
            size: 'small',
        },
    },
});
