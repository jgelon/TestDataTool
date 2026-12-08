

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

Alpine.data('propertyEditor', (initialProperties = []) => {
    const defaultProperty = (key) => ({
        key,
        id: null,
        name: '',
        display_name: '',
        storage_type: 'string',
        control_type: 'textbox',
        required: false,
        searchable: true,
        sortable: false,
        unique_value: false,
        options: '',
    });
    const isChecked = (value) => [true, 1, '1', 'on'].includes(value);
    const properties = Array.isArray(initialProperties)
        ? initialProperties.map((property, index) => {
            const values = property !== null && typeof property === 'object' ? property : {};

            return {
                key: `initial-${index}`,
                id: values.id ?? null,
                name: values.name ?? '',
                display_name: values.display_name ?? '',
                storage_type: values.storage_type ?? 'string',
                control_type: values.control_type ?? 'textbox',
                required: isChecked(values.required),
                searchable: values.searchable === undefined ? true : isChecked(values.searchable),
                sortable: isChecked(values.sortable),
                unique_value: isChecked(values.unique_value),
                options: Array.isArray(values.options)
                    ? values.options.join('\n')
                    : String(values.options ?? ''),
            };
        })
        : [];

    return {
        properties: properties.length > 0 ? properties : [defaultProperty('initial-0')],
        nextPropertyKey: properties.length,

        addProperty() {
            this.properties.push(defaultProperty(`new-${this.nextPropertyKey}`));
            this.nextPropertyKey += 1;
        },

        removeProperty(index) {
            if (this.properties.length > 1) {
                this.properties.splice(index, 1);
            }
        },
    };
});

/**
 * Multi-value filter for the search window.
 *
 * Properties with fixed choices (dropdown, radio, checkbox) offer those choices
 * as autocomplete suggestions. Free-input properties take typed values that are
 * added as chips with Enter (or when the field loses focus). Stored object
 * values are deliberately never suggested, as they stay hidden until claimed.
 */
Alpine.data('searchFilter', (config = {}) => ({
    name: config.name ?? '',
    inputType: config.inputType ?? 'text',
    options: Array.isArray(config.options) ? config.options : null,
    selected: Array.isArray(config.selected) ? config.selected : [],
    maxValues: config.maxValues ?? 25,
    removeLabel: config.removeLabel ?? 'Remove',
    query: '',
    open: false,
    active: 0,

    get inputId() {
        return `filter-${this.name}`;
    },

    get hasOptions() {
        return this.options !== null;
    },

    get suggestions() {
        if (!this.hasOptions) {
            return [];
        }

        const needle = this.query.trim().toLowerCase();

        return this.options.filter((option) => !this.isSelected(option.value)
            && (needle === '' || option.label.toLowerCase().includes(needle)));
    },

    isSelected(value) {
        return this.selected.some((item) => item.value === value);
    },

    add(value, label) {
        if (this.selected.length >= this.maxValues || this.isSelected(value)) {
            return;
        }

        this.selected.push({ value, label });
    },

    select(option) {
        this.add(option.value, option.label);
        this.query = '';
        this.active = 0;
    },

    commit() {
        if (this.hasOptions) {
            return;
        }

        const value = this.query.trim();

        if (value !== '' && value.length <= 255) {
            this.add(value, value);
        }

        this.query = '';
    },

    remove(index) {
        this.selected.splice(index, 1);
    },

    onInput() {
        this.active = 0;
        this.open = true;
    },

    onEnter() {
        if (!this.hasOptions) {
            this.commit();

            return;
        }

        const option = this.suggestions[this.active];

        if (this.open && option) {
            this.select(option);
        }
    },

    onArrow(step) {
        if (!this.hasOptions) {
            return;
        }

        this.open = true;

        if (this.suggestions.length > 0) {
            this.active = (this.active + step + this.suggestions.length) % this.suggestions.length;
        }
    },

    onBackspace() {
        if (this.query === '' && this.selected.length > 0) {
            this.selected.pop();
        }
    },
}));

Alpine.start();
