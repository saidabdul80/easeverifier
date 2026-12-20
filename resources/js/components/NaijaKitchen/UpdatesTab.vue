<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

type Updates = { oldest: number | null };

const props = defineProps<{ updates: Updates }>();

const form = useForm({ oldest: props.updates.oldest as number | string | null });
const save = () =>
    form
        .transform((data) => ({ oldest: data.oldest ? Number(data.oldest) : null }))
        .put('/admin/naija-kitchen/settings/updates', {
            preserveScroll: true,
            onSuccess: () => form.defaults(),
        });
</script>

<template>
    <v-card-text>
        <p class="text-body-2 text-grey mb-2" style="max-width: 720px">
            When Google Play has a newer version, the app offers it by itself and people can choose Later. Nothing to set here for that.
        </p>
        <p class="text-body-2 text-grey mb-5" style="max-width: 720px">
            Fill this in only when an old version must not be used any more. People below it see a full screen asking them to update, and can't go
            on until they do.
        </p>
        <v-text-field
            v-model="form.oldest"
            type="number"
            min="1"
            max="100000"
            clearable
            label="Oldest version code allowed"
            placeholder="Nobody has to update"
            persistent-placeholder
            hint="The version code is the number before the name in Play Console: 3 in &quot;3 (1.1)&quot;. Leave empty to let everyone choose."
            persistent-hint
            variant="outlined"
            density="compact"
            style="max-width: 560px"
            :error-messages="form.errors.oldest"
        />
        <p class="text-caption text-grey mt-4 mb-0" style="max-width: 720px">
            Nobody is stopped before Google Play has this version ready for their phone. Version 1.0 can't show the screen, as it was made before
            this setting.
        </p>
        <v-btn color="primary" class="mt-6" :loading="form.processing" :disabled="!form.isDirty" @click="save">Save</v-btn>
    </v-card-text>
</template>
