# Pulse Question Companion

Shows the latest questions or tips from your [Pulse Question](https://github.com/bignall/pulse-question) sites on a site that doesn't run Pulse Question. For example, tipworld.org can show tips from the sites it's associated with.

It fetches each site's questions once a day and keeps a copy, so your pages never wait on the other sites.

## Set it up

1. On each Pulse Question site (0.12.0 or later), go to **Questions → Settings → Sharing**. Make a key for this site and copy it.
2. On this site, go to **Settings → Pulse Question sites → Sites**. Add the site's address and the key, then save. It syncs straight away, and then once a day.
3. Add the **Pulse Question feed** block to a page, or use the shortcode.

Each site shows when it last synced and how many questions are kept. Use **Sync now** to fetch straight away. Disconnecting a site removes its questions from this site.

## Showing them

Questions show as cards, newest asked first, from all connected sites. Each card has:

- the image
- the source site's label and name
- the question
- its short text

The whole card links to the question on its own site. A card says "Read more" when there's more to read there, and "Answer it" otherwise.

The block's settings and the shortcode's attributes are the same:

| Shortcode | Block setting | Default |
|---|---|---|
| `count="6"` | How many (1–50) | 6 |
| `site="example.com"` | From (one site) | all sites |
| `category="food"` | Category (its slug) | any |
| `images="no"` | Show images | yes |
| `text="no"` | Show the short text | yes |
| `new_tab="yes"` | Open links in a new tab | no |

```
[pulse_question_feed count="6"]
```

The cards take their colour from `--pqc-accent`. By default that's Automatic.css's `--primary`, or else the theme's primary colour. To change it, set `.pqc-cards { --pqc-accent: … }`.

### In your own design (Etch, Bricks, Query Loop)

Each kept question is also a hidden post of type `pqc_question`, so a page builder can loop over them in your own layout. They have no pages of their own and stay out of search, sitemaps and the admin menu. Loop with a query like `post_type: pqc_question`, newest first (the default order).

| Field | What it holds |
|---|---|
| Title | The question |
| Date | The day it was asked |
| Excerpt | Its short text |
| Content | Its full text (HTML) |
| Permalink | The question on its own site |
| Topics (`pqc_topic`) | Its categories. A topic's link is its category page on the site it came from (Pulse Question 0.12.3 or later), else empty. |
| `pqc_more` | `1` when the full text is longer than the short text |
| `pqc_answers` | Its number of answers |
| `pqc_image`, `pqc_thumb` | Its image, large and card-sized (empty without one) |
| `pqc_image_width`, `pqc_image_height`, `pqc_image_alt` | The large image's size and alt text |
| `pqc_site_name`, `pqc_site_url`, `pqc_site_label` | The site it came from |
| `pqc_url` | The question on its own site (same as the permalink) |

In Etch, for example, a loop of `{"post_type": "pqc_question", "posts_per_page": 4}` gives `{q.title}`, `{q.excerpt}`, `{q.permalink.full}`, `{q.meta.pqc_image}` and a nested loop over `q.pqc_topic` for the topics. To list every topic, loop over the `pqc_topic` terms.

Each daily sync adds new questions, updates changed ones and removes ones that have left the feed. Disconnecting a site removes its posts.

## Support and registration

The settings screen has a support box with optional free registration, shared with RB Creative Solutions' other plugins (registering in one counts for all of them on that site). Registrations go to `https://rbcreativesolutions.net/wp-json/rb-registrations/v1/register` only when the form is submitted. Hide the box with its "Hide this" link, or the `pqc_show_support_box` filter.

## What's kept

What's kept for each site:

- **Questions:** each site's latest 30 asked questions, as Pulse Question shares them. Each one has its title, link, short text, full text, image address, categories, the day it was asked and its number of answers. They're stored in the option `pqc_items_{connection id}`, and as `pqc_question` posts with `pqc_topic` topics.
- **Images:** shown from the other site, not copied.
- **Connections:** in `pqc_share`, with their last sync in `pqc_share_status`.

Uninstalling removes all of it.

## Build

```bash
composer install     # also prefixes WP Foundation and WP Site Sync with Strauss
composer test
composer lint
bin/build-zip.sh     # dist/pulse-question-companion-<version>.zip
```

Built on [WP Foundation](https://github.com/bignall/wp-foundation) and [WP Site Sync](https://github.com/bignall/wp-site-sync).
