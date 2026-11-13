<script setup>
import { Head } from "@inertiajs/vue3";
import { t } from "@/Composables/useDisplayPreferences";
import PublicLayout from "@/Layouts/PublicLayout.vue";
import PricingPlans from "@/Components/PricingPlans.vue";
defineProps({ plans: Array });
</script>
<template>
    <PublicLayout>
        <Head :title="t('Plans & pricing')" />
        <PricingPlans :plans="plans" standalone />
    </PublicLayout>
</template>
