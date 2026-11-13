<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, useForm } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
const props = defineProps({ store: Object, pages: Array, faqs: Array });
const contact = useForm({ name: "", email: "", subject: "", body: "" });
</script>
<template>
    <div>
        <Head :title="t(&quot;Journal &amp; information&quot;)" /><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-5xl px-6 py-14">
                <h1 class="text-4xl font-medium tracking-tight">{{ t('A little more about us.') }}</h1>
                <article
                    v-for="page in pages"
                    :key="page.id"
                    :id="page.slug"
                    class="panel mt-8 p-6 sm:p-9"
                >
                    <p class="text-xs uppercase tracking-widest text-slate-500">
                        {{ page.type }}
                    </p>
                    <h2 class="mt-3 text-2xl font-medium">{{ page.title }}</h2>
                    <p
                        class="mt-6 whitespace-pre-line text-sm leading-8 text-slate-500"
                    >
                        {{ page.body }}
                    </p>
                </article>
                <section v-if="faqs.length" class="mt-16">
                    <h2 class="mb-7 text-2xl font-medium">{{ t('A few common questions') }}</h2>
                    <details
                        v-for="faq in faqs"
                        :key="faq.id"
                        class="mb-3 rounded-xl border border-slate-200 bg-white px-5 py-5"
                    >
                        <summary class="cursor-pointer text-sm font-medium">
                            {{ faq.question }}
                        </summary>
                        <p
                            class="mt-5 whitespace-pre-line text-sm leading-7 text-slate-500"
                        >
                            {{ faq.answer }}
                        </p>
                    </details>
                </section>
                <section class="mt-16 rounded-2xl bg-[var(--wash)] p-7 sm:p-10">
                    <h2 class="text-2xl font-medium">{{ t('Let’s talk.') }}</h2>
                    <p class="mt-3 text-sm text-slate-500">{{ t('Questions, ideas, or a little help with an order. We\'d love to hear from you.') }}</p>
                    <form
                        @submit.prevent="
                            contact.post(route('shop.contact', store.slug), {
                                preserveScroll: true,
                                onSuccess: () => contact.reset(),
                            })
                        "
                        class="mt-7 grid gap-5 sm:grid-cols-2"
                    >
                        <div
                            v-for="key in ['name', 'email', 'subject']"
                            :key="key"
                            class="field"
                        >
                            <label :for="key" class="capitalize">{{
                                key
                            }}</label
                            ><input
                                :id="key"
                                v-model="contact[key]"
                                :type="key === 'email' ? 'email' : 'text'"
                                required
                            />
                        </div>
                        <div class="field sm:col-span-2">
                            <label for="body">{{ t('Your message') }}</label
                            ><textarea
                                id="body"
                                v-model="contact.body"
                                rows="4"
                                required
                            ></textarea>
                        </div>
                        <button
                            class="btn-primary w-fit"
                            :disabled="contact.processing"
                        >{{ t('Send message →') }}</button>
                    </form>
                </section>
            </div></StorefrontLayout
        >
    </div>
</template>
