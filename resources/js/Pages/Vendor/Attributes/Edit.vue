<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import InputError from "@/Components/InputError.vue";
import { attributeTypes } from "@/Composables/useAttributeTypes";
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";

const props = defineProps({ store: Object, attribute: Object });
const form = useForm({
    name: props.attribute?.name ?? "",
    code: props.attribute?.code ?? "",
    type: props.attribute?.type ?? "text",
    active: props.attribute?.active ?? true,
    options: props.attribute?.options.map(({ id, label }) => ({ id, label })) ?? [],
});
const hasOptions = computed(() => ["dropdown", "multiselect"].includes(form.type));
const inUse = computed(() => props.attribute?.values_count > 0);
const title = computed(() => t(props.attribute ? "Edit attribute" : "Add attribute"));

function moveOption(index, target) {
    const [option] = form.options.splice(index, 1);
    form.options.splice(target, 0, option);
}

function save() {
    form.transform(({ options, ...definition }) => hasOptions.value ? { ...definition, options } : definition);
    if (props.attribute) {
        form.patch(route("vendor.attributes.update", [props.store.slug, props.attribute.id]));
    } else {
        form.post(route("vendor.attributes.store", props.store.slug));
    }
}
</script>

<template>
    <div>
        <Head :title="title" />
        <WorkspaceLayout :store="store" :title="title">
            <template #actions>
                <Link :href="route('vendor.attributes.index', store.slug)" class="btn-secondary">{{ t('Back to attributes') }}</Link>
            </template>
            <form class="panel grid max-w-3xl gap-5 p-6" @submit.prevent="save">
                <div class="field">
                    <label for="attribute-name">{{ t('Name') }}</label>
                    <input id="attribute-name" v-model.trim="form.name" required maxlength="120" />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="field">
                    <label for="attribute-code">{{ t('Code') }}</label>
                    <input id="attribute-code" v-model.trim="form.code" required maxlength="64" placeholder="fabric_type" />
                    <p class="text-xs text-slate-500">{{ t('Start with a letter and use letters, numbers, or underscores.') }}</p>
                    <InputError :message="form.errors.code" />
                </div>
                <div class="field">
                    <label for="attribute-type">{{ t('Field type') }}</label>
                    <select id="attribute-type" v-model="form.type" :disabled="inUse">
                        <option v-for="(label, type) in attributeTypes" :key="type" :value="type">{{ t(label) }}</option>
                    </select>
                    <p v-if="inUse" class="text-xs text-slate-500">{{ t('Clear saved product values before changing this field type.') }}</p>
                    <InputError :message="form.errors.type" />
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" role="switch" :aria-label="t('Status')" :aria-checked="form.active" class="relative h-6 w-11 rounded-full transition-colors" :class="form.active ? 'bg-emerald-700' : 'bg-slate-300'" @click="form.active = !form.active">
                        <span class="absolute start-1 top-1 h-4 w-4 rounded-full bg-white shadow-sm transition-transform" :class="form.active ? 'translate-x-5 rtl:-translate-x-5' : ''"></span>
                    </button>
                    <span class="text-sm">{{ t(form.active ? 'Active' : 'Inactive') }}</span>
                    <InputError :message="form.errors.active" />
                </div>
                <fieldset v-if="hasOptions" class="grid gap-3 border-t border-slate-100 pt-4">
                    <legend class="text-sm font-semibold">{{ t('Options') }}</legend>
                    <div v-for="(option, index) in form.options" :key="option" class="grid gap-2 sm:grid-cols-[1fr_auto] sm:items-start">
                        <div class="field">
                            <label :for="`option-${index}`" class="sr-only">{{ t('Option label') }} {{ index + 1 }}</label>
                            <input :id="`option-${index}`" v-model.trim="option.label" required maxlength="120" :placeholder="t('Option label')" />
                            <InputError :message="form.errors[`options.${index}.label`] || form.errors[`options.${index}.id`]" />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn-secondary" :disabled="index === 0" @click="moveOption(index, index - 1)">{{ t('Move up') }}</button>
                            <button type="button" class="btn-secondary" :disabled="index === form.options.length - 1" @click="moveOption(index, index + 1)">{{ t('Move down') }}</button>
                            <button type="button" class="btn-secondary" @click="form.options.splice(index, 1)">{{ t('Remove') }}</button>
                        </div>
                    </div>
                    <InputError :message="form.errors.options" />
                    <button type="button" class="btn-secondary justify-self-start" :disabled="form.options.length >= 100" @click="form.options.push({ label: '' })">{{ t('Add option') }}</button>
                </fieldset>
                <button class="btn-primary justify-self-start" :disabled="form.processing">{{ t('Save attribute') }}</button>
            </form>
        </WorkspaceLayout>
    </div>
</template>
