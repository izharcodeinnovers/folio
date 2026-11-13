<script setup>
import { Head } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import PlanTierForm from "@/Components/PlanTierForm.vue";
import { t } from "@/Composables/useDisplayPreferences";
defineProps({ tiers: Object, modules: Array });
</script>
<template>
    <div>
        <Head :title="t('Plans & pricing')" />
        <WorkspaceLayout platform :title="t('Plans & pricing')" :description="t('Manage monthly and yearly pricing, features, and usage limits.')">
            <div class="grid gap-6 xl:grid-cols-3">
                <template v-for="tier in ['basic', 'standard', 'premium']" :key="tier">
                    <PlanTierForm v-if="tiers[tier]?.length === 2" :tier="tier" :plans="tiers[tier]" :modules="modules" />
                </template>
            </div>
        </WorkspaceLayout>
    </div>
</template>
