<script setup lang="ts">
import { computed, ref } from 'vue';

export type Kind = 'main' | 'need' | 'opt';
export type Item = { name: string; kind: Kind; swaps: string[] };

const props = defineProps<{
    title: string;
    lines: string[];
    ingredients: { name: string; is_basic: boolean; swaps: string[] }[];
    errors: Record<string, string>;
    error?: string;
}>();
const items = defineModel<Item[]>({ required: true });

const names = computed(() =>
    props.ingredients.map((ingredient) => ingredient.name),
);
const kinds = [
    { title: 'Main ingredient', value: 'main' },
    { title: 'Needed', value: 'need' },
    { title: 'Optional', value: 'opt' },
];

/* ---------- reading the ingredient lines ---------- */
const escapeRegex = (text: string) =>
    text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
// "Atarodo (hot pepper)" is found as "atarodo" or "hot pepper", in singular or plural
const matchers = computed(() =>
    props.ingredients.flatMap((ingredient) =>
        ingredient.name
            .toLowerCase()
            .split(/[()]/)
            .map((word) => word.trim())
            .filter(Boolean)
            .map((word) => ({
                ...ingredient,
                pattern: new RegExp(
                    `\\b${escapeRegex(word.replace(/(?<=o)es$|(?<!s)s$/, ''))}(?:es|s)?\\b`,
                    'i',
                ),
                size: word.length,
            })),
    ),
);
const note = ref('');
const fillItems = () => {
    const found = new Map<string, Item & { basic: boolean }>();

    props.lines.forEach((line) => {
        const kind: Kind = /\boptional\b/i.test(line) ? 'opt' : 'need';
        const text = line.replace(/\([^)]*\)/g, ' ').split(/ — |, | for /)[0];
        const best = [...matchers.value]
            .sort((a, b) => b.size - a.size)
            .find(
                (matcher) =>
                    matcher.pattern.test(text) || matcher.pattern.test(line),
            );
        if (best && !found.has(best.name))
            found.set(best.name, {
                name: best.name,
                kind,
                swaps: kind === 'opt' ? [] : [...best.swaps],
                basic: best.is_basic,
            });
    });

    const listed = new Set(items.value.map((item) => item.name?.toLowerCase()));
    const fresh = [...found.values()].filter(
        (item) => !listed.has(item.name.toLowerCase()),
    );
    if (!items.value.some((item) => item.kind === 'main')) {
        const main =
            fresh.find(
                (item) =>
                    !item.basic &&
                    props.title
                        .toLowerCase()
                        .includes(
                            item.name
                                .split(' (')[0]
                                .toLowerCase()
                                .replace(/s$/, ''),
                        ),
            ) ?? fresh.find((item) => !item.basic && item.kind === 'need');
        if (main) main.kind = 'main';
    }
    items.value.push(
        ...fresh.map(({ name, kind, swaps }) => ({ name, kind, swaps })),
    );
    note.value = fresh.length
        ? `${fresh.length} added. Check them before you publish.`
        : 'Nothing new was recognised in the ingredients.';
};

const addItem = () => items.value.push({ name: '', kind: 'need', swaps: [] });
</script>

<template>
    <v-card>
        <v-card-title class="text-subtitle-1 font-weight-bold"
            >Matching for "What can I cook?"</v-card-title
        >
        <v-card-text>
            <p class="text-body-2 text-grey mb-4">
                The app compares these with what people have at home. The main
                ingredient is what the dish can't exist without. Optional items
                are never counted as missing. Swaps can stand in for an item.
            </p>
            <div class="d-flex align-center ga-3 mb-4 flex-wrap">
                <v-btn
                    variant="tonal"
                    color="primary"
                    prepend-icon="mdi-auto-fix"
                    @click="fillItems"
                    >Fill from ingredients</v-btn
                >
                <span class="text-caption text-grey" role="status">{{
                    note
                }}</span>
            </div>
            <v-alert
                v-if="error"
                type="error"
                variant="tonal"
                density="compact"
                class="mb-4"
                >{{ error }}</v-alert
            >
            <div
                v-for="(item, index) in items"
                :key="index"
                class="d-flex align-start ga-2 py-3"
                style="border-top: 1px solid rgba(0, 0, 0, 0.08)"
            >
                <div
                    class="d-flex align-start ga-3 flex-wrap"
                    style="flex: 1; min-width: 0"
                >
                    <v-combobox
                        v-model="item.name"
                        :items="names"
                        label="Item"
                        variant="outlined"
                        density="compact"
                        hide-details="auto"
                        :error-messages="errors[`items.${index}.name`]"
                        style="flex: 1 1 200px"
                    />
                    <v-select
                        v-model="item.kind"
                        :items="kinds"
                        label="How important"
                        variant="outlined"
                        density="compact"
                        hide-details
                        style="flex: 0 1 180px"
                    />
                    <v-combobox
                        v-model="item.swaps"
                        :items="names"
                        label="Swaps (optional)"
                        multiple
                        chips
                        closable-chips
                        variant="outlined"
                        density="compact"
                        hide-details
                        style="flex: 1 1 240px"
                    />
                </div>
                <v-btn
                    icon
                    variant="text"
                    size="small"
                    :aria-label="`Remove ${item.name || 'item'}`"
                    @click="items.splice(index, 1)"
                    ><v-icon>mdi-close</v-icon></v-btn
                >
            </div>
            <v-btn
                variant="text"
                color="primary"
                prepend-icon="mdi-plus"
                class="mt-2"
                @click="addItem"
                >Add item</v-btn
            >
        </v-card-text>
    </v-card>
</template>
