<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, useForm } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
defineProps({ store: Object, subscribed: Boolean, action: String });
const form = useForm({});
</script>
<template>
    <div>
        <Head :title="t(&quot;Email preferences&quot;)" /><StorefrontLayout :store="store"
            ><section
                class="panel mx-auto my-10 max-w-lg px-6 py-12 text-center"
            >
                <h1 class="text-3xl font-medium tracking-tight">{{ t('Your inbox, your choice.') }}</h1>
                <p class="mt-6 text-sm leading-7 text-slate-500">
                    {{
                        subscribed
                            ? t('You can stop receiving this store’s newsletter at any time. Your orders and transactional updates are unaffected.')
                            : t('You are unsubscribed from this store’s newsletter.')
                    }}
                </p>
                <button
                    v-if="subscribed"
                    class="btn-primary mt-8"
                    :disabled="form.processing"
                    @click="form.post(action)"
                >{{ t('Unsubscribe from newsletter') }}</button>
            </section></StorefrontLayout
        >
    </div>
</template>
