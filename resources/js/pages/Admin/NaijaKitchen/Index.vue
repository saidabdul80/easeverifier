<script setup lang="ts">
import InteractiveLineChart from '@/components/dashboard/InteractiveLineChart.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

type Tab = 'users' | 'recipes' | 'feedback';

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
    created_at: string;
    opens_count: number;
    views_count: number;
    likes_count: number;
    ratings_count: number;
    feedback_count: number;
};

type KitchenRecipe = {
    recipe_id: string;
    title: string;
    views: number;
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
    feedback: Paginated<KitchenFeedback> | null;
    filters?: { search?: string; status?: string };
}>();

const search = ref(props.filters?.search || '');
const recipeSearch = ref('');
const feedbackStatus = ref(props.filters?.status || '');

const statCards = computed(() => [
    { label: 'Users', value: props.stats.users, note: `${props.stats.new_this_week} joined this week`, icon: 'mdi-account-group-outline', color: 'primary' },
    { label: 'Active this week', value: props.stats.active_this_week, note: 'Opened the app in 7 days', icon: 'mdi-cellphone-check', color: 'success' },
    { label: 'Likes', value: props.stats.likes, note: 'Across all recipes', icon: 'mdi-heart-outline', color: 'error' },
    { label: 'Average rating', value: props.stats.average_rating ?? '-', note: `${props.stats.ratings} ratings`, icon: 'mdi-star-outline', color: 'warning' },
    { label: 'New feedback', value: props.stats.new_feedback, note: 'Waiting for review', icon: 'mdi-message-text-outline', color: 'secondary' },
]);

const visit = (tab: Tab, page?: number) =>
    router.get(
        '/admin/naija-kitchen',
        {
            tab,
            search: tab === 'users' ? search.value || undefined : undefined,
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
    value ? new Date(value).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' }) : '-';

const userHeaders = [
    { title: 'User', key: 'name', sortable: false },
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
    { title: 'Views', key: 'views' },
    { title: 'Likes', key: 'likes' },
    { title: 'Average rating', key: 'average' },
    { title: 'Ratings', key: 'ratings' },
];
</script>

<template>
    <Head title="Naija Kitchen - Admin" />
    <AdminLayout :user="$page.props.auth.user">
        <div class="mb-6">
            <h1 class="text-h4 font-weight-bold mb-1">Naija Kitchen</h1>
            <p class="text-body-2 text-grey">Users, usage, likes, ratings and feedback from the mobile app</p>
        </div>

        <v-row class="mb-4">
            <v-col v-for="card in statCards" :key="card.label" cols="6" md="4" lg>
                <v-card height="100%">
                    <v-card-text class="d-flex align-center">
                        <v-icon :color="card.color" size="32" class="mr-3">{{ card.icon }}</v-icon>
                        <div>
                            <p class="text-caption mb-0">{{ card.label }}</p>
                            <p class="text-h6 font-weight-bold mb-0">{{ card.value }}</p>
                            <p class="text-caption text-grey mb-0">{{ card.note }}</p>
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
                <v-tab value="feedback">
                    Feedback
                    <v-chip v-if="stats.new_feedback" size="x-small" color="error" variant="flat" class="ml-2">{{ stats.new_feedback }}</v-chip>
                </v-tab>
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
                        <Link :href="`/admin/naija-kitchen/users/${item.id}`" class="d-flex align-center py-2 text-decoration-none">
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
                <div v-if="users?.total" class="d-flex flex-wrap align-center justify-space-between mt-4">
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
                <v-text-field
                    v-model="recipeSearch"
                    prepend-inner-icon="mdi-magnify"
                    label="Search recipes"
                    variant="outlined"
                    density="compact"
                    hide-details
                    class="mb-4"
                    style="max-width: 340px"
                />
                <v-data-table :headers="recipeHeaders" :items="recipes || []" :search="recipeSearch" :items-per-page="25" hover>
                    <template #item.average="{ item }">
                        <span v-if="item.average !== null" class="d-inline-flex align-center">
                            <v-icon color="warning" size="18" class="mr-1">mdi-star</v-icon>{{ item.average }}
                        </span>
                        <span v-else class="text-grey">Not rated</span>
                    </template>
                    <template #no-data>
                        {{ recipeSearch ? 'No recipe matches that search.' : 'No recipe has been viewed, liked or rated yet.' }}
                    </template>
                </v-data-table>
            </v-card-text>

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
                <p v-if="!feedback?.data.length" class="text-center text-grey py-8 mb-0">No feedback here yet.</p>
                <template v-for="item in feedback?.data || []" :key="item.id">
                    <div class="d-flex flex-wrap align-start ga-4 py-4">
                        <div style="flex: 1 1 320px; min-width: 0">
                            <div class="d-flex flex-wrap align-center ga-2 mb-2">
                                <v-chip size="small" color="primary" variant="tonal" class="text-capitalize">{{ item.category }}</v-chip>
                                <v-chip v-if="!item.reviewed_at" size="small" color="error" variant="tonal">New</v-chip>
                                <span class="text-caption text-grey">
                                    {{ formatDate(item.created_at) }}<template v-if="item.app_version">, version {{ item.app_version }}</template>
                                </span>
                            </div>
                            <p class="text-body-1 mb-2" style="white-space: pre-wrap; overflow-wrap: anywhere">{{ item.message }}</p>
                            <Link :href="`/admin/naija-kitchen/users/${item.user.id}`" class="text-body-2 text-primary text-decoration-none">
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
