/**
 * Language helper for JavaScript
 * Uses translations injected from PHP via window.APP_TRANSLATIONS
 */

const language = {
    /**
     * Get translation by key
     * @param {string} key - Translation key in dot notation (e.g., 'reply.posting')
     * @param {object} params - Parameters to substitute
     * @returns {string} Translated string
     */
    trans(key, params = {}) {
        const translations = window.APP_TRANSLATIONS || {};
        const keys = key.split('.');
        let value = translations;

        // Navigate through nested object
        for (const k of keys) {
            if (value && typeof value === 'object' && k in value) {
                value = value[k];
            } else {
                // Translation not found, return key
                console.warn(`Translation not found: ${key}`);
                return key;
            }
        }

        // Substitute parameters
        if (typeof value === 'string' && Object.keys(params).length > 0) {
            return value.replace(/\{(\w+)\}/g, (match, paramKey) => {
                return params.hasOwnProperty(paramKey) ? params[paramKey] : match;
            });
        }

        return value;
    },

    /**
     * Get current locale
     * @returns {string} Current locale code
     */
    getLocale() {
        return window.APP_LOCALE || 'en';
    },

    /**
     * Alias for trans
     */
    t(key, params = {}) {
        return this.trans(key, params);
    }
};

// Make language globally available
window.language = language;
