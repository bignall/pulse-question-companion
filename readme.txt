=== Pulse Question Companion ===
Contributors: bignall
Tags: questions, tips, feed, cards
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.1
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows the latest questions or tips from your Pulse Question sites on this site, fetched once a day and kept locally.

== Description ==

Connect the Pulse Question sites you run, each with a key it made for this site. Their latest questions (or tips) are fetched once a day and kept here. Show them with the Pulse Question feed block or the [pulse_question_feed] shortcode, as cards that link to each question on its own site. Or loop over them in your own design with a page builder: each is also a hidden pqc_question post.

== Changelog ==

= 0.2.0 =
* Each kept question is also a hidden pqc_question post, with its categories as pqc_topic topics, so page builders such as Etch can loop over them in your own design. They have no pages of their own. Questions already kept become posts when you update.

= 0.1.0 =
* First release. Connect Pulse Question sites (0.12.0 or later) with a key and sync once a day or on demand. Show their latest questions as cards with the Pulse Question feed block or the [pulse_question_feed] shortcode. Filter by site or category, and choose images, short text and new-tab links.
