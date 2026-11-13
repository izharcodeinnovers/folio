<script setup>
import Icon from "./Icon.vue";
defineProps({
    category: Object,
    selected: Boolean,
    icon: { type: String, default: "tag" },
});
defineEmits(["select"]);
</script>
<template>
    <button
        type="button"
        class="flex min-w-40 items-center gap-3 rounded-2xl border px-4 py-4 text-start text-sm font-medium transition-colors"
        :class="
            selected
                ? 'border-[var(--brand)] bg-[var(--brand)] text-[var(--brand-ink)]'
                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400'
        "
        :aria-pressed="selected"
        @click="$emit('select')"
    >
        <Icon :name="icon" :size="20" /><span>{{ category.name }}</span>
    </button>
</template>
