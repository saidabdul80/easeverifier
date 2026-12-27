<script setup lang="ts">
import PublicTopNav from '@/components/PublicTopNav.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    byline: { name: string; bio: string; url: string };
}>();

const officialSites = [
    { name: 'National Identity Management Commission (NIMC)', url: 'https://nimc.gov.ng' },
    { name: 'Central Bank of Nigeria (CBN)', url: 'https://www.cbn.gov.ng' },
    { name: 'Nigeria Inter-Bank Settlement System (NIBSS)', url: 'https://nibss-plc.com.ng' },
    { name: 'Corporate Affairs Commission (CAC)', url: 'https://www.cac.gov.ng' },
    { name: 'West African Examinations Council (WAEC)', url: 'https://www.waecnigeria.org' },
    { name: 'National Examinations Council (NECO)', url: 'https://neco.gov.ng' },
    { name: 'Joint Admissions and Matriculation Board (JAMB)', url: 'https://jamb.gov.ng' },
    { name: 'Nigeria Data Protection Commission (NDPC)', url: 'https://ndpc.gov.ng' },
];
</script>

<template>
    <Head title="Editorial Policy | EaseVerifier Blog">
        <meta name="description" content="Who writes the EaseVerifier blog, how we research and fact-check posts, how we handle corrections, and our independence from government agencies." />
    </Head>
    <v-app>
        <PublicTopNav current="blog" />

        <v-main>
            <v-container class="py-10" style="max-width: 860px;">
                <h1 class="text-h3 font-weight-bold mb-2">Editorial policy</h1>
                <p class="text-body-2 text-grey mb-8">Last updated 27 December 2026</p>

                <section class="mb-8">
                    <h2 class="text-h5 font-weight-bold mb-3">Who writes our posts</h2>
                    <p class="mb-3">Posts on the EaseVerifier blog are written and reviewed by the <strong>{{ byline.name }}</strong>.</p>
                    <p>{{ byline.bio }}</p>
                </section>

                <section class="mb-8">
                    <h2 class="text-h5 font-weight-bold mb-3">How we research and fact-check</h2>
                    <ul class="pl-6">
                        <li class="mb-2">We check every code, fee, date and procedure against the official agency website or circular first, then against reputable Nigerian news outlets.</li>
                        <li class="mb-2">Each post lists its sources at the end, with links.</li>
                        <li class="mb-2">If we cannot confirm a detail, such as a USSD code or a fee, we either leave it out or say clearly that sources differ and tell you how to confirm it.</li>
                        <li class="mb-2">Reports of allegations, such as data breaches or investigations, are described as allegations until a regulator or court confirms them.</li>
                        <li class="mb-2">Posts may be drafted with the help of AI writing and research tools. A member of our team reviews and edits every post before it is published.</li>
                    </ul>
                </section>

                <section class="mb-8">
                    <h2 class="text-h5 font-weight-bold mb-3">Updates and corrections</h2>
                    <p class="mb-3">Rules on NIN, BVN, CAC and exam results change often. We review our guides when a new circular or announcement comes out, and we merge or retire old posts rather than leave outdated information online.</p>
                    <p>If you find an error, please tell us through our <Link href="/contact" class="text-primary">contact page</Link>. We correct confirmed errors promptly.</p>
                </section>

                <section class="mb-8">
                    <h2 class="text-h5 font-weight-bold mb-3">Independence</h2>
                    <p class="mb-3">EaseVerifier is a product of AshLab Technologies, an independent private company. We are <strong>not</strong> a government website, and we are not affiliated with, endorsed by, or acting for any of the agencies we write about. Our blog is never an "official portal" for any service.</p>
                    <p class="mb-3">Where a post mentions EaseVerifier's own verification services, it is because they are relevant to the topic. Our product never changes what a post says about official rules.</p>
                    <p>For registrations, payments and changes to your records, always use the official websites:</p>
                    <ul class="pl-6 mt-2">
                        <li v-for="site in officialSites" :key="site.url" class="mb-1">
                            <a :href="site.url" target="_blank" rel="noopener noreferrer" class="text-primary">{{ site.name }}</a>
                        </li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-h5 font-weight-bold mb-3">Not professional advice</h2>
                    <p>Our posts are general information. They are not legal, tax or financial advice. For decisions about your own case, speak to the relevant agency or a qualified professional.</p>
                </section>
            </v-container>
        </v-main>
    </v-app>
</template>
