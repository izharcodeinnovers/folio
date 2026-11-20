<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import InputError from "@/Components/InputError.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { attributeTypes } from "@/Composables/useAttributeTypes";
import { t } from "@/Composables/useDisplayPreferences";
import { ref } from "vue";

const props = defineProps({ store: Object, attribute: Object });
const page = usePage();
const confirmationOpen = ref(false);
const form = useForm({});

function remove() {
    form.delete(route("vendor.attributes.destroy", [props.store.slug, props.attribute.id]), {
        onError: () => { confirmationOpen.value = false; },
        preserveScroll: true,
    });
}
</script>

<template>
    <div>
        <Head :title="attribute.name" />
        <WorkspaceLayout :store="store" :title="attribute.name">
            <template #actions>
                <Link :href="route('vendor.attributes.index', store.slug)" class="btn-secondary">{{ t('Back to attributes') }}</Link>
                <Link v-if="page.props.storeAccess?.role !== 'readonly'" :href="route('vendor.attributes.edit', [store.slug, attribute.id])" class="btn-primary">{{ t('Edit attribute') }}</Link>
            </template>
            <section class="panel grid max-w-3xl gap-5 p-6">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-500">{{ t('Code') }}</dt><dd class="font-mono">{{ attribute.code }}</dd></div>
                    <div><dt class="text-sm text-slate-500">{{ t('Field type') }}</dt><dd>{{ t(attributeTypes[attribute.type]) }}</dd></div>
                    <div><dt class="text-sm text-slate-500">{{ t('Status') }}</dt><dd><StatusBadge :value="attribute.active ? 'active' : 'inactive'" :label="t(attribute.active ? 'Active' : 'Inactive')" /></dd></div>
                    <div><dt class="text-sm text-slate-500">{{ t('Saved product values') }}</dt><dd>{{ attribute.values_count }}</dd></div>
                </dl>
                <div v-if="attribute.options.length">
                    <h2 class="text-sm font-semibold">{{ t('Options') }}</h2>
                    <ol class="list-decimal space-y-1 ps-5 text-sm">
                        <li v-for="option in attribute.options" :key="option.id">{{ option.label }}</li>
                    </ol>
                </div>
                <template v-if="page.props.storeAccess?.role !== 'readonly'">
                    <p v-if="attribute.values_count" class="text-sm text-slate-600">{{ t('This attribute has saved product values. Deactivate it to hide it from product forms.') }}</p>
                    <button v-else type="button" class="btn-danger justify-self-start" @click="confirmationOpen = true">{{ t('Delete attribute') }}</button>
                    <InputError :message="form.errors.attribute" />
                </template>
            </section>
            <ConfirmDialog :show="confirmationOpen" :busy="form.processing" :title="t('Delete attribute')" :message="t('Delete this attribute and its options?')" @close="confirmationOpen = false" @confirm="remove" />
        </WorkspaceLayout>
    </div>
</template>
