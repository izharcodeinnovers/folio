<script setup>
import { t } from "@/Composables/useDisplayPreferences";
defineProps({
    message: {
        type: String,
    },
});
</script>

<template>
    <div v-show="message">
        <p class="text-sm text-red-600">
            {{ t(message) }}
        </p>
    </div>
</template>
