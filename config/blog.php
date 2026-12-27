<?php

return [

    /*
    | Canonical address of each post. The same posts are syndicated to
    | ashlabtech.ng through the public blog API, so only one copy should
    | claim to be the original. {slug} is replaced with the post's slug.
    | Point this back at this site (e.g. https://verify.ashlabtech.ng/blog/{slug})
    | if this domain should be the one Google indexes instead.
    */
    'canonical_url' => env('BLOG_CANONICAL_URL', 'https://ashlabtech.ng/blog/{slug}/'),

    'canonical_index_url' => env('BLOG_CANONICAL_INDEX_URL', 'https://ashlabtech.ng/blog/'),

    /*
    | Public byline shown on every post, on this site and in the API.
    */
    'byline' => [
        'name' => env('BLOG_BYLINE_NAME', 'AshLab Tech Editorial Team'),
        'type' => 'Organization',
        'bio' => 'The AshLab Tech Editorial Team writes EaseVerifier\'s guides on Nigerian identity, banking and exam-result checks. '
            .'We build verification software and work with NIN, BVN, CAC and result-checking services every day. '
            .'Posts are checked against official sources, which are listed at the end of each post.',
        'url' => env('BLOG_BYLINE_URL', 'https://verify.ashlabtech.ng/editorial-policy'),
    ],

];
