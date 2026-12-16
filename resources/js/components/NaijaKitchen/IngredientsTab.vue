<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type KitchenIngredient = {
    id: number;
    name: string;
    group: string;
    keeps_days: number | null;
    is_basic: boolean;
    recipes: number;
};

defineProps<{ ingredients: KitchenIngredient[]; groups: string[] }>();

const ingredientSearch = ref('');
const editing = ref<KitchenIngredient | null>(null);
const ingredientForm = useForm({
    group: '',
    keeps_days: null as number | null,
    is_basic: false,
});
const editIngredient = (ingredient: KitchenIngredient) => {
    ingredientForm.clearErrors();
    ingredientForm.group = ingredient.group;
    ingredientForm.keeps_days = ingredient.keeps_days;
    ingredientForm.is_basic = ingredient.is_basic;
    editing.value = ingredient;
};
const saveIngredient = () =>
    ingredientForm
        .transform((data) => ({ ...data, keeps_days: data.keeps_days || null }))
        .put(`/admin/naija-kitchen/ingredients/${editing.value?.id}`, {
            preserveScroll: true,
            onSuccess: () => (editing.value = null),
        });

const ingredientHeaders = [
    { title: 'Ingredient', key: 'name' },
    { title: 'Group', key: 'group' },
    { title: 'Stays fresh', key: 'keeps_days' },
    { title: 'Basic', key: 'is_basic' },
    { title: 'Recipes', key: 'recipes' },
    { title: '', key: 'actions', sortable: false },
];
</script>

<template>
    <v-card-text>
        <p class="text-body-2 text-grey mb-4">
            Basics are assumed to be at home when the app looks for dishes. "Stays fresh" is how many days before the app says to use it soon. New
            ingredients are added here by themselves when you use them in a recipe.
        </p>
        <v-text-field
            v-model="ingredientSearch"
            prepend-inner-icon="mdi-magnify"
            label="Search ingredients"
            variant="outlined"
            density="compact"
            hide-details
            class="mb-4"
            style="max-width: 340px"
        />
        <v-data-table :headers="ingredientHeaders" :items="ingredients" :search="ingredientSearch" :items-per-page="25" hover>
            <template #item.keeps_days="{ item }">
                <span v-if="item.keeps_days">{{ item.keeps_days }} {{ item.keeps_days === 1 ? 'day' : 'days' }}</span>
                <span v-else class="text-grey">Long lasting</span>
            </template>
            <template #item.is_basic="{ item }">
                <v-chip v-if="item.is_basic" size="small" color="primary" variant="tonal">Basic</v-chip>
            </template>
            <template #item.actions="{ item }">
                <v-btn size="small" variant="text" color="primary" @click="editIngredient(item)">Edit</v-btn>
            </template>
            <template #no-data>No ingredient matches.</template>
        </v-data-table>
        <v-dialog :model-value="editing !== null" max-width="440" @update:model-value="editing = null">
            <v-card v-if="editing">
                <v-card-title>{{ editing.name }}</v-card-title>
                <v-card-text>
                    <v-select
                        v-model="ingredientForm.group"
                        :items="groups"
                        label="Group"
                        variant="outlined"
                        :error-messages="ingredientForm.errors.group"
                        class="mb-2"
                    />
                    <v-text-field
                        v-model.number="ingredientForm.keeps_days"
                        type="number"
                        min="1"
                        max="365"
                        label="Stays fresh for (days)"
                        hint="Leave empty for things that last, like rice"
                        persistent-hint
                        variant="outlined"
                        :error-messages="ingredientForm.errors.keeps_days"
                        class="mb-2"
                    />
                    <v-switch v-model="ingredientForm.is_basic" color="primary" label="Basic that most homes always have" hide-details />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="editing = null">Cancel</v-btn>
                    <v-btn color="primary" variant="flat" :loading="ingredientForm.processing" @click="saveIngredient">Save</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </v-card-text>
</template>
