<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    userId: number;
    name: string;
    until: string | null;
    invited: number;
    subscriptions: {
        id: number;
        source: 'paid' | 'coupon' | 'admin';
        label: string;
        starts_at: string;
        ends_at: string;
    }[];
}>();

const active = computed(() => props.until !== null && new Date(props.until) > new Date());
const formatDate = (value: string) => new Date(value).toLocaleDateString('en-NG', { dateStyle: 'medium' });
const sources = { paid: 'Paid', coupon: 'Coupon', admin: 'Admin' };

const form = useForm({ days: 30 });
const give = () =>
    form.post(`/admin/naija-kitchen/users/${props.userId}/premium`, {
        preserveScroll: true,
    });
const ending = ref(false);
const end = () =>
    router.delete(`/admin/naija-kitchen/users/${props.userId}/premium`, {
        preserveScroll: true,
        onSuccess: () => (ending.value = false),
    });
</script>

<template>
    <v-card class="mb-6">
        <v-card-title class="text-subtitle-1 font-weight-bold">Premium</v-card-title>
        <v-card-text>
            <p class="text-body-1 mb-1">
                <template v-if="active && until">Has Premium until {{ formatDate(until) }}.</template>
                <template v-else-if="until">Premium ended on {{ formatDate(until) }}.</template>
                <template v-else>Has never had Premium.</template>
            </p>
            <p v-if="invited" class="text-body-2 text-grey mb-1">Invited {{ invited }} {{ invited === 1 ? 'person' : 'people' }}.</p>

            <div class="d-flex align-start ga-3 mt-4 flex-wrap">
                <v-text-field
                    v-model.number="form.days"
                    type="number"
                    min="1"
                    label="Days"
                    variant="outlined"
                    density="compact"
                    style="max-width: 120px"
                    :error-messages="form.errors.days"
                />
                <v-btn color="primary" :loading="form.processing" @click="give">{{ active ? 'Add days' : 'Give Premium' }}</v-btn>
                <v-btn v-if="active" variant="text" color="error" @click="ending = true">End now</v-btn>
            </div>

            <v-table v-if="subscriptions.length" density="compact">
                <tbody>
                    <tr v-for="subscription in subscriptions" :key="subscription.id">
                        <td>{{ sources[subscription.source] }}</td>
                        <td>{{ subscription.label }}</td>
                        <td>
                            {{ formatDate(subscription.starts_at) }} to
                            {{ formatDate(subscription.ends_at) }}
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card-text>

        <v-dialog v-model="ending" max-width="420">
            <v-card>
                <v-card-title>End Premium now?</v-card-title>
                <v-card-text>{{ name }} loses the remaining time, including any they paid for. This does not refund a payment.</v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="ending = false">Keep it</v-btn>
                    <v-btn color="error" variant="flat" @click="end">End Premium</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-card>
</template>
