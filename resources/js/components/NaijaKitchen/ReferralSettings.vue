<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

export type Referral = {
    enabled: boolean;
    reward_on: 'payment' | 'joining';
    reward_kind: 'percent' | 'amount' | 'days';
    reward_value: number;
    friend_kind: 'percent' | 'amount' | 'days';
    friend_value: number;
    valid_days: number;
    max_rewards: number;
    app_link: string | null;
};

const props = defineProps<{ referral: Referral; joined: number }>();

const form = useForm({ ...props.referral });
const save = () =>
    form.put('/admin/naija-kitchen/settings/referral', {
        preserveScroll: true,
    });

const kinds = [
    { title: 'Free days', value: 'days' },
    { title: 'Percent off', value: 'percent' },
    { title: 'Money off (₦)', value: 'amount' },
];
const gifts = [
    {
        title: 'Person who invites gets',
        kind: 'reward_kind',
        value: 'reward_value',
    },
    { title: 'New person gets', kind: 'friend_kind', value: 'friend_value' },
] as const;
</script>

<template>
    <section>
        <h2 class="text-subtitle-1 font-weight-bold mb-1">Invite a friend</h2>
        <p class="text-body-2 text-grey mb-0">
            Everyone gets an invite code to share. Both people receive a coupon made for them alone.
            {{ joined === 1 ? '1 person has' : `${joined} people have` }} joined this way.
        </p>
        <v-switch v-model="form.enabled" color="primary" label="Invites are on" hide-details />
        <v-row class="mt-1">
            <v-col v-for="gift in gifts" :key="gift.kind" cols="12" md="6">
                <p class="text-body-2 font-weight-medium mb-2">
                    {{ gift.title }}
                </p>
                <div class="d-flex ga-3">
                    <v-select
                        v-model="form[gift.kind]"
                        :items="kinds"
                        label="Type"
                        variant="outlined"
                        density="compact"
                        :error-messages="form.errors[gift.kind]"
                    />
                    <v-text-field
                        v-model.number="form[gift.value]"
                        type="number"
                        min="0"
                        label="How much"
                        hint="0 gives nothing"
                        variant="outlined"
                        density="compact"
                        :error-messages="form.errors[gift.value]"
                    />
                </div>
            </v-col>
            <v-col cols="12" md="6">
                <v-select
                    v-model="form.reward_on"
                    :items="[
                        {
                            title: 'After the new person pays for the first time',
                            value: 'payment',
                        },
                        {
                            title: 'As soon as the new person enters the code',
                            value: 'joining',
                        },
                    ]"
                    label="When the inviter is rewarded"
                    variant="outlined"
                    density="compact"
                    :hint="form.reward_on === 'joining' ? 'Easy to abuse with extra Google accounts' : undefined"
                    persistent-hint
                    :error-messages="form.errors.reward_on"
                />
            </v-col>
            <v-col cols="6" md="3">
                <v-text-field
                    v-model.number="form.max_rewards"
                    type="number"
                    min="1"
                    label="Most rewards per person"
                    variant="outlined"
                    density="compact"
                    :error-messages="form.errors.max_rewards"
                />
            </v-col>
            <v-col cols="6" md="3">
                <v-text-field
                    v-model.number="form.valid_days"
                    type="number"
                    min="1"
                    label="Coupons last (days)"
                    variant="outlined"
                    density="compact"
                    :error-messages="form.errors.valid_days"
                />
            </v-col>
            <v-col cols="12">
                <v-text-field
                    v-model="form.app_link"
                    label="Link to get the app (optional)"
                    placeholder="https://"
                    hint="Added to the message people share"
                    persistent-hint
                    variant="outlined"
                    density="compact"
                    :error-messages="form.errors.app_link"
                />
            </v-col>
        </v-row>
        <v-btn color="primary" class="mt-2" :loading="form.processing" :disabled="!form.isDirty" @click="save">Save invite settings</v-btn>
    </section>
</template>
