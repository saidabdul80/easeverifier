# EaseVerifier Blog API

Read-only access to published EaseVerifier blog posts.

- **Base URL:** `https://verify.ashlabtech.ng/api/v1/blog`
- **Authentication:** none
- **Format:** JSON
- **Rate limit:** 60 requests per minute per IP. Going over returns `429 Too Many Requests`; wait for the number of seconds in the `Retry-After` header before trying again.
- **Caching:** responses may be cached for up to 5 minutes (`Cache-Control: public, max-age=300`).

Only published posts are returned. Drafts and posts scheduled for a later date are never visible.

---

## List posts

```
GET /posts
```

| Parameter  | Type    | Description |
|------------|---------|-------------|
| `category` | string  | Only posts in this category, e.g. `Guides`. See [List categories](#list-categories). |
| `tag`      | string  | Only posts with this tag, e.g. `nin`. |
| `search`   | string  | Matches words in the title or excerpt. Max 100 characters. |
| `sort`     | string  | `latest` (default, newest first) or `popular` (most viewed first). |
| `per_page` | integer | Posts per page, 1–50. Default 10. |
| `page`     | integer | Page number. Default 1. |

Every parameter is optional.

**Example**

```bash
curl "https://verify.ashlabtech.ng/api/v1/blog/posts?category=Guides&per_page=2"
```

```json
{
  "data": [
    {
      "id": 12,
      "title": "How to verify a NIN",
      "slug": "how-to-verify-a-nin",
      "excerpt": "A step-by-step guide to NIN verification.",
      "featured_image": "https://example.com/images/nin.jpg",
      "category": "Guides",
      "tags": ["nin", "kyc"],
      "author": { "name": "Ease Team" },
      "reading_time_minutes": 4,
      "views": 1280,
      "meta_title": "How to verify a NIN",
      "meta_description": "A step-by-step guide to NIN verification.",
      "url": "https://verify.ashlabtech.ng/blog/how-to-verify-a-nin",
      "published_at": "2026-12-20T09:00:00+00:00",
      "updated_at": "2026-12-21T14:30:00+00:00"
    }
  ],
  "links": {
    "first": "https://verify.ashlabtech.ng/api/v1/blog/posts?category=Guides&per_page=2&page=1",
    "last": "https://verify.ashlabtech.ng/api/v1/blog/posts?category=Guides&per_page=2&page=3",
    "prev": null,
    "next": "https://verify.ashlabtech.ng/api/v1/blog/posts?category=Guides&per_page=2&page=2"
  },
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 2,
    "total": 6
  }
}
```

The list leaves out the full post body (`content`) to keep responses small. Fetch a single post to get it. To get every page, follow `links.next` until it is `null`.

---

## Get one post

```
GET /posts/{slug}
```

`slug` is the `slug` value from the list.

```bash
curl "https://verify.ashlabtech.ng/api/v1/blog/posts/how-to-verify-a-nin"
```

The post is returned under `data`, with the same fields as in the list plus `content`, the full post body as HTML:

```json
{
  "data": {
    "id": 12,
    "title": "How to verify a NIN",
    "slug": "how-to-verify-a-nin",
    "content": "<p>Full post body as HTML…</p>",
    "...": "other fields as in the list"
  }
}
```

If the post doesn't exist or isn't published, you get `404`:

```json
{ "message": "Blog post not found." }
```

---

## List categories

```
GET /categories
```

```bash
curl "https://verify.ashlabtech.ng/api/v1/blog/categories"
```

```json
{
  "data": [
    { "name": "Education", "posts": 4 },
    { "name": "Compliance", "posts": 2 },
    { "name": "Technical", "posts": 0 },
    { "name": "Security", "posts": 3 },
    { "name": "News", "posts": 1 },
    { "name": "Updates", "posts": 0 },
    { "name": "Guides", "posts": 6 }
  ]
}
```

`posts` counts published posts only.

---

## Fields

| Field | Type | Notes |
|-------|------|-------|
| `id` | integer | |
| `title` | string | |
| `slug` | string | Unique; use it to fetch the post. |
| `excerpt` | string or null | Short summary. |
| `content` | string | Full HTML body. Single-post endpoint only. |
| `featured_image` | string or null | Full image URL. |
| `category` | string | |
| `tags` | array of strings | Empty array if none. |
| `author.name` | string or null | |
| `reading_time_minutes` | integer | Estimate, at least 1. |
| `views` | integer | Views on the EaseVerifier website. API requests don't count. |
| `meta_title`, `meta_description` | string or null | SEO text. |
| `url` | string | The post's page on the EaseVerifier website. |
| `published_at`, `updated_at` | string | ISO 8601 date and time, in UTC. |

## Errors

| Status | Meaning |
|--------|---------|
| `404` | Post not found or not published. |
| `422` | Invalid parameter, e.g. `per_page=500`. The response lists the problems under `errors`. |
| `429` | Rate limit exceeded. Wait for the number of seconds in the `Retry-After` header. |

## Using the content

- **Sanitise HTML:** `content` is HTML. Sanitise it before inserting it into your page.
- **Link back:** please link to the original post using `url`.
