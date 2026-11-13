<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import axios from "axios";
import { displayPreferences as preferences, t } from "@/Composables/useDisplayPreferences";
const open = ref(false);
const saving = ref(false);
const error = ref("");
async function save(key, event) {
    if (saving.value) return;
    saving.value = true;
    error.value = "";
    try {
        await axios.patch(preferences.endpoint, {
            language: preferences.language, currency: preferences.currency, [key]: event.target.value,
        });
        router.reload({ only: ["display"], preserveState: true, preserveScroll: true,
            onFinish: () => { saving.value = false; },
            onError: () => { error.value = t("Could not save preferences. Please try again."); },
        });
    } catch {
        error.value = t("Could not save preferences. Please try again.");
        event.target.value = preferences[key];
        saving.value = false;
    }
}
</script>
<template>
    <div class="relative text-sm text-slate-800">
        <button type="button" class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-700" :aria-expanded="open" @click="open = !open">{{ t('Language & Currency') }}</button>
        <section v-if="open" class="absolute end-0 top-full z-50 mt-2 w-64 max-w-[90vw] rounded-xl border border-slate-200 bg-white p-4 shadow-xl" @keydown.esc="open = false" :aria-label="t('Language & Currency')">
            <label class="field">{{ t('Language') }}
                <select :value="preferences.language" :disabled="saving" @change="save('language', $event)"><option v-for="(label, language) in preferences.languages" :key="language" :value="language">{{ label }}</option></select>
            </label>
            <label class="field mt-3">{{ t('Display currency') }}
                <select :value="preferences.currency" :disabled="saving" @change="save('currency', $event)"><option v-for="(_, currency) in preferences.rates" :key="currency" :value="currency">{{ currency }}</option></select>
            </label>
            <p class="mt-3 text-xs text-slate-500">{{ t('Converted prices are estimates. Payments keep their original currency.') }}</p>
            <p v-if="error" role="alert" class="mt-3 text-xs text-red-700">{{ error }}</p>
            <p v-if="saving" role="status" class="mt-3 text-xs">{{ t('Saving…') }}</p>
        </section>
    </div>
</template>
