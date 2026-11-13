<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, useForm } from "@inertiajs/vue3";
import GuestLayout from "@/Layouts/GuestLayout.vue";
defineProps({ token: String });
const form = useForm({});
</script>
<template>
    <GuestLayout
        ><Head :title="t(&quot;Join your team&quot;)" />
        <h1 class="text-xl font-semibold">{{ t('Your team is waiting') }}</h1>
        <p class="my-5 text-sm leading-6 text-slate-500">{{ t('Accept this invitation using the account associated with the invited email address.') }}</p>
        <p v-for="(error, key) in form.errors" :key="key" class="text-red-600">
            {{ error }}
        </p>
        <button
            class="btn-primary"
            :disabled="form.processing"
            @click="form.post(route('invitations.store', token))"
        >{{ t('Accept invitation') }}</button></GuestLayout
    >
</template>
