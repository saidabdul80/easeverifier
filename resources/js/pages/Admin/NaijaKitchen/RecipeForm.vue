<script setup lang="ts">
import MatchingItems, {
    type Item,
    type Kind,
} from '@/components/NaijaKitchen/MatchingItems.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import RecipePhotoCard from './RecipePhotoCard.vue';

type Status = 'draft' | 'published' | 'hidden';

const props = defineProps<{
    recipe: {
        id: number;
        title: string;
        local_name: string | null;
        category: string;
        origin: string | null;
        region: string | null;
        minutes: number;
        serves_amount: string | null;
        serves_label: string | null;
        about: string | null;
        storage: string | null;
        ingredients: string[];
        steps: [string, string][];
        serve_with: string[];
        tips: string[];
        roles: string[];
        items: { n: string; k: Kind; s?: string[] }[];
        status: Status;
        photo_credit: string | null;
        video: string | null;
    } | null;
    photoUrl: string | null;
    categories: string[];
    ingredients: { name: string; is_basic: boolean; swaps: string[] }[];
}>();

const recipe = props.recipe;

// Lists are edited as plain text, one entry per line
const form = useForm({
    title: recipe?.title ?? '',
    local_name: recipe?.local_name ?? '',
    category: recipe?.category ?? '',
    origin: recipe?.origin ?? '',
    region: recipe?.region ?? 'Pan-Nigerian',
    minutes: (recipe?.minutes || null) as number | null,
    serves_amount: recipe?.serves_amount ?? '4–6',
    serves_label: recipe?.serves_label ?? 'Serves',
    about: recipe?.about ?? '',
    storage: recipe?.storage ?? '',
    ingredients: (recipe?.ingredients ?? []).join('\n'),
    steps: (recipe?.steps ?? [['', '']]).map(([title, text]) => ({
        title,
        text,
    })),
    serve_with: (recipe?.serve_with ?? []).join('\n'),
    tips: (recipe?.tips ?? []).join('\n'),
    roles: recipe?.roles ?? ['main'],
    items: (recipe?.items ?? []).map(
        (item): Item => ({ name: item.n, kind: item.k, swaps: item.s ?? [] }),
    ),
    status: (recipe?.status ?? 'draft') as Status,
    video: recipe?.video ? `https://youtu.be/${recipe.video}` : '',
    notify: true,
});

// The same reading of a YouTube link as the server's NaijaKitchenRecipe::videoId
const videoId = (link: string | null) => {
    const text = (link ?? '').trim();
    if (/^[\w-]{11}$/.test(text)) return text;
    const match = text.match(
        /^(?:https?:\/\/)?(?:www\.|m\.|music\.)?(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/|v\/))([\w-]{11})(?:[?&#/].*)?$/i,
    );
    return match ? match[1] : null;
};
const newVideo = computed(() => {
    const id = videoId(form.video);
    return id !== null && id !== (recipe?.video ?? null);
});
// What a notification would announce: a new video, a recipe going into the app for the first time, or changes to one
const announce = computed(() =>
    newVideo.value
        ? 'video'
        : recipe?.status !== 'published' && recipe?.status !== 'hidden'
          ? 'recipe'
          : 'update',
);
// Ticked for news; for changes only when the admin chooses, so small fixes don't buzz every phone
watch(
    announce,
    (kind) => {
        form.notify = kind !== 'update';
    },
    { immediate: true },
);

const isLive = recipe !== null && recipe.status !== 'draft';
const lines = (text: string) =>
    text
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

const roles = [
    { title: 'Full meal', value: 'main' },
    { title: 'Breakfast', value: 'breakfast' },
    { title: 'Soup (eaten with swallow)', value: 'soup' },
    { title: 'Swallow', value: 'swallow' },
    { title: 'Stew or sauce (eaten with rice or yam)', value: 'stew' },
    { title: 'Pepper soup', value: 'pepper' },
];

// A new soup should be used as a soup, and so on. The admin can still change it.
const usualRoles: Record<string, string[]> = {
    Soups: ['soup'],
    Swallows: ['swallow'],
    'Stews & Sauces': ['stew'],
    'Pepper Soups': ['pepper'],
    'Breakfast & Quick Meals': ['breakfast'],
    'Meat & Fish': [],
    'Snacks & Small Chops': [],
    'Cakes & Sweets': [],
    Drinks: [],
    'Spices & Preserving': [],
};
if (!recipe)
    watch(
        () => form.category,
        (category) => (form.roles = [...(usualRoles[category] ?? ['main'])]),
    );

// Errors come back as "items.2.name"; show the first one of each section in plain view
const errorFor = (field: string) =>
    Object.entries(form.errors).find(
        ([key]) => key === field || key.startsWith(`${field}.`),
    )?.[1];
// An error goes away as soon as that part is changed
(Object.keys(form.data()) as (keyof ReturnType<typeof form.data>)[]).forEach(
    (field) =>
        watch(
            () => form[field],
            () =>
                form.clearErrors(
                    ...(Object.keys(form.errors).filter(
                        (key) => key === field || key.startsWith(`${field}.`),
                    ) as (keyof typeof form.errors)[]),
                ),
            { deep: true },
        ),
);

const save = (status: Status) => {
    form.status = status;
    form.items = form.items.filter((item) => item.name?.trim());
    form.transform((data) => ({
        ...data,
        ingredients: lines(data.ingredients),
        serve_with: lines(data.serve_with),
        tips: lines(data.tips),
        steps: data.steps.filter(
            (step) => step.title?.trim() || step.text?.trim(),
        ),
        notify: data.notify && status === 'published',
    }));
    const options = {
        preserveScroll: true,
        onError: () => window.scrollTo({ top: 0, behavior: 'smooth' }),
    };

    if (recipe) form.put(`/admin/naija-kitchen/recipes/${recipe.id}`, options);
    else form.post('/admin/naija-kitchen/recipes', options);
};

const confirmDelete = ref(false);
const destroy = () =>
    router.delete(`/admin/naija-kitchen/recipes/${recipe?.id}`);
</script>

<template>
    <Head :title="`${recipe ? 'Edit' : 'Add'} food - Naija Kitchen`" />
    <AdminLayout :user="$page.props.auth.user">
        <Link
            href="/admin/naija-kitchen?tab=recipes"
            class="d-inline-flex align-center text-body-2 text-decoration-none mb-4 text-primary"
        >
            <v-icon size="18" class="mr-1">mdi-arrow-left</v-icon>Naija Kitchen
            recipes
        </Link>
        <h1 class="text-h4 font-weight-bold mb-6">
            {{ recipe ? recipe.title : 'Add food' }}
        </h1>

        <v-alert
            v-if="form.hasErrors"
            type="error"
            variant="tonal"
            class="mb-6"
            title="This isn't saved yet"
        >
            <div
                v-for="message in new Set(Object.values(form.errors))"
                :key="message"
            >
                {{ message }}
            </div>
        </v-alert>

        <RecipePhotoCard
            v-if="recipe"
            :recipe-id="recipe.id"
            :photo-url="photoUrl"
            :credit="recipe.photo_credit"
            class="mb-6"
        />
        <form @submit.prevent="save(isLive ? form.status : 'published')">
            <v-row>
                <v-col cols="12" md="8">
                    <v-card class="mb-6">
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >The dish</v-card-title
                        >
                        <v-card-text>
                            <v-text-field
                                v-model="form.title"
                                label="Name"
                                placeholder="Ofe Nsala (White Soup)"
                                maxlength="150"
                                variant="outlined"
                                :error-messages="form.errors.title"
                                class="mb-2"
                            />
                            <v-text-field
                                v-model="form.local_name"
                                label="Other names (optional)"
                                variant="outlined"
                                :error-messages="form.errors.local_name"
                                class="mb-2"
                            />
                            <v-textarea
                                v-model="form.about"
                                label="About this dish (optional)"
                                variant="outlined"
                                rows="3"
                                auto-grow
                                :error-messages="form.errors.about"
                            />
                        </v-card-text>
                    </v-card>

                    <v-card class="mb-6">
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Ingredients</v-card-title
                        >
                        <v-card-text>
                            <v-textarea
                                v-model="form.ingredients"
                                label="One per line, with amounts"
                                placeholder="1 medium catfish, cut into pieces"
                                variant="outlined"
                                rows="8"
                                auto-grow
                                :error-messages="errorFor('ingredients')"
                            />
                        </v-card-text>
                    </v-card>

                    <MatchingItems
                        v-model="form.items"
                        class="mb-6"
                        :title="form.title"
                        :lines="lines(form.ingredients)"
                        :ingredients="ingredients"
                        :errors="form.errors"
                        :error="errorFor('items')"
                    />

                    <v-card class="mb-6">
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Method</v-card-title
                        >
                        <v-card-text>
                            <v-alert
                                v-if="errorFor('steps')"
                                type="error"
                                variant="tonal"
                                density="compact"
                                class="mb-4"
                                >{{ errorFor('steps') }}</v-alert
                            >
                            <div
                                v-for="(step, index) in form.steps"
                                :key="index"
                                class="d-flex ga-3 mb-4"
                            >
                                <span
                                    class="text-body-1 font-weight-bold pt-2"
                                    style="width: 24px"
                                    >{{ index + 1 }}</span
                                >
                                <div style="flex: 1; min-width: 0">
                                    <v-text-field
                                        v-model="step.title"
                                        label="Step name (optional)"
                                        variant="outlined"
                                        density="compact"
                                        hide-details
                                        class="mb-2"
                                    />
                                    <v-textarea
                                        v-model="step.text"
                                        label="What to do"
                                        variant="outlined"
                                        density="compact"
                                        rows="2"
                                        auto-grow
                                        hide-details
                                    />
                                </div>
                                <v-btn
                                    icon
                                    variant="text"
                                    size="small"
                                    :aria-label="`Remove step ${index + 1}`"
                                    @click="form.steps.splice(index, 1)"
                                    ><v-icon>mdi-close</v-icon></v-btn
                                >
                            </div>
                            <v-btn
                                variant="text"
                                color="primary"
                                prepend-icon="mdi-plus"
                                @click="
                                    form.steps.push({ title: '', text: '' })
                                "
                                >Add step</v-btn
                            >
                        </v-card-text>
                    </v-card>

                    <v-card>
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Extras</v-card-title
                        >
                        <v-card-text>
                            <v-textarea
                                v-model="form.serve_with"
                                label="Serve with, one per line (optional)"
                                variant="outlined"
                                rows="2"
                                auto-grow
                                :error-messages="errorFor('serve_with')"
                                class="mb-2"
                            />
                            <v-textarea
                                v-model="form.tips"
                                label="Tips, one per line (optional)"
                                variant="outlined"
                                rows="2"
                                auto-grow
                                :error-messages="errorFor('tips')"
                                class="mb-2"
                            />
                            <v-textarea
                                v-model="form.storage"
                                label="Storage (optional)"
                                variant="outlined"
                                rows="2"
                                auto-grow
                                :error-messages="form.errors.storage"
                            />
                        </v-card-text>
                    </v-card>
                </v-col>

                <v-col cols="12" md="4">
                    <v-card class="mb-6">
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Details</v-card-title
                        >
                        <v-card-text>
                            <v-select
                                v-model="form.category"
                                :items="categories"
                                label="Category"
                                variant="outlined"
                                :error-messages="form.errors.category"
                                class="mb-2"
                            />
                            <v-select
                                v-model="form.roles"
                                :items="roles"
                                label="Used in timetables as"
                                multiple
                                chips
                                variant="outlined"
                                hint="Leave empty for snacks, sides and drinks"
                                persistent-hint
                                :error-messages="errorFor('roles')"
                                class="mb-4"
                            />
                            <v-text-field
                                v-model.number="form.minutes"
                                type="number"
                                min="1"
                                max="2880"
                                label="Cooking time (minutes)"
                                variant="outlined"
                                :error-messages="form.errors.minutes"
                                class="mb-2"
                            />
                            <div class="d-flex ga-3">
                                <v-text-field
                                    v-model="form.serves_amount"
                                    label="Amount"
                                    maxlength="20"
                                    variant="outlined"
                                    :error-messages="form.errors.serves_amount"
                                    class="mb-2"
                                />
                                <v-combobox
                                    v-model="form.serves_label"
                                    :items="['Serves', 'Pieces', 'Glasses']"
                                    label="Unit"
                                    variant="outlined"
                                    :error-messages="form.errors.serves_label"
                                    class="mb-2"
                                />
                            </div>
                            <v-text-field
                                v-model="form.origin"
                                label="Origin (optional)"
                                variant="outlined"
                                :error-messages="form.errors.origin"
                                class="mb-2"
                            />
                            <v-text-field
                                v-model="form.region"
                                label="Region (optional)"
                                variant="outlined"
                                :error-messages="form.errors.region"
                            />
                        </v-card-text>
                    </v-card>

                    <v-card class="mb-6">
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Video</v-card-title
                        >
                        <v-card-text>
                            <v-text-field
                                v-model="form.video"
                                label="YouTube link (optional)"
                                placeholder="https://youtu.be/…"
                                hint="Shows on the recipe page in the app. Leave empty for no video."
                                persistent-hint
                                clearable
                                variant="outlined"
                                density="compact"
                                :error-messages="form.errors.video"
                            />
                            <v-img
                                v-if="videoId(form.video)"
                                :src="`https://i.ytimg.com/vi/${videoId(form.video)}/hqdefault.jpg`"
                                aspect-ratio="1.78"
                                cover
                                class="mt-3 rounded"
                            />
                        </v-card-text>
                    </v-card>

                    <v-card>
                        <v-card-title class="text-subtitle-1 font-weight-bold"
                            >Publish</v-card-title
                        >
                        <v-card-text>
                            <v-checkbox
                                v-if="recipe?.status !== 'hidden'"
                                v-model="form.notify"
                                density="compact"
                                hide-details
                                class="mb-1"
                                :label="
                                    announce === 'video'
                                        ? 'Send everyone a notification about the new video'
                                        : announce === 'recipe'
                                          ? 'Send everyone a notification about this new recipe'
                                          : 'Send everyone a notification that this recipe was updated'
                                "
                            />
                            <p
                                v-if="recipe?.status !== 'hidden'"
                                class="text-caption text-grey ms-10 mb-3"
                            >
                                Sent when you publish. Tapping it opens the
                                recipe with your latest changes.
                            </p>
                            <p class="text-body-2 text-grey mb-4">
                                {{
                                    !isLive
                                        ? 'Drafts are only seen here. Publishing sends it to phones the next time they are online.'
                                        : recipe?.status === 'hidden'
                                          ? 'Hidden from the app. Timetables that already use it keep working.'
                                          : 'In the app now. Changes reach phones the next time they are online.'
                                }}
                            </p>
                            <template v-if="isLive">
                                <v-btn
                                    block
                                    color="primary"
                                    class="mb-3"
                                    :loading="form.processing"
                                    @click="save(recipe!.status)"
                                    >Save changes</v-btn
                                >
                                <v-btn
                                    v-if="recipe?.status === 'published'"
                                    block
                                    variant="tonal"
                                    :disabled="form.processing"
                                    @click="save('hidden')"
                                    >Hide from the app</v-btn
                                >
                                <v-btn
                                    v-else
                                    block
                                    variant="tonal"
                                    color="success"
                                    :disabled="form.processing"
                                    @click="save('published')"
                                    >Show in the app again</v-btn
                                >
                            </template>
                            <template v-else>
                                <v-btn
                                    block
                                    color="primary"
                                    class="mb-3"
                                    :loading="form.processing"
                                    @click="save('published')"
                                    >Publish to the app</v-btn
                                >
                                <v-btn
                                    block
                                    variant="tonal"
                                    class="mb-3"
                                    :disabled="form.processing"
                                    @click="save('draft')"
                                    >Save as draft</v-btn
                                >
                                <v-btn
                                    v-if="recipe"
                                    block
                                    variant="text"
                                    color="error"
                                    :disabled="form.processing"
                                    @click="confirmDelete = true"
                                    >Delete draft</v-btn
                                >
                            </template>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>
        </form>

        <v-dialog v-model="confirmDelete" max-width="400">
            <v-card>
                <v-card-title>Delete this draft?</v-card-title>
                <v-card-text>It can't be brought back.</v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="confirmDelete = false"
                        >Keep it</v-btn
                    >
                    <v-btn color="error" variant="flat" @click="destroy"
                        >Delete</v-btn
                    >
                </v-card-actions>
            </v-card>
        </v-dialog>
    </AdminLayout>
</template>
