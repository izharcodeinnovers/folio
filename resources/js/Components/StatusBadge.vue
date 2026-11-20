<script setup>
import { t } from "@/Composables/useDisplayPreferences";
defineProps({ value: [String, Boolean], label: String });
</script>
<template>
    <span
        class="status-badge"
        :class="{
            good: [
                'active',
                'published',
                'paid',
                'completed',
                'captured',
                'fulfilled',
                'shipped',
                'delivered',
                'succeeded',
                'resolved',
                'verified',
            ].includes(String(value)),
            warn: [
                'pending',
                'pending_payment',
                'incomplete',
                'trialing',
                'requested',
                'partial',
            ].includes(String(value)),
            bad: [
                'blocked',
                'suspended',
                'cancelled',
                'failed',
                'rejected',
            ].includes(String(value)),
        }"
        ><span class="h-1.5 w-1.5 rounded-full bg-current"></span
        >{{ label ?? t(String(value ?? "").replaceAll("_", " ")) }}</span
    >
</template>
