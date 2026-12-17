<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Plan = {
    id: number;
    name: string;
    description: string | null;
    interval: 'month' | 'year';
    length: number;
    price: number;
    is_active: boolean;
    play_product_id: string | null;
};

type Payment = {
    id: number;
    reference: string;
    plan_name: string;
    amount: number;
    discount: number;
    coupon_code: string | null;
    status: 'pending' | 'paid' | 'failed' | 'review';
    channel: string | null;
    paid_at: string | null;
    created_at: string;
    user: { id: number; name: string; email: string } | null;
};

const props = defineProps<{
    premium: {
        settings: { locked: boolean };
        plans: Plan[];
        subscribers: number;
        income_this_month: number;
        income_total: number;
        to_review: number;
        payments: { data: Payment[]; current_page: number; last_page: number };
    };
}>();
defineEmits<{ page: [page: number] }>();

const naira = (amount: number) => `₦${amount.toLocaleString('en-NG')}`;
const period = (plan: { interval: string; length: number }) => `${plan.length} ${plan.interval}${plan.length === 1 ? '' : 's'}`;
const formatDate = (value: string) =>
    new Date(value).toLocaleString('en-NG', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
const statuses = {
    pending: { text: 'Not finished', color: 'default' },
    paid: { text: 'Paid', color: 'success' },
    failed: { text: 'Failed', color: 'default' },
    review: { text: 'Check this', color: 'error' },
};

const figures = computed(() => [
    {
        label: 'People with Premium',
        value: props.premium.subscribers.toLocaleString('en-NG'),
    },
    {
        label: 'Received this month',
        value: naira(props.premium.income_this_month),
    },
    { label: 'Received in total', value: naira(props.premium.income_total) },
]);
const onSale = computed(() => props.premium.plans.some((plan) => plan.is_active));

const saving = ref(false);
const setLocked = (locked: unknown) =>
    router.put(
        '/admin/naija-kitchen/settings/premium',
        { locked: Boolean(locked) },
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
        },
    );

const open = ref(false);
const editing = ref<Plan | null>(null);
const form = useForm({
    name: '',
    description: '' as string | null,
    interval: 'month',
    length: 1,
    price: null as number | null,
    is_active: true,
    play_product_id: '' as string | null,
});
const edit = (plan: Plan | null) => {
    form.clearErrors();
    form.name = plan?.name ?? '';
    form.description = plan?.description ?? '';
    form.interval = plan?.interval ?? 'month';
    form.length = plan?.length ?? 1;
    form.price = plan?.price ?? null;
    form.is_active = plan?.is_active ?? true;
    form.play_product_id = plan?.play_product_id ?? '';
    editing.value = plan;
    open.value = true;
};
const save = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) form.put(`/admin/naija-kitchen/plans/${editing.value.id}`, options);
    else form.post('/admin/naija-kitchen/plans', options);
};
</script>

<template>
    <v-card-text>
        <v-switch
            :model-value="premium.settings.locked"
            :loading="saving"
            :disabled="saving"
            color="primary"
            hide-details
            label="Only people with Premium can use What can I cook, Timetable and Shopping"
            @update:model-value="setLocked"
        />
        <v-alert v-if="premium.settings.locked && !onSale" type="info" variant="tonal" density="compact" class="mt-2">
            Nothing is locked yet, because there is no plan on sale. Add a plan and the lock starts.
        </v-alert>

        <v-row class="mt-2">
            <v-col v-for="figure in figures" :key="figure.label" cols="12" sm="4">
                <p class="text-caption text-grey mb-0">{{ figure.label }}</p>
                <p class="text-h6 font-weight-bold mb-0">{{ figure.value }}</p>
            </v-col>
        </v-row>

        <div class="d-flex align-center justify-space-between mt-6 mb-2">
            <h2 class="text-subtitle-1 font-weight-bold">Plans</h2>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="edit(null)">Add plan</v-btn>
        </div>
        <v-table v-if="premium.plans.length">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="plan in premium.plans" :key="plan.id">
                    <td class="py-2">
                        <span class="d-block font-weight-medium">{{ plan.name }}</span>
                        <span class="text-caption text-grey"
                            >{{ period(plan) }}<template v-if="plan.description">. {{ plan.description }}</template></span
                        >
                        <span class="d-block text-caption" :class="plan.play_product_id ? 'text-grey' : 'text-warning'">{{
                            plan.play_product_id ? `Google Play: ${plan.play_product_id}` : 'Not on Google Play yet'
                        }}</span>
                    </td>
                    <td>{{ naira(plan.price) }}</td>
                    <td>
                        <v-chip size="small" variant="tonal" :color="plan.is_active ? 'success' : undefined">{{
                            plan.is_active ? 'On sale' : 'Off'
                        }}</v-chip>
                    </td>
                    <td class="text-right">
                        <v-btn size="small" variant="text" color="primary" @click="edit(plan)">Edit</v-btn>
                    </td>
                </tr>
            </tbody>
        </v-table>
        <p v-else class="text-grey mb-0">No plans yet. Add a monthly or yearly plan and set its price.</p>

        <h2 class="text-subtitle-1 font-weight-bold mt-8 mb-2">Payments</h2>
        <v-alert v-if="premium.to_review" type="warning" variant="tonal" density="compact" class="mb-3">
            {{ premium.to_review }}
            {{ premium.to_review === 1 ? 'payment' : 'payments' }} arrived with a different amount from the one asked for, so Premium was not given.
            Look {{ premium.to_review === 1 ? 'it' : 'them' }} up in Paystack, then give the time by hand on the person's page.
        </v-alert>
        <v-table v-if="premium.payments.data.length">
            <thead>
                <tr>
                    <th>Person</th>
                    <th>Plan</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="payment in premium.payments.data" :key="payment.id">
                    <td class="py-2">
                        <Link v-if="payment.user" :href="`/admin/naija-kitchen/users/${payment.user.id}`" class="text-decoration-none text-primary">{{
                            payment.user.name
                        }}</Link>
                        <span v-else class="text-grey">Account deleted</span>
                        <span class="d-block text-caption text-grey">{{ payment.reference }}</span>
                    </td>
                    <td>
                        {{ payment.plan_name }}
                        <span v-if="payment.channel?.startsWith('google_play')" class="d-block text-caption text-grey">{{
                            payment.channel === 'google_play' ? 'Google Play' : 'Google Play test or promo code'
                        }}</span>
                    </td>
                    <td>
                        {{ naira(payment.amount) }}
                        <span v-if="payment.coupon_code" class="d-block text-caption text-grey"
                            >{{ naira(payment.discount) }} off with {{ payment.coupon_code }}</span
                        >
                    </td>
                    <td>
                        <v-chip size="small" variant="tonal" :color="statuses[payment.status].color">{{ statuses[payment.status].text }}</v-chip>
                    </td>
                    <td>
                        {{ formatDate(payment.paid_at ?? payment.created_at) }}
                    </td>
                </tr>
            </tbody>
        </v-table>
        <p v-else class="text-grey mb-0">No payments yet.</p>
        <v-pagination
            v-if="premium.payments.last_page > 1"
            :model-value="premium.payments.current_page"
            :length="premium.payments.last_page"
            :total-visible="7"
            density="comfortable"
            class="mt-4"
            @update:model-value="(page: number) => $emit('page', page)"
        />

        <v-dialog v-model="open" max-width="480">
            <v-card>
                <v-card-title>{{ editing ? 'Edit plan' : 'Add plan' }}</v-card-title>
                <v-card-text>
                    <v-text-field
                        v-model="form.name"
                        label="Name"
                        placeholder="Monthly"
                        variant="outlined"
                        :error-messages="form.errors.name"
                        class="mb-2"
                    />
                    <v-row>
                        <v-col cols="7">
                            <v-select
                                v-model="form.interval"
                                :items="[
                                    { title: 'Monthly', value: 'month' },
                                    { title: 'Yearly', value: 'year' },
                                ]"
                                label="Type"
                                variant="outlined"
                                :error-messages="form.errors.interval"
                            />
                        </v-col>
                        <v-col cols="5">
                            <v-text-field
                                v-model.number="form.length"
                                type="number"
                                min="1"
                                max="24"
                                :label="form.interval === 'year' ? 'Years' : 'Months'"
                                variant="outlined"
                                :error-messages="form.errors.length"
                            />
                        </v-col>
                    </v-row>
                    <v-text-field
                        v-model.number="form.price"
                        type="number"
                        min="100"
                        prefix="₦"
                        label="Price"
                        hint="Paid once for the whole period. People buy again when it ends."
                        persistent-hint
                        variant="outlined"
                        :error-messages="form.errors.price"
                        class="mb-4"
                    />
                    <v-text-field
                        v-model="form.description"
                        label="Short description (optional)"
                        variant="outlined"
                        maxlength="160"
                        :error-messages="form.errors.description"
                        class="mb-2"
                    />
                    <v-text-field
                        v-model="form.play_product_id"
                        label="Google Play product ID"
                        placeholder="premium_1_month"
                        hint="In Play Console, add a one-time product with this ID under Monetize > Products, priced the same. The app sells only plans that have one."
                        persistent-hint
                        variant="outlined"
                        maxlength="100"
                        :error-messages="form.errors.play_product_id"
                        class="mb-2"
                    />
                    <v-switch v-model="form.is_active" color="primary" label="On sale in the app" hide-details />
                    <p v-if="editing" class="text-caption text-grey mb-0">People who already paid keep the time they bought.</p>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="open = false">Cancel</v-btn>
                    <v-btn color="primary" variant="flat" :loading="form.processing" @click="save">Save</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-card-text>
</template>
