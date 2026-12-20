<script setup lang="ts">
import InteractiveLineChart from '@/components/dashboard/InteractiveLineChart.vue';
import AdsTab from '@/components/NaijaKitchen/AdsTab.vue';
import CouponsTab from '@/components/NaijaKitchen/CouponsTab.vue';
import IngredientsTab from '@/components/NaijaKitchen/IngredientsTab.vue';
import PremiumTab from '@/components/NaijaKitchen/PremiumTab.vue';
import UpdatesTab from '@/components/NaijaKitchen/UpdatesTab.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

type Tab = 'users' | 'recipes' | 'ingredients' | 'feedback' | 'premium' | 'coupons' | 'ads' | 'updates';

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

type KitchenUser = {
    id: number;
    name: string;
    email: string;
    avatar_url?: string | null;
    app_version?: string | null;
    last_seen_at?: string | null;
    premium_until: string | null;
    created_at: string;
    opens_count: number;
    views_count: number;
    likes_count: number;
    ratings_count: number;
    feedback_count: number;
};

type KitchenRecipe = {
    id: number;
    recipe_id: string;
    title: string;
    category: string;
    status: 'draft' | 'published' | 'hidden';
    views: number;
    cooked: number;
    likes: number;
    average: number | null;
    ratings: number;
};

type KitchenFeedback = {
    id: number;
    category: string;
    message: string;
    app_version?: string | null;
    reviewed_at?: string | null;
    created_at: string;
    user: { id: number; name: string; email: string };
};

const props = defineProps<{
    tab: Tab;
    stats: {
        users: number;
        new_this_week: number;
        active_this_week: number;
        likes: number;
        average_rating: number | null;
        ratings: number;
        new_feedback: number;
    };
    activity: { labels: string[]; values: number[] };
    users: Paginated<KitchenUser> | null;
    recipes: KitchenRecipe[] | null;
    ingredients: InstanceType<typeof IngredientsTab>['$props']['ingredients'] | null;
    ingredientGroups: string[];
    feedback: Paginated<KitchenFeedback> | null;
    premium: InstanceType<typeof PremiumTab>['$props']['premium'] | null;
    coupons: InstanceType<typeof CouponsTab>['$props']['coupons'] | null;
    ads: InstanceType<typeof AdsTab>['$props']['ads'] | null;
    updates: InstanceType<typeof UpdatesTab>['$props']['updates'] | null;
    filters?: { search?: string; status?: string };
}>();

const search = ref(props.filters?.search || '');
const recipeSearch = ref('');
const recipeStatus = ref('');

const shownRecipes = computed(() => (props.recipes || []).filter((recipe) => !recipeStatus.value || recipe.status === recipeStatus.value));
const statusColors = {
    draft: 'warning',
    published: 'success',
    hidden: 'default',
};

const feedbackStatus = ref(props.filters?.status || '');

const statCards = computed(() => [
    {
        label: 'Users',
        value: props.stats.users,
        note: `${props.stats.new_this_week} joined this week`,
        icon: 'mdi-account-group-outline',
        color: 'primary',
    },
    {
        label: 'Active this week',
        value: props.stats.active_this_week,
        note: 'Opened the app in 7 days',
        icon: 'mdi-cellphone-check',
        color: 'success',
    },
    {
        label: 'Likes',
        value: props.stats.likes,
        note: 'Across all recipes',
        icon: 'mdi-heart-outline',
        color: 'error',
    },
    {
        label: 'Average rating',
        value: props.stats.average_rating ?? '-',
        note: `${props.stats.ratings} ratings`,
        icon: 'mdi-star-outline',
        color: 'warning',
    },
    {
        label: 'New feedback',
        value: props.stats.new_feedback,
        note: 'Waiting for review',
        icon: 'mdi-message-text-outline',
        color: 'secondary',
    },
]);

const visit = (tab: Tab, page?: number, couponSearch?: string) =>
    router.get(
        '/admin/naija-kitchen',
        {
            tab,
            search: (tab === 'users' ? search.value : couponSearch) || undefined,
            status: tab === 'feedback' ? feedbackStatus.value || undefined : undefined,
            page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );

const openTab = (tab: unknown) => {
    if (tab !== props.tab) visit(tab as Tab);
};

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        if (props.tab === 'users') visit('users');
    }, 300);
});
watch(feedbackStatus, () => visit('feedback'));
onBeforeUnmount(() => clearTimeout(searchTimer));

const toggleReviewed = (feedback: KitchenFeedback) =>
    router.post(`/admin/naija-kitchen/feedback/${feedback.id}/toggle`, {}, { preserveScroll: true });

const formatDate = (value?: string | null) =>
    value
        ? new Date(value).toLocaleString('en-NG', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '-';

const formatDay = (value: string | null) => (value ? new Date(value).toLocaleDateString('en-NG', { dateStyle: 'medium' }) : '');
const hasPremium = (user: KitchenUser) => user.premium_until !== null && new Date(user.premium_until) > new Date();

const userHeaders = [
    { title: 'User', key: 'name', sortable: false },
    { title: 'Premium', key: 'premium_until', sortable: false },
    { title: 'App opens', key: 'opens_count', sortable: false },
    { title: 'Recipes viewed', key: 'views_count', sortable: false },
    { title: 'Likes', key: 'likes_count', sortable: false },
    { title: 'Ratings', key: 'ratings_count', sortable: false },
    { title: 'Feedback', key: 'feedback_count', sortable: false },
    { title: 'Last seen', key: 'last_seen_at', sortable: false },
    { title: 'Joined', key: 'created_at', sortable: false },
];

const recipeHeaders = [
    { title: 'Recipe', key: 'title' },
    { title: 'Status', key: 'status' },
    { title: 'Views', key: 'views' },
    { title: 'Cooked', key: 'cooked' },
    { title: 'Likes', key: 'likes' },
    { title: 'Average rating', key: 'average' },
    { title: 'Ratings', key: 'ratings' },
    { title: '', key: 'actions', sortable: false },
];
</script>

<template>
    <Head title="Naija Kitchen - Admin" />
    <AdminLayout :user="$page.props.auth.user">
        <div class="mb-6">
            <h1 class="text-h4 font-weight-bold mb-1">Naija Kitchen</h1>
            <p class="text-body-2 text-grey">Users, recipes, payments, coupons and adverts for the mobile app</p>
        </div>

        <v-row class="mb-4">
            <v-col v-for="card in statCards" :key="card.label" cols="6" md="4" lg>
                <v-card height="100%">
                    <v-card-text class="d-flex align-center">
                        <v-icon :color="card.color" size="32" class="mr-3">{{ card.icon }}</v-icon>
                        <div>
                            <p class="text-caption mb-0">{{ card.label }}</p>
                            <p class="text-h6 font-weight-bold mb-0">
                                {{ card.value }}
                            </p>
                            <p class="text-caption text-grey mb-0">
                                {{ card.note }}
                            </p>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-card class="mb-6">
            <v-card-text>
                <h2 class="text-subtitle-1 font-weight-bold mb-3">People using the app each day, last 30 days</h2>
                <div style="height: 220px">
                    <InteractiveLineChart :labels="activity.labels" :values="activity.values" label="People" show-axes />
                </div>
            </v-card-text>
        </v-card>

        <v-card>
            <v-tabs :model-value="tab" color="primary" @update:model-value="openTab">
                <v-tab value="users">Users</v-tab>
                <v-tab value="recipes">Recipes</v-tab>
                <v-tab value="ingredients">Ingredients</v-tab>
                <v-tab value="feedback">
                    Feedback
                    <v-chip v-if="stats.new_feedback" size="x-small" color="error" variant="flat" class="ml-2">{{ stats.new_feedback }}</v-chip>
                </v-tab>
                <v-tab value="premium">Premium</v-tab>
                <v-tab value="coupons">Coupons</v-tab>
                <v-tab value="ads">Ads</v-tab>
                <v-tab value="updates">App updates</v-tab>
            </v-tabs>
            <v-divider />

            <v-card-text v-if="tab === 'users'">
                <v-text-field
                    v-model="search"
                    prepend-inner-icon="mdi-magnify"
                    label="Search name or email"
                    variant="outlined"
                    density="compact"
                    hide-details
                    class="mb-4"
                    style="max-width: 340px"
                />
                <v-data-table :headers="userHeaders" :items="users?.data || []" :items-per-page="-1" hover>
                    <template #item.name="{ item }">
                        <Link :href="`/admin/naija-kitchen/users/${item.id}`" class="d-flex align-center text-decoration-none py-2">
                            <v-avatar size="36" color="primary" variant="tonal" class="mr-3">
                                <v-img v-if="item.avatar_url" :src="item.avatar_url" :alt="item.name" referrerpolicy="no-referrer" />
                                <span v-else>{{ item.name.charAt(0).toUpperCase() }}</span>
                            </v-avatar>
                            <span>
                                <span class="d-block font-weight-medium text-primary">{{ item.name }}</span>
                                <span class="d-block text-caption text-grey">{{ item.email }}</span>
                            </span>
                        </Link>
                    </template>
                    <template #item.premium_until="{ item }">
                        <v-chip v-if="hasPremium(item)" size="small" color="success" variant="tonal"
                            >Until {{ formatDay(item.premium_until) }}</v-chip
                        >
                        <span v-else class="text-grey">No</span>
                    </template>
                    <template #item.last_seen_at="{ item }">
                        {{ formatDate(item.last_seen_at) }}
                        <div v-if="item.app_version" class="text-caption text-grey">Version {{ item.app_version }}</div>
                    </template>
                    <template #item.created_at="{ item }">{{ formatDate(item.created_at) }}</template>
                    <template #no-data>
                        {{ filters?.search ? 'No user matches that search.' : 'Nobody has signed in from the app yet.' }}
                    </template>
                    <template #bottom></template>
                </v-data-table>
                <div v-if="users?.total" class="d-flex align-center justify-space-between mt-4 flex-wrap">
                    <span class="text-caption text-grey">Showing {{ users.from }} to {{ users.to }} of {{ users.total }} users</span>
                    <v-pagination
                        v-if="users.last_page > 1"
                        :model-value="users.current_page"
                        :length="users.last_page"
                        :total-visible="7"
                        density="comfortable"
                        @update:model-value="(page: number) => visit('users', page)"
                    />
                </div>
            </v-card-text>

            <v-card-text v-else-if="tab === 'recipes'">
                <div class="d-flex align-center ga-3 mb-4 flex-wrap">
                    <v-text-field
                        v-model="recipeSearch"
                        prepend-inner-icon="mdi-magnify"
                        label="Search recipes"
                        variant="outlined"
                        density="compact"
                        hide-details
                        style="max-width: 340px"
                    />
                    <v-select
                        v-model="recipeStatus"
                        :items="[
                            { title: 'All recipes', value: '' },
                            { title: 'Published', value: 'published' },
                            { title: 'Drafts', value: 'draft' },
                            { title: 'Hidden', value: 'hidden' },
                        ]"
                        label="Status"
                        variant="outlined"
                        density="compact"
                        hide-details
                        style="max-width: 180px"
                    />
                    <v-spacer />
                    <Link href="/admin/naija-kitchen/recipes/create" class="text-decoration-none">
                        <v-btn color="primary" prepend-icon="mdi-plus">Add food</v-btn>
                    </Link>
                </div>
                <v-data-table :headers="recipeHeaders" :items="shownRecipes" :search="recipeSearch" :items-per-page="25" hover>
                    <template #item.title="{ item }">
                        <div class="py-2">
                            <Link :href="`/admin/naija-kitchen/recipes/${item.id}/edit`" class="font-weight-medium text-decoration-none text-primary">
                                {{ item.title }}
                            </Link>
                            <div class="text-caption text-grey">
                                {{ item.category }}
                            </div>
                        </div>
                    </template>
                    <template #item.status="{ item }">
                        <v-chip size="small" variant="tonal" class="text-capitalize" :color="statusColors[item.status]">{{ item.status }}</v-chip>
                    </template>
                    <template #item.average="{ item }">
                        <span v-if="item.average !== null" class="d-inline-flex align-center">
                            <v-icon color="warning" size="18" class="mr-1">mdi-star</v-icon>{{ item.average }}
                        </span>
                        <span v-else class="text-grey">Not rated</span>
                    </template>
                    <template #item.actions="{ item }">
                        <Link :href="`/admin/naija-kitchen/recipes/${item.id}/edit`" class="text-decoration-none">
                            <v-btn size="small" variant="text" color="primary">Edit</v-btn>
                        </Link>
                    </template>
                    <template #no-data>No recipe matches.</template>
                </v-data-table>
            </v-card-text>

            <IngredientsTab v-else-if="tab === 'ingredients' && ingredients" :ingredients="ingredients" :groups="ingredientGroups" />
            <PremiumTab v-else-if="tab === 'premium' && premium" :premium="premium" @page="(page) => visit('premium', page)" />
            <CouponsTab
                v-else-if="tab === 'coupons' && coupons"
                :coupons="coupons"
                :search="filters?.search"
                @page="(page, text) => visit('coupons', page, text)"
            />
            <AdsTab v-else-if="tab === 'ads' && ads" :ads="ads" />
            <UpdatesTab v-else-if="tab === 'updates' && updates" :updates="updates" />

            <v-card-text v-else>
                <v-select
                    v-model="feedbackStatus"
                    :items="[
                        { title: 'All feedback', value: '' },
                        { title: 'New', value: 'new' },
                        { title: 'Reviewed', value: 'reviewed' },
                    ]"
                    label="Status"
                    variant="outlined"
                    density="compact"
                    hide-details
                    class="mb-4"
                    style="max-width: 200px"
                />
                <p v-if="!feedback?.data.length" class="text-grey mb-0 py-8 text-center">No feedback here yet.</p>
                <template v-for="item in feedback?.data || []" :key="item.id">
                    <div class="d-flex align-start ga-4 flex-wrap py-4">
                        <div style="flex: 1 1 320px; min-width: 0">
                            <div class="d-flex align-center ga-2 mb-2 flex-wrap">
                                <v-chip size="small" color="primary" variant="tonal" class="text-capitalize">{{ item.category }}</v-chip>
                                <v-chip v-if="!item.reviewed_at" size="small" color="error" variant="tonal">New</v-chip>
                                <span class="text-caption text-grey">
                                    {{ formatDate(item.created_at) }}<template v-if="item.app_version">, version {{ item.app_version }}</template>
                                </span>
                            </div>
                            <p class="text-body-1 mb-2" style="white-space: pre-wrap; overflow-wrap: anywhere">
                                {{ item.message }}
                            </p>
                            <Link :href="`/admin/naija-kitchen/users/${item.user.id}`" class="text-body-2 text-decoration-none text-primary">
                                {{ item.user.name }} ({{ item.user.email }})
                            </Link>
                        </div>
                        <v-btn
                            size="small"
                            variant="tonal"
                            :color="item.reviewed_at ? undefined : 'success'"
                            :prepend-icon="item.reviewed_at ? 'mdi-undo' : 'mdi-check'"
                            @click="toggleReviewed(item)"
                        >
                            {{ item.reviewed_at ? 'Mark as new' : 'Mark reviewed' }}
                        </v-btn>
                    </div>
                    <v-divider />
                </template>
                <v-pagination
                    v-if="feedback && feedback.last_page > 1"
                    :model-value="feedback.current_page"
                    :length="feedback.last_page"
                    :total-visible="7"
                    density="comfortable"
                    class="mt-4"
                    @update:model-value="(page: number) => visit('feedback', page)"
                />
            </v-card-text>
        </v-card>
    </AdminLayout>
</template>
