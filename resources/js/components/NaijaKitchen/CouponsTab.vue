<script setup lang="ts">
import ReferralSettings, { type Referral } from '@/components/NaijaKitchen/ReferralSettings.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

type Coupon = {
    id: number;
    code: string;
    kind: 'percent' | 'amount' | 'days';
    value: number;
    source: string;
    max_uses: number | null;
    expires_at: string | null;
    is_active: boolean;
    note: string | null;
    redemptions_count: number;
    plan: { id: number; name: string } | null;
    owner: { id: number; name: string } | null;
};

const props = defineProps<{
    coupons: {
        list: { data: Coupon[]; current_page: number; last_page: number };
        plans: { id: number; name: string }[];
        referral: Referral;
        joined: number;
        made: string[] | null;
    };
    search?: string;
}>();
const emit = defineEmits<{
    page: [page: number | undefined, search: string];
}>();

const search = ref(props.search || '');
let timer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(() => emit('page', undefined, search.value), 300);
});
onBeforeUnmount(() => clearTimeout(timer));

const worth = (coupon: Coupon) =>
    ({
        percent: `${coupon.value}% off`,
        amount: `₦${coupon.value.toLocaleString('en-NG')} off`,
        days: `${coupon.value} free ${coupon.value === 1 ? 'day' : 'days'}`,
    })[coupon.kind];
const state = (coupon: Coupon) => {
    if (!coupon.is_active) return { text: 'Off', color: undefined };
    if (coupon.expires_at && new Date(coupon.expires_at) < new Date()) return { text: 'Expired', color: undefined };
    if (coupon.max_uses && coupon.redemptions_count >= coupon.max_uses) return { text: 'Used up', color: undefined };
    return { text: 'Working', color: 'success' };
};
const about = (coupon: Coupon) =>
    [
        coupon.owner && `${coupon.source === 'admin' ? 'For' : 'Invite gift for'} ${coupon.owner.name}`,
        coupon.plan && `${coupon.plan.name} only`,
        coupon.note,
    ]
        .filter(Boolean)
        .join('. ');
const formatDate = (value: string) => new Date(value).toLocaleDateString('en-NG', { dateStyle: 'medium' });

const open = ref(false);
const blank = {
    kind: 'percent',
    value: null as number | null,
    plan_id: null as number | null,
    code: '',
    quantity: 1,
    max_uses: null as number | null,
    expires_at: '',
    note: '',
};
const form = useForm({ ...blank });
const valueLabel = computed(() => ({ percent: 'Percent off', amount: 'Amount off', days: 'Free days' })[form.kind]);
const start = () => {
    Object.assign(form, blank);
    form.clearErrors();
    open.value = true;
};
const create = () =>
    form
        .transform((data) => ({
            ...data,
            plan_id: data.kind === 'days' ? null : data.plan_id,
            max_uses: data.max_uses || null,
            expires_at: data.expires_at || null,
        }))
        .post('/admin/naija-kitchen/coupons', {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        });

const made = ref<string[]>([]);
watch(
    () => props.coupons.made,
    (codes) => {
        if (codes?.length) made.value = codes;
    },
    { immediate: true },
);
const copied = ref('');
const copy = async (text: string) => {
    await navigator.clipboard.writeText(text);
    copied.value = text;
    setTimeout(() => (copied.value = ''), 2000);
};

const toggle = (coupon: Coupon) => router.post(`/admin/naija-kitchen/coupons/${coupon.id}/toggle`, {}, { preserveScroll: true });
</script>

<template>
    <v-card-text>
        <div class="d-flex align-center ga-3 mb-4 flex-wrap">
            <v-text-field
                v-model="search"
                prepend-inner-icon="mdi-magnify"
                label="Search code or note"
                variant="outlined"
                density="compact"
                hide-details
                style="max-width: 340px"
            />
            <v-spacer />
            <v-btn color="primary" prepend-icon="mdi-plus" @click="start">Make coupons</v-btn>
        </div>
        <v-table v-if="coupons.list.data.length">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Gives</th>
                    <th>Used</th>
                    <th>Ends</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="coupon in coupons.list.data" :key="coupon.id">
                    <td class="py-2">
                        <span class="d-inline-flex align-center font-weight-medium">
                            {{ coupon.code }}
                            <v-btn
                                :icon="copied === coupon.code ? 'mdi-check' : 'mdi-content-copy'"
                                size="x-small"
                                variant="text"
                                :aria-label="`Copy ${coupon.code}`"
                                @click="copy(coupon.code)"
                            />
                        </span>
                        <span v-if="about(coupon)" class="d-block text-caption text-grey">{{ about(coupon) }}</span>
                    </td>
                    <td>{{ worth(coupon) }}</td>
                    <td>
                        {{ coupon.redemptions_count }}<template v-if="coupon.max_uses"> of {{ coupon.max_uses }}</template>
                    </td>
                    <td>
                        {{ coupon.expires_at ? formatDate(coupon.expires_at) : 'Never' }}
                    </td>
                    <td>
                        <v-chip size="small" variant="tonal" :color="state(coupon).color">{{ state(coupon).text }}</v-chip>
                    </td>
                    <td class="text-right">
                        <v-btn size="small" variant="text" :color="coupon.is_active ? 'error' : 'primary'" @click="toggle(coupon)">
                            {{ coupon.is_active ? 'Turn off' : 'Turn on' }}
                        </v-btn>
                    </td>
                </tr>
            </tbody>
        </v-table>
        <p v-else class="text-grey mb-0">
            {{ search ? 'No coupon matches that search.' : 'No coupons yet.' }}
        </p>
        <v-pagination
            v-if="coupons.list.last_page > 1"
            :model-value="coupons.list.current_page"
            :length="coupons.list.last_page"
            :total-visible="7"
            density="comfortable"
            class="mt-4"
            @update:model-value="(page: number) => $emit('page', page, search)"
        />

        <ReferralSettings :referral="coupons.referral" :joined="coupons.joined" class="mt-8" />

        <v-dialog v-model="open" max-width="520">
            <v-card>
                <v-card-title>Make coupons</v-card-title>
                <v-card-text>
                    <v-row>
                        <v-col cols="7">
                            <v-select
                                v-model="form.kind"
                                :items="[
                                    { title: 'Percent off', value: 'percent' },
                                    { title: 'Money off', value: 'amount' },
                                    { title: 'Free days', value: 'days' },
                                ]"
                                label="Type"
                                variant="outlined"
                                :error-messages="form.errors.kind"
                            />
                        </v-col>
                        <v-col cols="5">
                            <v-text-field
                                v-model.number="form.value"
                                type="number"
                                min="1"
                                :label="valueLabel"
                                :prefix="form.kind === 'amount' ? '₦' : undefined"
                                :suffix="form.kind === 'percent' ? '%' : undefined"
                                variant="outlined"
                                :error-messages="form.errors.value"
                            />
                        </v-col>
                    </v-row>
                    <p v-if="form.kind === 'days'" class="text-caption text-grey">Premium opens as soon as the code is entered, without paying.</p>
                    <v-select
                        v-else
                        v-model="form.plan_id"
                        :items="[{ id: null, name: 'Any plan' }, ...coupons.plans]"
                        item-title="name"
                        item-value="id"
                        label="Works on"
                        variant="outlined"
                        :error-messages="form.errors.plan_id"
                    />
                    <v-row>
                        <v-col cols="7">
                            <v-text-field
                                v-model="form.code"
                                label="Code"
                                placeholder="XMAS25"
                                hint="Leave empty for a random code"
                                persistent-hint
                                variant="outlined"
                                :error-messages="form.errors.code"
                            />
                        </v-col>
                        <v-col cols="5">
                            <v-text-field
                                v-model.number="form.quantity"
                                type="number"
                                min="1"
                                max="500"
                                label="How many codes"
                                variant="outlined"
                                :error-messages="form.errors.quantity"
                            />
                        </v-col>
                        <v-col cols="7">
                            <v-text-field
                                v-model.number="form.max_uses"
                                type="number"
                                min="1"
                                label="Total uses per code"
                                hint="Empty means no limit. Each person can use a code once."
                                persistent-hint
                                variant="outlined"
                                :error-messages="form.errors.max_uses"
                            />
                        </v-col>
                        <v-col cols="5">
                            <v-text-field
                                v-model="form.expires_at"
                                type="date"
                                label="Last day"
                                variant="outlined"
                                :error-messages="form.errors.expires_at"
                            />
                        </v-col>
                    </v-row>
                    <v-text-field
                        v-model="form.note"
                        label="Note for yourself (optional)"
                        variant="outlined"
                        maxlength="100"
                        class="mt-2"
                        :error-messages="form.errors.note"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="open = false">Cancel</v-btn>
                    <v-btn color="primary" variant="flat" :loading="form.processing" @click="create">Make</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog :model-value="made.length > 0" max-width="420" @update:model-value="made = []">
            <v-card>
                <v-card-title>{{ made.length === 1 ? 'Your coupon is ready' : `${made.length} coupons are ready` }}</v-card-title>
                <v-card-text style="max-height: 320px; overflow-y: auto">
                    <p v-for="code in made" :key="code" class="font-weight-medium mb-1">
                        {{ code }}
                    </p>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="made = []">Close</v-btn>
                    <v-btn color="primary" variant="flat" @click="copy(made.join('\n'))">{{
                        copied === made.join('\n') ? 'Copied' : made.length === 1 ? 'Copy code' : 'Copy all'
                    }}</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-card-text>
</template>
