<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import Icon from "@/Components/Icon.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import { usePage } from "@inertiajs/vue3";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ref, watch, nextTick, onMounted } from "vue";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
import { money, date } from "@/Composables/useMoney";
const props = defineProps({
    store: Object,
    customer: Object,
    orders: Object,
    addresses: Array,
    wishlist: Array,
    tickets: Array,
});
const page = usePage();
const accountSections = [
    { key: "orders", label: "Your orders", icon: "bag" },
    { key: "addresses", label: "Addresses", icon: "globe" },
    { key: "wishlist", label: "Saved items", icon: "heart" },
    { key: "profile", label: "Profile & security", icon: "people" },
    { key: "support", label: "Help & support", icon: "help" },
];
const readSection = () => {
    const key = new URL(page.url, "https://store.invalid").searchParams.get(
        "section",
    );
    return accountSections.some((item) => item.key === key) ? key : "orders";
};
const tab = ref(readSection());
watch(
    () => page.url,
    () => {
        tab.value = readSection();
    },
);
const sectionNavigation = ref(null);
async function revealSection() {
    await nextTick();
    const nav = sectionNavigation.value;
    const selected = nav?.querySelector('[aria-current="page"]');
    if (nav && selected && nav.scrollWidth > nav.clientWidth) {
        nav.scrollLeft +=
            selected.getBoundingClientRect().left -
            nav.getBoundingClientRect().left -
            8;
    }
}
onMounted(revealSection);
watch(tab, revealSection);
const deletingAddress = ref(null);
const deleteBusy = ref(false);
function removeAddress() {
    deleteBusy.value = true;
    router.delete(
        route("customer.addresses.destroy", [
            props.store.slug,
            deletingAddress.value.id,
        ]),
        {
            preserveScroll: true,
            onSuccess: () => (deletingAddress.value = null),
            onFinish: () => (deleteBusy.value = false),
        },
    );
}
const editingAddress = ref(null);
const address = useForm({
    name: "",
    line1: "",
    line2: "",
    city: "",
    region: "",
    postal_code: "",
    country: "",
    phone: "",
});
const profile = useForm({
    name: props.customer.name,
    current_password: "",
    password: "",
    password_confirmation: "",
});
const ticket = useForm({ subject: "", body: "" });
function saveAddress() {
    address.submit(
        editingAddress.value ? "patch" : "post",
        editingAddress.value
            ? route("customer.addresses.update", [
                  props.store.slug,
                  editingAddress.value,
              ])
            : route("customer.addresses.store", props.store.slug),
        {
            preserveScroll: true,
            onSuccess: () => {
                address.reset();
                editingAddress.value = null;
            },
        },
    );
}
function editAddress(a) {
    editingAddress.value = a.id;
    Object.keys(address.data()).forEach((k) => (address[k] = a[k] || ""));
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Your account&quot;)"
            ><meta name="robots" content="noindex,nofollow" /></Head
        ><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-6xl px-6 py-14">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p
                            class="mb-3 text-xs uppercase tracking-widest text-slate-500"
                        >{{ t('Your own little corner') }}</p>
                        <h1 class="text-3xl font-medium tracking-tight">{{ t('Hello,') }}{{ customer.name }}.
                        </h1>
                    </div>
                    <Link
                        :href="route('customer.logout', store.slug)"
                        method="post"
                        as="button"
                        class="text-xs text-slate-500 underline"
                        >{{ t('Sign out') }}</Link
                    >
                </div>
                <div class="my-8 grid grid-cols-3 gap-3">
                    <div class="panel p-4 sm:p-5">
                        <p class="text-xs text-slate-500">{{ t('Orders') }}</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ orders.total }}
                        </p>
                    </div>
                    <div class="panel p-4 sm:p-5">
                        <p class="text-xs text-slate-500">{{ t('Saved items') }}</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ wishlist.length }}
                        </p>
                    </div>
                    <div class="panel p-4 sm:p-5">
                        <p class="text-xs text-slate-500">{{ t('Addresses') }}</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ addresses.length }}
                        </p>
                    </div>
                </div>
                <div
                    class="grid items-start gap-7 lg:grid-cols-[220px_minmax(0,1fr)]"
                >
                    <nav
                        class="flex gap-2 overflow-x-auto rounded-2xl bg-[var(--wash)] p-2 lg:sticky lg:top-28 lg:flex-col"
                        :aria-label="t(&quot;Account sections&quot;)"
                        ref="sectionNavigation"
                    >
                        <Link
                            v-for="section in accountSections"
                            :key="section.key"
                            :href="
                                route('customer.account', {
                                    store: store.slug,
                                    section: section.key,
                                })
                            "
                            preserve-scroll
                            preserve-state
                            class="account-tab"
                            :aria-current="
                                tab === section.key ? 'page' : undefined
                            "
                            ><Icon :name="section.icon" :size="18" />{{
                                section.label
                            }}</Link
                        >
                    </nav>
                    <div class="min-w-0">
                        <section v-if="tab === 'orders'" class="panel">
                            <div
                                v-if="orders.data.length"
                                class="overflow-x-auto"
                            >
                                <DataTable>
                                    <thead>
                                        <tr>
                                            <th>{{ t('Order') }}</th>
                                            <th>{{ t('Date') }}</th>
                                            <th>{{ t('Amount') }}</th>
                                            <th>{{ t('Status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="order in orders.data"
                                            :key="order.id"
                                        >
                                            <td>
                                                <Link
                                                    :href="
                                                        route('shop.order', [
                                                            store.slug,
                                                            order.number,
                                                        ])
                                                    "
                                                    class="font-medium"
                                                    >{{ order.number }} →</Link
                                                >
                                            </td>
                                            <td>
                                                {{ date(order.created_at) }}
                                            </td>
                                            <td>
                                                {{
                                                    money(
                                                        order.total_minor,
                                                        order.currency,
                                                    )
                                                }}
                                            </td>
                                            <td>
                                                <StatusBadge
                                                    :value="order.status"
                                                />
                                            </td>
                                        </tr>
                                    </tbody>
                                </DataTable>
                            </div>
                            <EmptyState
                                v-else
                                :title="t(&quot;Your story starts with a first order&quot;)"
                                :description="t(&quot;Explore the collection and discover something you love.&quot;)"
                            /><Pagination :data="orders" />
                        </section>
                        <section
                            v-if="tab === 'addresses'"
                            class="grid gap-7 md:grid-cols-2"
                        >
                            <div>
                                <h2 class="mb-5 text-lg font-medium">{{ t('Saved addresses') }}</h2>
                                <EmptyState
                                    v-if="!addresses.length"
                                    icon="globe"
                                    :title="t(&quot;No saved addresses&quot;)"
                                    :description="t(&quot;Add an address to keep your delivery details close at hand.&quot;)"
                                />
                                <div
                                    v-for="a in addresses"
                                    :key="a.id"
                                    class="mb-4 rounded-xl border border-slate-200 p-5 text-xs leading-6"
                                >
                                    <strong>{{ a.name }}</strong>
                                    <p>{{ a.line1 }} {{ a.line2 }}</p>
                                    <p>
                                        {{ a.city }} {{ a.region }}
                                        {{ a.postal_code }}
                                    </p>
                                    <p>{{ a.country }} · {{ a.phone }}</p>
                                    <div class="mt-4 flex gap-5">
                                        <button
                                            @click="editAddress(a)"
                                            class="text-emerald-700"
                                        >{{ t('Edit') }}</button
                                        ><button
                                            @click="deletingAddress = a"
                                            class="text-red-700"
                                        >{{ t('Remove') }}</button>
                                    </div>
                                </div>
                            </div>
                            <form
                                @submit.prevent="saveAddress"
                                class="panel p-6"
                            >
                                <h2 class="mb-5 text-lg font-medium">
                                    {{
                                        editingAddress
                                            ? t('Edit address')
                                            : t('Add an address')
                                    }}
                                </h2>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div
                                        v-for="key in Object.keys(
                                            address.data(),
                                        )"
                                        :key="key"
                                        class="field"
                                    >
                                        <label :for="`address-${key}`">{{
                                            key.replaceAll("_", " ")
                                        }}</label
                                        ><input
                                            :id="`address-${key}`"
                                            v-model="address[key]"
                                            :required="
                                                ![
                                                    'line2',
                                                    'region',
                                                    'phone',
                                                ].includes(key)
                                            "
                                        />
                                    </div>
                                </div>
                                <button
                                    class="btn-primary mt-5"
                                    :disabled="address.processing"
                                >{{ t('Save address') }}</button>
                            </form>
                        </section>
                        <section v-if="tab === 'wishlist'">
                            <div
                                class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <article
                                    v-for="entry in wishlist"
                                    :key="entry.id"
                                    class="rounded-xl border border-slate-200 p-6"
                                >
                                    <template v-if="entry.product"
                                        ><Link
                                            :href="
                                                route('shop.product', [
                                                    store.slug,
                                                    entry.product.slug,
                                                ])
                                            "
                                            class="text-lg font-medium"
                                            >{{ entry.product.name }}</Link
                                        >
                                        <p class="mt-3 text-sm text-slate-500">
                                            {{
                                                money(
                                                    entry.product.variants[0]
                                                        ?.price_minor ?? entry.product.price_minor,
                                                    store.currency,
                                                )
                                            }}
                                        </p>
                                        <button
                                            class="mt-5 text-xs text-slate-500 underline"
                                            @click="
                                                router.post(
                                                    route('customer.wishlist', [
                                                        store.slug,
                                                        entry.product.id,
                                                    ]),
                                                )
                                            "
                                        >{{ t('Remove') }}</button></template
                                    >
                                    <p v-else class="text-sm text-slate-500">{{ t('Product no longer available.') }}</p>
                                </article>
                            </div>
                            <EmptyState
                                v-if="!wishlist.length"
                                :title="t(&quot;Save something for later&quot;)"
                                :description="t(&quot;Tap the heart on a product to save it to your wishlist.&quot;)"
                            />
                        </section>
                        <form
                            v-if="tab === 'profile'"
                            class="panel max-w-2xl space-y-5 p-6 sm:p-8"
                            @submit.prevent="
                                profile.patch(
                                    route('customer.profile', store.slug),
                                    {
                                        onSuccess: () =>
                                            profile.reset(
                                                'password',
                                                'current_password',
                                                'password_confirmation',
                                            ),
                                    },
                                )
                            "
                        >
                            <div class="field">
                                <label for="profile-name">{{ t('Your name') }}</label
                                ><input
                                    id="profile-name"
                                    v-model="profile.name"
                                    required
                                />
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ customer.email }} ·
                                {{
                                    customer.email_verified_at
                                        ? t('Verified')
                                        : t('Unverified')
                                }}
                            </p>
                            <button
                                v-if="
                                    $page.props.emailVerificationEnabled &&
                                    !customer.email_verified_at
                                "
                                type="button"
                                class="text-xs text-emerald-700"
                                @click="
                                    router.post(
                                        route(
                                            'customer.verification',
                                            store.slug,
                                        ),
                                    )
                                "
                            >{{ t('Send verification email') }}</button>
                            <h2 class="pt-5 text-lg font-medium">{{ t('Change your password') }}</h2>
                            <div
                                v-for="key in [
                                    'current_password',
                                    'password',
                                    'password_confirmation',
                                ]"
                                :key="key"
                                class="field"
                            >
                                <label :for="key">{{
                                    key.replaceAll("_", " ")
                                }}</label
                                ><input
                                    :id="key"
                                    v-model="profile[key]"
                                    type="password"
                                    :autocomplete="
                                        key === 'current_password'
                                            ? 'current-password'
                                            : 'new-password'
                                    "
                                />
                            </div>
                            <button
                                class="btn-primary"
                                :disabled="profile.processing"
                            >{{ t('Save account') }}</button>
                        </form>
                        <section
                            v-if="tab === 'support'"
                            class="grid gap-8 md:grid-cols-2"
                        >
                            <div>
                                <h2 class="mb-6 text-lg font-medium">{{ t('Your conversations') }}</h2>
                                <EmptyState
                                    v-if="!tickets.length"
                                    icon="help"
                                    :title="t(&quot;How can we help?&quot;)"
                                    :description="t(&quot;Send a message to the store. Your conversations and replies will appear here.&quot;)"
                                />
                                <article
                                    v-for="t in tickets"
                                    :key="t.id"
                                    class="mb-4 rounded-xl border border-slate-200 p-5"
                                >
                                    <div class="flex justify-between gap-4">
                                        <h3 class="text-sm font-medium">
                                            {{ t.subject }}
                                        </h3>
                                        <StatusBadge :value="t.status" />
                                    </div>
                                    <p
                                        class="mt-4 text-xs leading-6 text-slate-500"
                                    >
                                        {{ t.body }}
                                    </p>
                                    <div
                                        v-for="m in t.messages"
                                        :key="m.id"
                                        class="mt-4 rounded-lg bg-slate-50 p-4 text-xs leading-6"
                                    >
                                        {{ m.body }}
                                    </div>
                                </article>
                            </div>
                            <form
                                @submit.prevent="
                                    ticket.post(
                                        route('customer.support', store.slug),
                                        {
                                            onSuccess: () => ticket.reset(),
                                        },
                                    )
                                "
                                class="space-y-5"
                            >
                                <h2 class="text-lg font-medium">{{ t('How can we help?') }}</h2>
                                <div class="field">
                                    <label for="subject">{{ t('Subject') }}</label
                                    ><input
                                        id="subject"
                                        v-model="ticket.subject"
                                        required
                                    />
                                </div>
                                <div class="field">
                                    <label for="message">{{ t('Message') }}</label
                                    ><textarea
                                        id="message"
                                        v-model="ticket.body"
                                        rows="5"
                                        required
                                    ></textarea>
                                </div>
                                <button
                                    class="btn-primary"
                                    :disabled="ticket.processing"
                                >{{ t('Send support request') }}</button>
                            </form>
                        </section>
                    </div>
                </div>
                <ConfirmDialog
                    :show="!!deletingAddress"
                    :title="t(&quot;Remove this address?&quot;)"
                    message="This address will be removed from your account. Existing orders keep their delivery details."
                    :busy="deleteBusy"
                    @close="deletingAddress = null"
                    @confirm="removeAddress"
                /></div
        ></StorefrontLayout>
    </div>
</template>
