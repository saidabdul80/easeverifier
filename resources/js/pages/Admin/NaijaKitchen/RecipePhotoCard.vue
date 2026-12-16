<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// A dish photo for the app. Phones download it in the background the next time they are online.
const props = defineProps<{ recipeId: number; photoUrl: string | null; credit: string | null }>();

const form = useForm<{ photo: File | null; credit: string }>({ photo: null, credit: props.credit ?? '' });
const preview = ref<string | null>(null);
const chosen = ref<File | null>(null);
const shown = computed(() => preview.value ?? props.photoUrl);

function picked(files: File | File[] | null) {
    const file = Array.isArray(files) ? files[0] : files;
    form.photo = file ?? null;
    preview.value = file ? URL.createObjectURL(file) : null;
}

function upload() {
    form.post(`/admin/naija-kitchen/recipes/${props.recipeId}/photo`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.photo = null;
            chosen.value = null;
            preview.value = null;
        },
    });
}

function remove() {
    if (confirm('Remove this photo? The app goes back to its own photo, or the category icon.')) {
        router.delete(`/admin/naija-kitchen/recipes/${props.recipeId}/photo`, { preserveScroll: true });
    }
}
</script>

<template>
    <v-card>
        <v-card-title class="text-subtitle-1 font-weight-bold">Photo</v-card-title>
        <v-card-text>
            <v-row align="center">
                <v-col cols="12" sm="5">
                    <v-img v-if="shown" :src="shown" :aspect-ratio="3 / 2" cover rounded="lg" class="bg-grey-lighten-3" />
                    <div v-else class="d-flex align-center justify-center rounded-lg bg-grey-lighten-3 text-medium-emphasis text-body-2 text-center pa-4" style="aspect-ratio: 3 / 2">
                        No photo uploaded. The app shows its own photo for this dish, or the category icon.
                    </div>
                </v-col>
                <v-col cols="12" sm="7">
                    <v-file-input
                        label="Choose a photo"
                        accept="image/jpeg,image/png,image/webp"
                        prepend-icon="mdi-camera"
                        :error-messages="form.errors.photo"
                        hint="Bright and clear, the dish on a plate. It is cropped to 3:2 for the recipe page and to a square for lists."
                        persistent-hint
                        v-model="chosen"
                        @update:model-value="picked"
                    />
                    <v-text-field
                        v-model="form.credit"
                        class="mt-3"
                        label="Credit (optional)"
                        placeholder="Photographer, licence"
                        :error-messages="form.errors.credit"
                        hint="Shown under the recipe. Needed for Creative Commons photos."
                        persistent-hint
                    />
                    <div class="d-flex flex-wrap ga-2 mt-4">
                        <v-btn color="primary" :disabled="!form.photo" :loading="form.processing" @click="upload">
                            {{ photoUrl ? 'Replace photo' : 'Upload photo' }}
                        </v-btn>
                        <v-btn v-if="photoUrl" variant="text" color="error" @click="remove">Remove photo</v-btn>
                    </div>
                </v-col>
            </v-row>
        </v-card-text>
    </v-card>
</template>
