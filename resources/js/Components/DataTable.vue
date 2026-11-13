<script setup>
import { t } from "@/Composables/useDisplayPreferences";
defineProps({ label: { type: String, default: "Records" } });
</script>
<template>
    <div
        class="min-w-0 overflow-x-auto overscroll-x-contain"
        role="region"
        :aria-label="t(label)"
        tabindex="0"
    >
        <table class="data-table">
            <slot />
        </table>
    </div>
</template>
