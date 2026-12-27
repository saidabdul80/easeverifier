<script setup lang="ts">
import AdSenseInArticle from '@/components/AdSenseInArticle.vue';
import PublicTopNav from '@/components/PublicTopNav.vue';
import { Head, Link } from '@inertiajs/vue3';

interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt: string;
    content: string;
    category: string;
    featured_image: string | null;
    published_at: string;
    views: number;
    meta_title: string | null;
    meta_description: string | null;
    author: { id: number; name: string };
}

const props = defineProps<{
    post: Post;
    relatedPosts: Post[];
    byline: { name: string; bio: string; url: string };
}>();

const formatDate = (date: string) => new Date(date).toLocaleDateString('en-NG', { year: 'numeric', month: 'long', day: 'numeric' });

const getCategoryIcon = (category: string): string => {
    const icons: Record<string, string> = {
        'Education': 'mdi-school', 'Compliance': 'mdi-clipboard-check', 'Technical': 'mdi-api',
        'Security': 'mdi-shield-lock', 'News': 'mdi-newspaper', 'Updates': 'mdi-update',
        'Guides': 'mdi-book-open-page-variant',
    };
    return icons[category] || 'mdi-post';
};
</script>

<template>
    <Head :title="`${post.meta_title || post.title} | EaseVerifier Blog`">
        <meta name="google-adsense-account" content="ca-pub-5615909705062666" />
    </Head>
    <v-app>
        <PublicTopNav current="blog" />

        <v-main>
            <v-container class="py-8" style="max-width: 900px;">
                <Link href="/blog" class="text-decoration-none d-inline-flex align-center mb-6 text-primary">
                    <v-icon start>mdi-arrow-left</v-icon> Back to Blog
                </Link>

                <article>
                    <v-chip color="secondary" class="mb-4">{{ post.category }}</v-chip>
                    <h1 class="text-h3 font-weight-bold mb-4">{{ post.title }}</h1>
                    <div class="d-flex align-center text-grey mb-6">
                        <span>By <Link href="/editorial-policy" class="text-primary text-decoration-none">{{ byline.name }}</Link></span>
                        <v-divider vertical class="mx-3" />
                        <span>{{ formatDate(post.published_at) }}</span>
                        <v-divider vertical class="mx-3" />
                        <span><v-icon size="16">mdi-eye</v-icon> {{ post.views }} views</span>
                    </div>

                    <v-img v-if="post.featured_image" :src="post.featured_image" class="rounded-lg mb-8" max-height="400" cover />

                    <div class="blog-content text-body-1" v-html="post.content" />
                    <AdSenseInArticle />

                    <p class="text-body-2 text-grey mt-8 pt-4 author-line">
                        Written by {{ byline.name }}.
                        <Link href="/editorial-policy" class="text-grey">Editorial policy</Link>
                    </p>
                </article>

                <v-divider class="my-12" />

                <section v-if="relatedPosts.length">
                    <h2 class="text-h5 font-weight-bold mb-6">Related Posts</h2>
                    <v-row>
                        <v-col v-for="related in relatedPosts" :key="related.id" cols="12" md="4">
                            <Link :href="`/blog/${related.slug}`" class="text-decoration-none">
                                <v-card hover>
                                    <div v-if="related.featured_image" class="related-image" :style="{ backgroundImage: `url(${related.featured_image})` }" />
                                    <div v-else class="bg-primary-lighten-5 pa-6 text-center">
                                        <v-icon color="primary" size="36">{{ getCategoryIcon(related.category) }}</v-icon>
                                    </div>
                                    <v-card-text>
                                        <p class="font-weight-bold text-grey-darken-4 mb-1">{{ related.title }}</p>
                                        <p class="text-caption text-grey">{{ formatDate(related.published_at) }}</p>
                                    </v-card-text>
                                </v-card>
                            </Link>
                        </v-col>
                    </v-row>
                </section>
            </v-container>
        </v-main>
    </v-app>
</template>

<style scoped>
.blog-content { line-height: 1.8; }
.blog-content :deep(h2) { font-size: 1.5rem; font-weight: 600; margin: 2rem 0 1rem; }
.blog-content :deep(h3) { font-size: 1.25rem; font-weight: 600; margin: 1.5rem 0 0.75rem; }
.blog-content :deep(p) { margin-bottom: 1rem; }
.blog-content :deep(ul), .blog-content :deep(ol) { margin: 1rem 0; padding-left: 1.5rem; }
.blog-content :deep(li) { margin-bottom: 0.5rem; }
.blog-content :deep(code) { background: #f5f5f5; padding: 2px 6px; border-radius: 4px; }
.blog-content :deep(pre) { background: #1e1e1e; color: #fff; padding: 1rem; border-radius: 8px; overflow-x: auto; margin: 1rem 0; }
.blog-content :deep(figure) { margin: 1.75rem 0; }
.blog-content :deep(img) { display: block; max-width: 100%; height: auto; border-radius: 12px; }
.blog-content :deep(figcaption) { margin-top: 0.5rem; font-size: 0.8rem; color: #6b7280; }
.author-line { border-top: 1px solid rgba(0, 0, 0, 0.08); }
.blog-content :deep(.blog-notice) { margin-top: 2.5rem; padding: 1.25rem 1.5rem; border-left: 4px solid #1b5e20; background: #f1f8f2; border-radius: 8px; font-size: 0.95rem; }
.blog-content :deep(.blog-notice h2) { font-size: 1.15rem; margin-top: 0; }
.blog-content :deep(figcaption a) { color: inherit; }
.blog-content :deep(table) { width: 100%; border-collapse: collapse; margin: 1.25rem 0; font-size: 0.95rem; display: block; overflow-x: auto; }
.blog-content :deep(th), .blog-content :deep(td) { border: 1px solid #e5e7eb; padding: 0.6rem 0.75rem; text-align: left; vertical-align: top; }
.blog-content :deep(th) { background: #f3f8f4; font-weight: 600; }
.related-image { height: 120px; background-size: cover; background-position: center; }
</style>
