<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, router, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import Modal from "@/Components/Modal.vue";
const props = defineProps({
    store: Object,
    platform: Boolean,
    tickets: Object,
    filters: Object,
});
const search = ref(props.filters.search || "");
const status = ref(props.filters.status || "");
const create = ref(false);
const selected = ref(null);
const ticket = useForm({ subject: "", body: "", priority: "normal" });
const reply = useForm({ body: "", internal: false, status: "in_progress" });
const base = props.platform
    ? route("admin.support")
    : route("vendor.support", props.store.slug);
function send() {
    reply.post(
        props.platform
            ? route("admin.support.reply", selected.value.id)
            : route("vendor.support.reply", [
                  props.store.slug,
                  selected.value.id,
              ]),
        {
            preserveScroll: true,
            onSuccess: () => {
                reply.reset();
                selected.value = null;
            },
        },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Support desk&quot;)" /><WorkspaceLayout
            :store="store"
            :platform="platform"
            :title="t(&quot;A conversation away&quot;)"
            :description="t(&quot;Keep questions moving toward a thoughtful resolution.&quot;)"
            ><template #actions
                ><button
                    v-if="!platform"
                    class="btn-primary"
                    @click="create = true"
                >{{ t('Contact platform support') }}</button></template
            >
            <section class="panel">
                <form
                    class="flex flex-wrap gap-3 p-5"
                    @submit.prevent="
                        router.get(
                            base,
                            { search, status },
                            { preserveState: true },
                        )
                    "
                >
                    <input
                        v-model="search"
                        :aria-label="t(&quot;Search support&quot;)"
                        :placeholder="t(&quot;Search conversations…&quot;)"
                        class="min-w-0 flex-1"
                    /><select v-model="status" :aria-label="t(&quot;Ticket status&quot;)">
                        <option value="">{{ t('All statuses') }}</option>
                        <option
                            v-for="s in [
                                'open',
                                'in_progress',
                                'resolved',
                                'closed',
                            ]"
                            :key="s"
                        >
                            {{ s }}
                        </option></select
                    ><button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div
                    v-if="tickets.data.length"
                    class="divide-y divide-slate-100"
                >
                    <button
                        v-for="t in tickets.data"
                        :key="t.id"
                        @click="
                            selected = t;
                            reply.clearErrors();
                            reply.reset();
                        "
                        class="flex w-full flex-wrap items-center justify-between gap-4 px-6 py-6 text-start transition hover:bg-slate-50"
                    >
                        <div>
                            <p class="text-sm font-semibold">{{ t.subject }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                #{{ t.id }} ·
                                {{
                                    t.customer_id
                                        ? t('Customer conversation')
                                        : t('Platform support')
                                }}
                                · {{ t.priority }}{{ t('priority ·') }}{{ t.messages.length }}{{ t('replies') }}</p>
                        </div>
                        <StatusBadge :value="t.status" />
                    </button>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;All caught up&quot;)"
                    :description="t(&quot;Support conversations will appear here when someone needs a hand.&quot;)"
                /><Pagination :data="tickets" />
            </section>
            <Modal :show="create" @close="create = false"
                ><form
                    class="p-7"
                    @submit.prevent="
                        ticket.post(route('vendor.support.store', store.slug), {
                            onSuccess: () => {
                                create = false;
                                ticket.reset();
                            },
                        })
                    "
                >
                    <h2 class="mb-6 text-xl font-semibold">{{ t('Contact platform support') }}</h2>
                    <div class="space-y-5">
                        <div class="field">
                            <label for="ticket-subject">{{ t('Subject') }}</label
                            ><input
                                id="ticket-subject"
                                v-model="ticket.subject"
                                required
                            />
                        </div>
                        <div class="field">
                            <label for="ticket-priority">{{ t('Priority') }}</label
                            ><select
                                id="ticket-priority"
                                v-model="ticket.priority"
                            >
                                <option
                                    v-for="p in [
                                        'low',
                                        'normal',
                                        'high',
                                        'urgent',
                                    ]"
                                    :key="p"
                                >
                                    {{ p }}
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="ticket-body">{{ t('How can we help?') }}</label
                            ><textarea
                                id="ticket-body"
                                v-model="ticket.body"
                                rows="5"
                                required
                            ></textarea>
                        </div>
                        <button
                            class="btn-primary"
                            :disabled="ticket.processing"
                        >{{ t('Send request') }}</button>
                    </div>
                </form></Modal
            ><Modal :show="!!selected" @close="selected = null"
                ><div class="p-7" v-if="selected">
                    <h2 class="text-xl font-semibold">
                        {{ selected.subject }}
                    </h2>
                    <p
                        class="mt-5 whitespace-pre-line rounded-xl bg-slate-50 p-5 text-sm leading-7"
                    >
                        {{ selected.body }}
                    </p>
                    <div
                        v-for="m in selected.messages"
                        :key="m.id"
                        class="mt-5 rounded-xl border p-5"
                        :class="
                            m.internal
                                ? 'border-amber-200 bg-amber-50'
                                : 'border-slate-200'
                        "
                    >
                        <p class="text-xs font-semibold text-slate-500">
                            {{ m.author }} ·
                            {{ m.internal ? t('Internal note') : t('Reply') }}
                        </p>
                        <p class="mt-3 whitespace-pre-line text-sm leading-7">
                            {{ m.body }}
                        </p>
                    </div>
                    <form class="mt-6 space-y-4" @submit.prevent="send">
                        <div class="field">
                            <label for="reply-body">{{ t('Write a reply') }}</label
                            ><textarea
                                id="reply-body"
                                v-model="reply.body"
                                rows="4"
                                required
                            ></textarea>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <label
                                v-if="platform || selected.customer_id"
                                class="flex items-center gap-2 text-xs"
                                ><input
                                    v-model="reply.internal"
                                    type="checkbox"
                                />{{ t('Internal note') }}</label
                            ><select
                                v-model="reply.status"
                                :aria-label="t(&quot;Ticket status after reply&quot;)"
                            >
                                <option
                                    v-for="s in [
                                        'open',
                                        'in_progress',
                                        'resolved',
                                        'closed',
                                    ]"
                                    :key="s"
                                >
                                    {{ s }}
                                </option></select
                            ><button
                                class="btn-primary ms-auto"
                                :disabled="reply.processing"
                            >
                                {{
                                    reply.internal ? t('Save note') : t('Send reply')
                                }}
                            </button>
                        </div>
                    </form>
                </div></Modal
            ></WorkspaceLayout
        >
    </div>
</template>
