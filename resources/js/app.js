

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

// "Ask to unclaim" without a mail server: record the request, then open the user's own mail program.
Alpine.data('mailtoRequest', (config) => ({
    sending: false,
    error: null,

    async send() {
        this.error = null;
        this.sending = true;
        const message = this.$refs.message.value.trim();

        try {
            const response = await fetch(config.url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': config.token,
                },
                body: JSON.stringify({ message }),
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                this.error = data.errors?.message?.[0] ?? config.failed;

                return;
            }
        } catch {
            this.error = config.failed;

            return;
        } finally {
            this.sending = false;
        }

        const body = config.body + (message ? `\n\n${message}` : '');

        window.location.href = `mailto:${config.to}?subject=${encodeURIComponent(config.subject)}&body=${encodeURIComponent(body)}`;
    },
}));

Alpine.data('themeSwitcher', (labels = {}) => ({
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
        return labels[this.theme] ?? this.theme;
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
        show_in_results: true,
        sortable: false,
        unique_value: false,
        masked: false,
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
                show_in_results: values.show_in_results === undefined ? true : isChecked(values.show_in_results),
                sortable: isChecked(values.sortable),
                unique_value: isChecked(values.unique_value),
                masked: isChecked(values.masked),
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
 * added as chips with Enter (or when the field loses focus). Free text
 * properties can also suggest stored values (suggestUrl): while typing, after a
 * short pause, and through the populate button.
 */
Alpine.data('searchFilter', (config = {}) => ({
    name: config.name ?? '',
    inputType: config.inputType ?? 'text',
    options: Array.isArray(config.options) ? config.options : null,
    selected: Array.isArray(config.selected) ? config.selected : [],
    maxValues: config.maxValues ?? 25,
    removeLabel: config.removeLabel ?? 'Remove',
    suggestUrl: config.suggestUrl ?? null,
    suggestParams: config.suggestParams ?? {},
    suggestOnType: config.suggestOnType ?? true,
    remote: [],
    loading: false,
    query: '',
    open: false,
    active: 0,
    suggestTimer: null,
    suggestRequest: 0,

    get inputId() {
        return `filter-${this.name}`;
    },

    get hasOptions() {
        return this.options !== null;
    },

    get hasRemoteSuggestions() {
        return this.suggestUrl !== null;
    },

    get suggestions() {
        if (this.hasRemoteSuggestions) {
            return this.remote
                .filter((value) => !this.isSelected(value))
                .map((value) => ({ value, label: value }));
        }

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
        this.remote = [];
        this.active = this.hasRemoteSuggestions ? -1 : 0;
    },

    /**
     * Fetches stored values that start with the typed text. Only the latest
     * request is used, so a slow answer for "J" cannot replace the one for "Ja".
     */
    async loadSuggestions() {
        if (!this.hasRemoteSuggestions) {
            return;
        }

        const request = ++this.suggestRequest;
        const params = new URLSearchParams({ ...this.suggestParams, q: this.query.trim() });

        this.loading = true;

        try {
            const response = await fetch(`${this.suggestUrl}?${params}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const body = response.ok ? await response.json() : { suggestions: [] };

            if (request === this.suggestRequest) {
                this.remote = Array.isArray(body.suggestions) ? body.suggestions : [];
                this.active = -1;
                this.open = true;
            }
        } catch (error) {
            if (request === this.suggestRequest) {
                this.remote = [];
            }
        } finally {
            if (request === this.suggestRequest) {
                this.loading = false;
            }
        }
    },

    /** The populate button: show the values for what is typed so far (or the first few). */
    populate() {
        this.loadSuggestions();
    },

    commit() {
        if (this.hasOptions && !this.hasRemoteSuggestions) {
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
        this.open = true;

        if (this.hasRemoteSuggestions) {
            this.active = -1;
            clearTimeout(this.suggestTimer);

            if (this.suggestOnType && this.query.trim() !== '') {
                this.suggestTimer = setTimeout(() => this.loadSuggestions(), 250);
            } else {
                this.suggestRequest++;
                this.remote = [];
            }

            return;
        }

        this.active = 0;
    },

    onEnter() {
        if (this.hasRemoteSuggestions) {
            const option = this.suggestions[this.active];

            if (this.open && option) {
                this.select(option);
            } else {
                this.commit();
            }

            return;
        }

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
        if (!this.hasOptions && !this.hasRemoteSuggestions) {
            return;
        }

        this.open = true;

        const count = this.suggestions.length;

        if (count > 0) {
            this.active = this.hasRemoteSuggestions && this.active === -1
                ? (step > 0 ? 0 : count - 1)
                : (this.active + step + count) % count;
        }
    },

    onBackspace() {
        if (this.query === '' && this.selected.length > 0) {
            this.selected.pop();
        }
    },
}));

Alpine.start();
