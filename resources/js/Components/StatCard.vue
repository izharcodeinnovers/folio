<script setup>
import Icon from "./Icon.vue";
defineProps({
    label: String,
    value: [String, Number],
    note: String,
    icon: { type: String, default: "chart" },
});
</script>
<template>
    <article class="panel relative p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <p class="text-sm font-medium capitalize text-slate-600">
                {{ label }}
            </p>
            <span class="rounded-xl bg-[#edf3ef] p-2.5 text-emerald-800"
                ><Icon :name="icon" :size="19"
            /></span>
        </div>
        <p
            class="mt-4 break-words text-3xl font-semibold tracking-tight text-slate-900 tabular-nums"
        >
            {{ value }}
        </p>
        <p v-if="note" class="mt-3 text-xs leading-5 text-slate-500">
            {{ note }}
        </p>
    </article>
</template>
