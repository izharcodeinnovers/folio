import { reactive, watch } from "vue";

export const displayPreferences = reactive({
    language: "en", currency: "USD", direction: "ltr", rates: { USD: "1" },
    languages: { en: "English", ar: "العربية", he: "עברית" }, translations: {}, endpoint: "/preferences",
});

export function applyDisplayPreferences(settings = {}) {
    Object.assign(displayPreferences, settings);
    if (typeof document !== "undefined") {
        document.documentElement.lang = displayPreferences.language;
        document.documentElement.dir = displayPreferences.direction;
    }
}

export function watchDisplayPreferences(page, initialDisplay = {}) {
    return watch(
        () => page.props?.display ?? initialDisplay,
        settings => applyDisplayPreferences(settings),
        { immediate: true },
    );
}

let cachedTranslations;
let normalizedKeys = new Map();

export function t(message, replacements = {}) {
    if (typeof message !== "string") return message;
    const translations = displayPreferences.translations;
    const normalized = message.replaceAll("_", " ").toLowerCase();
    if (cachedTranslations !== translations) {
        cachedTranslations = translations;
        normalizedKeys = new Map(Object.keys(translations).map(key => [key.toLowerCase(), key]));
    }
    const key = normalizedKeys.get(normalized);
    const translated = translations[message] ?? translations[key] ?? message;
    return translated.replace(/:(\w+)/g, (match, key) => String(replacements[key] ?? match));
}

export function tc(message, count, replacements = {}) {
    const translated = displayPreferences.translations[message] ?? message;
    const forms = translated.split("|");
    const categories = ["zero", "one", "two", "few", "many", "other"];
    const category = new Intl.PluralRules(displayPreferences.language).select(count);
    const index = forms.length === 2 ? (category === "one" ? 0 : 1) : categories.indexOf(category);
    return (forms[index] ?? forms.at(-1)).replace(/:(\w+)/g, (match, key) => String(({ count, ...replacements })[key] ?? match));
}
