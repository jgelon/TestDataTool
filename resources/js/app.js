

import Alpine from 'alpinejs';

const themePreferenceKey = 'testdatatool-theme';
const themePreferences = ['light', 'dark', 'system'];
const systemThemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

const getThemePreference = () => {
    const preference = window.localStorage.getItem(themePreferenceKey);

    return themePreferences.includes(preference) ? preference : 'system';
};

const applyThemePreference = (preference) => {
    const useDarkTheme = preference === 'dark'
        || (preference === 'system' && systemThemeQuery.matches);

    document.documentElement.classList.toggle('dark', useDarkTheme);
    document.documentElement.style.colorScheme = useDarkTheme ? 'dark' : 'light';
};

systemThemeQuery.addEventListener('change', () => {
    if (getThemePreference() === 'system') {
        applyThemePreference('system');
    }
});

window.addEventListener('storage', (event) => {
    if (event.key === themePreferenceKey) {
        applyThemePreference(getThemePreference());
    }
});

window.Alpine = Alpine;

Alpine.data('themeSwitcher', () => ({
    theme: getThemePreference(),
    isOpen: false,

    init() {
        this.applyTheme();
        this.storageChangeHandler = (event) => {
            if (event.key === themePreferenceKey) {
                this.theme = getThemePreference();
            }
        };

        window.addEventListener('storage', this.storageChangeHandler);
    },

    destroy() {
        window.removeEventListener('storage', this.storageChangeHandler);
    },

    setTheme(preference) {
        this.theme = preference;
        window.localStorage.setItem(themePreferenceKey, preference);
        this.applyTheme();
        this.isOpen = false;
    },

    currentThemeLabel() {
        const labels = {
            light: 'Light',
            dark: 'Dark',
            system: 'System',
        };

        return labels[this.theme];
    },

    applyTheme() {
        applyThemePreference(this.theme);
    },
}));

Alpine.start();
