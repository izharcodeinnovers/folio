<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import Icon from "./Icon.vue";
defineProps({
    title: { type: String, default: "A fresh start" },
    description: {
        type: String,
        default:
            "There is nothing here yet. Your records will appear as you start working.",
    },
    icon: { type: String, default: "box" },
});
</script>
<template>
    <div class="flex flex-col items-center gap-3 px-6 py-14 text-center">
        <div
            class="mb-2 rounded-2xl border border-[#dce5e1] bg-[#f4f7f5] p-4 text-[#47745f]"
        >
            <Icon :name="icon" :size="28" />
        </div>
        <h3 class="text-base font-semibold text-slate-800">{{ t(title) }}</h3>
        <p class="max-w-sm text-sm leading-6 text-slate-500">
            {{ t(description) }}
        </p>
        <slot />
    </div>
</template>
