<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

type Ads = {
    enabled: boolean;
    test_mode: boolean;
    app_id: string | null;
    banner_id: string | null;
    interstitial_id: string | null;
    every: number;
    gap_minutes: number;
};

const props = defineProps<{ ads: Ads }>();

const form = useForm({ ...props.ads });
const save = () => form.put('/admin/naija-kitchen/settings/ads', { preserveScroll: true });
const ids = [
    {
        key: 'app_id',
        label: 'AdMob app ID',
        placeholder: 'ca-app-pub-1234567890123456~1234567890',
    },
    {
        key: 'banner_id',
        label: 'Banner ad unit ID',
        placeholder: 'ca-app-pub-1234567890123456/1234567890',
    },
    {
        key: 'interstitial_id',
        label: 'Full-screen (interstitial) ad unit ID',
        placeholder: 'ca-app-pub-1234567890123456/1234567890',
    },
] as const;
</script>

<template>
    <v-card-text>
        <p class="text-body-2 text-grey mb-0" style="max-width: 720px">
            Adverts show only to people without Premium. Changes reach phones the next time the app opens online, with no app update.
        </p>
        <v-switch v-model="form.enabled" color="primary" label="Show adverts" hide-details />
        <v-switch v-model="form.test_mode" color="primary" label="Use Google's test adverts" hide-details />
        <p class="text-caption text-grey mb-4" style="max-width: 720px">
            Keep this on until the layout looks right on your own phone. Test adverts earn nothing. Tapping your own real adverts can get an AdMob
            account closed.
        </p>

        <v-text-field
            v-for="id in ids"
            :key="id.key"
            v-model="form[id.key]"
            :label="id.label"
            :placeholder="id.placeholder"
            variant="outlined"
            density="compact"
            style="max-width: 560px"
            class="mb-2"
            :error-messages="form.errors[id.key]"
        />

        <div class="d-flex ga-4 flex-wrap" style="max-width: 560px">
            <v-text-field
                v-model.number="form.every"
                type="number"
                min="0"
                max="50"
                label="Full-screen advert after how many recipes"
                hint="0 turns full-screen adverts off"
                persistent-hint
                variant="outlined"
                density="compact"
                style="flex: 1 1 260px"
                :error-messages="form.errors.every"
            />
            <v-text-field
                v-model.number="form.gap_minutes"
                type="number"
                min="1"
                max="240"
                label="Minutes between them, at least"
                variant="outlined"
                density="compact"
                style="flex: 1 1 220px"
                :error-messages="form.errors.gap_minutes"
            />
        </div>
        <v-btn color="primary" class="mt-6" :loading="form.processing" :disabled="!form.isDirty" @click="save">Save adverts</v-btn>
    </v-card-text>
</template>
