<script setup>
import { t } from "@/Composables/useDisplayPreferences";
defineProps({ plan: Object });
const labels = { products: "Products", orders: "Orders per month", stores: "Stores", staff: "Team seats (including owner)" };
</script>
<template>
    <div class="my-6 flex-1 space-y-5">
        <ul class="space-y-3">
            <li v-for="(value, key) in plan.entitlements" :key="key" class="flex justify-between gap-3 text-xs text-slate-500">
                <span>{{ t(key === 'staff' && !plan.tier ? 'Staff' : labels[key] ?? key) }}</span>
                <strong class="text-slate-800">{{ key === 'stores' ? 1 : value ?? t('Unlimited') }}</strong>
            </li>
        </ul>
        <ul v-if="plan.features" class="space-y-2 border-t border-slate-100 pt-4">
            <li v-for="(enabled, module) in plan.features" :key="module" class="flex justify-between gap-3 text-xs" :class="enabled ? 'text-emerald-800' : 'text-slate-500'">
                <span class="capitalize">{{ t(module) }}</span>
                <span>{{ enabled ? t('Included') : t('Not included') }}</span>
            </li>
        </ul>
    </div>
</template>
