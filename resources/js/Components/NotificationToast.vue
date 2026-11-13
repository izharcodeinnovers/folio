<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import Icon from "./Icon.vue";
const page = usePage();
const dismissed = ref(false);
watch(
    () => page.props.flash,
    () => (dismissed.value = false),
    { deep: true },
);
</script>
<template>
    <div class="space-y-3">
        <div
            v-if="page.props.flash?.success && !dismissed"
            role="status"
            class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-900"
        >
            <Icon name="check" class="mt-0.5 shrink-0" />
            <p class="flex-1">{{ t(page.props.flash.success) }}</p>
            <button
                type="button"
                class="shrink-0 rounded-lg p-1"
                :aria-label="t(&quot;Dismiss notification&quot;)"
                @click="dismissed = true"
            >
                <Icon name="close" :size="18" />
            </button>
        </div>
        <div
            v-if="Object.keys(page.props.errors || {}).length"
            role="alert"
            class="mb-6 rounded-xl border border-eed-200 bg-red-50 p-4 text-sm leading-6 text-red-800"
        >
            <p class="mb-1 font-semibold">{{ t('Please check the following details') }}</p>
            <ul class="list-inside list-disc">
                <li v-for="(error, key) in page.props.errors" :key="key">
                    {{ t(error) }}
                </li>
            </ul>
        </div>
    </div>
</template>
