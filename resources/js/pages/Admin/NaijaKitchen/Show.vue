<script setup lang="ts">
import PremiumCard from '@/components/NaijaKitchen/PremiumCard.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    kitchenUser: {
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
        premium_until: string | null;
    };
    subscriptions: InstanceType<typeof PremiumCard>['$props']['subscriptions'];
    invited: number;
    reactions: {
        id: number;
        recipe_title: string;
        liked: boolean;
        rating: number | null;
        updated_at: string;
    }[];
    feedback: {
        id: number;
        category: string;
        message: string;
        reviewed_at?: string | null;
        created_at: string;
    }[];
    events: {
        id: number;
        type: string;
        recipe_title?: string | null;
        occurred_at: string;
    }[];
}>();

const counts = computed(() => [
    { label: 'App opens', value: props.kitchenUser.opens_count },
    { label: 'Recipes viewed', value: props.kitchenUser.views_count },
    { label: 'Likes', value: props.kitchenUser.likes_count },
    { label: 'Ratings', value: props.kitchenUser.ratings_count },
    { label: 'Feedback', value: props.kitchenUser.feedback_count },
]);

const eventDetails: Record<string, { icon: string; text: string }> = {
    app_open: { icon: 'mdi-cellphone', text: 'Opened the app' },
    recipe_view: { icon: 'mdi-book-open-outline', text: 'Viewed' },
    week_planned: {
        icon: 'mdi-calendar-check-outline',
        text: 'Planned a week of meals',
    },
    list_created: { icon: 'mdi-cart-outline', text: 'Created a shopping list' },
    cook_search: {
        icon: 'mdi-fridge-outline',
        text: 'Looked for dishes from their stock',
    },
    recipe_cooked: { icon: 'mdi-pot-steam-outline', text: 'Cooked' },
};

const describe = (event: { type: string; recipe_title?: string | null }) =>
    [eventDetails[event.type]?.text ?? event.type, event.recipe_title].filter(Boolean).join(' ');

const formatDate = (value?: string | null) =>
    value
        ? new Date(value).toLocaleString('en-NG', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '-';
</script>

<template>
    <Head :title="`${kitchenUser.name} - Naija Kitchen`" />
    <AdminLayout :user="$page.props.auth.user">
        <Link href="/admin/naija-kitchen" class="d-inline-flex align-center text-body-2 text-decoration-none mb-4 text-primary">
            <v-icon size="18" class="mr-1">mdi-arrow-left</v-icon>Naija Kitchen
        </Link>

        <div class="d-flex align-center mb-6">
            <v-avatar size="56" color="primary" variant="tonal" class="mr-4">
                <v-img v-if="kitchenUser.avatar_url" :src="kitchenUser.avatar_url" :alt="kitchenUser.name" referrerpolicy="no-referrer" />
                <span v-else class="text-h6">{{ kitchenUser.name.charAt(0).toUpperCase() }}</span>
            </v-avatar>
            <div style="min-width: 0">
                <h1 class="text-h5 font-weight-bold mb-0">
                    {{ kitchenUser.name }}
                </h1>
                <p class="text-body-2 text-grey mb-0" style="overflow-wrap: anywhere">
                    {{ kitchenUser.email }}
                </p>
                <p class="text-caption text-grey mb-0">
                    Joined {{ formatDate(kitchenUser.created_at) }}. Last seen {{ formatDate(kitchenUser.last_seen_at)
                    }}<template v-if="kitchenUser.app_version"> on version {{ kitchenUser.app_version }}</template
                    >.
                </p>
            </div>
        </div>

        <v-row class="mb-2">
            <v-col v-for="count in counts" :key="count.label" cols="6" sm="4" lg>
                <v-card height="100%">
                    <v-card-text>
                        <p class="text-caption mb-0">{{ count.label }}</p>
                        <p class="text-h6 font-weight-bold mb-0">
                            {{ count.value }}
                        </p>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-row>
            <v-col cols="12" md="6">
                <v-card class="mb-6">
                    <v-card-title class="text-subtitle-1 font-weight-bold">Likes and ratings</v-card-title>
                    <v-card-text v-if="!reactions.length" class="text-grey">No likes or ratings yet.</v-card-text>
                    <v-list v-else density="compact">
                        <v-list-item
                            v-for="reaction in reactions"
                            :key="reaction.id"
                            :title="reaction.recipe_title"
                            :subtitle="formatDate(reaction.updated_at)"
                        >
                            <template #append>
                                <v-icon v-if="reaction.liked" color="error" size="20" aria-label="Liked">mdi-heart</v-icon>
                                <span v-if="reaction.rating" class="d-inline-flex align-center ml-3">
                                    <v-icon color="warning" size="20" class="mr-1">mdi-star</v-icon>{{ reaction.rating }}
                                </span>
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card>

                <v-card>
                    <v-card-title class="text-subtitle-1 font-weight-bold">Feedback</v-card-title>
                    <v-card-text v-if="!feedback.length" class="text-grey">No feedback yet.</v-card-text>
                    <v-card-text v-for="item in feedback" :key="item.id">
                        <div class="d-flex align-center ga-2 mb-1 flex-wrap">
                            <v-chip size="small" color="primary" variant="tonal" class="text-capitalize">{{ item.category }}</v-chip>
                            <v-chip v-if="!item.reviewed_at" size="small" color="error" variant="tonal">New</v-chip>
                            <span class="text-caption text-grey">{{ formatDate(item.created_at) }}</span>
                        </div>
                        <p class="text-body-2 mb-0" style="white-space: pre-wrap; overflow-wrap: anywhere">
                            {{ item.message }}
                        </p>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" md="6">
                <PremiumCard
                    :user-id="kitchenUser.id"
                    :name="kitchenUser.name"
                    :until="kitchenUser.premium_until"
                    :invited="invited"
                    :subscriptions="subscriptions"
                />
                <v-card>
                    <v-card-title class="text-subtitle-1 font-weight-bold">Recent activity</v-card-title>
                    <v-card-text v-if="!events.length" class="text-grey">No activity yet.</v-card-text>
                    <v-list v-else density="compact">
                        <v-list-item
                            v-for="event in events"
                            :key="event.id"
                            :prepend-icon="eventDetails[event.type]?.icon ?? 'mdi-circle-small'"
                            :title="describe(event)"
                            :subtitle="formatDate(event.occurred_at)"
                        />
                    </v-list>
                </v-card>
            </v-col>
        </v-row>
    </AdminLayout>
</template>
