<script setup>
import { t } from "@/Composables/useDisplayPreferences";
defineProps({ title: String, description: String, eyebrow: String });
</script>
<template>
    <div
        class="page-header mb-8 flex flex-wrap items-end justify-between gap-5"
    >
        <div class="min-w-0 max-w-3xl">
            <p v-if="eyebrow" class="eyebrow mb-3">{{ t(eyebrow) }}</p>
            <h1
                class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl"
            >
                {{ t(title) }}
            </h1>
            <p
                v-if="description"
                class="mt-3 max-w-2xl text-sm leading-6 text-slate-600"
            >
                {{ t(description) }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-3">
            <slot />
        </div>
    </div>
</template>
