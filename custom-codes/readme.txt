=== CodeKit - Custom Codes Editor ===
Contributors: bilaltas, atakanoz
Tags: code snippets, custom css, custom js, header footer, php snippets
Requires at least: 4.9.8
Donate link: https://www.codekitwp.com/
Requires PHP: 7.0
Tested up to: 7.2
Stable tag: 3.0.2
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.txt

File-based custom CSS, SCSS, JavaScript, HTML & PHP code snippets editor with responsive breakpoints, Safe Mode, and AI assistant.

== Description ==
**A developer-grade WordPress custom code editor & snippet manager — built with clean native files instead of fragile `eval()`.** Write and organize **CSS, SCSS, JavaScript, HTML & PHP** right inside WordPress, with **PHP Pre-Save Syntax Validation & Automatic Crash Guard**, responsive breakpoint tabs, and an embedded **90-Template Snippet Library** (15 Free + 75 PRO).

Upgrade to **CodeKit PRO** to unlock **AI Code Assistant** (Google Gemini & OpenAI with 1-click "Fix with AI"), **Shortcodes & WooCommerce Auto-Insert**, **Smart Conditional Logic**, **Code Revisions & Side-by-Side Diffs**, **Portable JSON Export/Import**, and **4 extra preprocessors** (LESS, Stylus, CoffeeScript, PUG) — backed by a **7-day free trial (no card required)** and **One-Time Lifetime plans**.

= Why Developers & Site Owners Choose CodeKit =
CodeKit brings an integrated IDE directly into WordPress while storing compiled assets safely via the WordPress Filesystem API:

* **Generate, fix, and optimize** snippets inline with AI (PRO)
* Add **Google Analytics (GA4)**, **Meta Pixel**, or **Google Tag Manager** cleanly to `<head>` / `<body>`
* Customize global or page-specific **CSS / SCSS** styles across desktop, tablet, and mobile breakpoints
* Embed reusable **HTML blocks**, structured **JSON-LD SEO schema**, or interactive **JavaScript**
* Run custom **PHP functions** safely without touching your theme's `functions.php` — protected by pre-save syntax checks and Crash Guard
* Start fast from **90 tested templates** or deploy instant fixes with zero page reloads

= Supported Languages & Responsive Breakpoints =
Write and compile **9 languages & preprocessors** in one unified editor:

* **Free:** CSS, SCSS (with source maps), JavaScript, HTML, PHP
* **PRO:** LESS, Stylus, CoffeeScript, PUG
* **Device Breakpoint Tabs (CSS/SCSS/LESS/Stylus):** Author responsive styles visually for **Desktop**, **Tablet Landscape**, **Tablet Portrait**, **Mobile Landscape**, **Mobile Portrait**, and **Retina Displays** — with customizable media queries and Desktop-First / Mobile-First output order.
* **Flexible Hook Locations:** Output code across **Frontend**, **Admin Area** (role-filtered), **Login Screen**, **Everywhere**, or **Nowhere** (`<head>`, after `<body>`, or before `</body>`).

= Free Features =
* **IDE-Grade CodeMirror Editor:** Syntax highlighting, **Editor Code Folding**, **Smart Autocomplete Hints** (CSS, SCSS, JS, HTML & ~120 WordPress/WooCommerce/PHP APIs), Auto-Closing Tags, and **Emmet** abbreviations (`Tab`)
* **Fast Saving & Asset Pipeline:** **Instant Save** (AJAX save without page reload), `Cmd/Ctrl + S` keyboard shortcut, optional save chime, and cache-proof versioned files
* **Editor Customization:** 5 editor themes (Dark, Light, Monokai, MDN, Neo), adjustable font size & tab/space indentation, Full-Screen mode, and compiled Output Preview
* **PHP Pre-Save Syntax Check & Automatic Crash Guard:** Validates PHP syntax before writing to disk and automatically pauses fatal runtime snippets as drafts instead of crashing your site — plus instant `?codes_safemode` recovery
* **Embedded Snippet Library:** **15 ready-to-use Free starter templates** (GA4, Meta Pixel, Hide Admin Bar, Safe SVG Uploads, Disable XML-RPC, Smooth Scroll, Clean Login UI, and more)

= CodeKit PRO Features =
* **AI Code Generation, Fix & Optimization:** Native Google Gemini (`gemini-flash-latest`) & OpenAI (`gpt-5-mini`) support with your own API keys — including 1-click **"Fix with AI"** directly on error banners
* **Shortcodes & WooCommerce Auto-Insert:** Embed snippets anywhere with `[codekit id="..."]` or auto-insert inside post content, excerpts, after Nth paragraph, and across **9 WooCommerce Product, Cart, Checkout & Thank-You hooks**
* **Smart Conditional Logic Builder:** Visual `AND` / `OR` targeting rules for URL paths/Regex, login status, user roles, mobile vs. desktop, date schedules, and WooCommerce states
* **Code Revisions & Side-by-Side Diffs:** Automatic history (up to **20 snapshots** per snippet) with line-by-line comparison and 1-click safe restore
* **Portable JSON Export & Import:** Migrate snippets, locations, and conditional rules between staging and client sites with zero external cloud lock-in
* **75+ Ready-to-Use PRO Snippet Templates:** Curated WooCommerce conversion boosters, JSON-LD SEO schema, performance tuning, security hardening, and modern CSS/JS patterns
* **Scalable AJAX Locations, Includes & Code Groups:** Target specific Pages, Posts, Post Types, Terms, Taxonomies, or Templates; combine snippets or external CDN libraries via Includes; organize with Code Groups
* **Extra Preprocessors & Priority Support:** Unlock LESS, Stylus, CoffeeScript, and PUG compilation plus priority email support at `support@codekitwp.com`

= Try CodeKit PRO Risk-Free =
Start your **7-day free trial (no credit card required)** directly inside WordPress under *Codes -> Upgrade*, or explore **Annual & One-Time Lifetime plans** (all covered by a **7-day money-back guarantee**) at [codekitwp.com/pricing](https://www.codekitwp.com/pricing/).

== Installation ==
1. In your WordPress admin dashboard, go to **Plugins -> Add New**, search for **CodeKit - Custom Codes Editor**, click **Install Now**, and then **Activate**.
2. Open **Codes** in your WordPress admin sidebar to create your first custom code snippet or browse ready-to-use templates under **Codes -> Snippet Library**.

*Manual ZIP installation:* Download `custom-codes.zip`, go to **Plugins -> Add New -> Upload Plugin**, select the `.zip` file, click **Install Now**, and click **Activate Plugin**.

== Frequently Asked Questions ==

= Can I change a snippet's language after writing code in another language? =
Yes. Switching languages preserves your previously saved editor files so you can switch back anytime without losing work.

= How can I inspect the compiled CSS or minified output? =
Click **Show Output** on the bottom-right toolbar of the IDE to view the compiled output file live.

= How do I view keyboard shortcuts inside the editor? =
Hover over the **?** icon in the top-right corner of the CodeKit editor toolbar.

= Will my custom code files be deleted if I uninstall the plugin? =
No — CodeKit preserves your custom code directory (`wp-content/custom_codes/`) by default unless you disable **"Store custom CSS/JS after uninstall"** in **Codes -> Settings -> Plugin**.

= A red cross appears when I try to save. What should I do? =
Hover over the red cross icon on the top toolbar to read the exact syntax or compile error message. PRO users can also click **Fix with AI** next to the icon to resolve the error automatically.

= What happens if a PHP snippet has a syntax or runtime fatal error? =
CodeKit validates PHP syntax *before* saving (`token_get_all`), blocking malformed code before it hits disk. For runtime fatals, **Automatic Crash Guard** catches errors and automatically pauses the broken snippet as a draft so you aren't locked out. You can also append `?codes_safemode` to any frontend or `/wp-admin/` URL to temporarily bypass all CodeKit snippets.

= Can I export my snippets to move them to another WordPress site? =
Yes. CodeKit PRO includes **Portable JSON Export & Import** (under **Codes -> Settings -> Import / Export** and All Codes bulk actions) to back up and migrate snippets, locations, and conditional rules cleanly.

= Can I try CodeKit PRO before buying? =
Yes! Activate a **7-day free trial (no credit card required)** inside WordPress under **Codes -> Upgrade**, or grab an Annual or One-Time Lifetime license backed by our **7-day money-back guarantee** at [codekitwp.com/pricing](https://www.codekitwp.com/pricing/).

= Where can I get support? =
Free users can open a topic anytime on our WordPress.org support forum. CodeKit PRO customers and pre-sale inquiries receive priority email support at `support@codekitwp.com`.

== Screenshots ==
1. All Codes overview showing snippet languages, target locations, clickable shortcodes, conditional indicators, and Browse 90 Templates
2. Integrated IDE with responsive SCSS breakpoint tabs, code folding, smart autocomplete hints, Snippet Library shortcut, and Ask AI
3. Smart Conditional Logic AND/OR rule builder for URLs, roles, devices, dates, and WooCommerce states
4. Shortcode and WooCommerce Auto-Insert placement sidebar alongside the PHP editor with Crash Guard protection
5. Automatic Code Revisions table with side-by-side line-by-line diff viewer and 1-click safe restore
6. Embedded 90-Template Snippet Library (15 Free Starter + 75 PRO WooCommerce, SEO, Performance & Security templates)
7. AI Code Assistant modal powered by Google Gemini and OpenAI
8. Modern CodeKit Settings & Portable JSON Export/Import screen

== Changelog ==
= 3.0.2 (2026-12-18 11:26 EET) =
* Fixed duplicate trial promotion admin notice caused by Freemius SDK's built-in global notice stacking above CodeKit's own scoped notice
* Suppressed Freemius SDK global trial and affiliate promo banners (and the `(1)` sidebar counter badge) while preserving in-plugin trial and upgrade flows
* Automatically cleared previously stored Freemius promotional sticky notices when updating from earlier versions

= 3.0.1 (2026-12-16 21:52 EET) =
* Redesigned the Settings -> PRO Version tab with a cleaner hero banner, 2-column feature cards, 2x Retina screenshots, and interactive lightbox previews
* Added Freemius license state detection in Settings -> PRO Version to tailor upgrade, renewal, and lifetime-switch CTAs for expired, cancelled, and trial states
* Upgraded Gemini live model probing (deprecated filtering, fallback handling, transient quota handling) and added a Refresh Models button inside the Ask AI modal
* Prevented already-selected Pages, Posts, and Terms from appearing again inside AJAX Location picker dropdowns
* Fixed editor toolbar responsiveness: collapsed the Snippet Library label below 1330px alongside breakpoint tabs, prevented bottom bar overlaps/truncation on narrower widths, and eliminated horizontal scroll from the hidden shortcuts tooltip
* Fixed Settings PRO "New" badge alignment and select arrow spacing across editor toolbars

= 3.0.0 (2026-12-15 22:41 EET) =
* Moved Editor Code Folding, Smart Autocomplete Hints (CSS/SCSS, JS, HTML & WordPress PHP), and Auto-Closing Tags to Free so every user gets an IDE-grade editor out of the box
* Upgraded AI assistant defaults (`gemini-flash-latest`, `gpt-5-mini`), reasoning/GPT-5+ model compatibility, newest-first model sorting, and added Refresh Models buttons in Settings -> AI
* Polished Settings usability (`Instant Save`, contextual help tooltips, prefilled diagnostic Priority Support links), Smart Conditional Logic cards, Includes table column widths, and Code Groups responsive headers
* Added PHP pre-save syntax validation (`token_get_all`) and automatic `Throwable` / shutdown crash guard that safely pauses broken PHP snippets as drafts instead of crashing sites
* Added inline "Fix with AI" action next to editor error indicators and runtime crash banners
* Added Curated Snippet Library (*Codes -> Snippet Library*) with 90 ready-to-use templates (15 Free starter + 75 PRO across WooCommerce, SEO/Schema, Performance, Security, CSS/SCSS & JS)
* Added PRO Shortcode (`[codekit id="123"]`) and Auto-Insert placement for post content, after Nth paragraph, excerpts, and 9 WooCommerce Product/Cart/Checkout/Thank-You hooks
* Added PRO Smart Conditional Logic AND/OR rule builder (URL, Login State, User Role, Device, Date Schedule, WooCommerce state) and scalable AJAX Page/Post/Term location pickers
* Added PRO Code Revisions (up to 20 snapshots per snippet with side-by-side diff and 1-click restore) and portable JSON Export/Import in Settings and bulk actions

= 2.6.0 (2026-12-15 22:13 EET) =
* Added 7-day no-card Free Trial support for CodeKit PRO via Freemius
* Scoped plugin notices strictly to CodeKit admin screens (removing global dashboard clutter)
* Added safe PRO license enforcement in the admin editor & AI assistant while keeping published live frontend/admin/login code outputs uninterrupted
* Fixed HTML Pro location output missing `wp_footer` hook
* Fixed in-plugin pricing page layout so all three license tiers render cleanly without clipping
* Updated PRO support link (`support@codekitwp.com`), settings copy, and WordPress.org documentation

= 2.5.4 (2026-12-15 14:42 EET) =
* Tested up to WordPress 7.2 and PHP 8.6
* jQuery 4 / jQuery Migrate 3.6 compatibility: removed deprecated jQuery.parseJSON, event shorthands and document.ready usage
* Added WordPress 7.2+ inline outline SVG icon for admin menu and admin bar (retaining the legacy filled icon on older WordPress versions)
* Upgrade routine now runs on init to avoid early translation loading notices
* Fixed duplicated code files when the post ID appears in the file path (multisite)
* Plugin Check fixes: missing text domains and prefixed globals

= 2.5.3 (2026-10-12 15:20 EET) =
* Updated Freemius SDK to the latest version

= 2.5.2 (2026-03-05 16:23 EET) =
* Bug fix related to user localization preference
* Unused assets removed and old icon updated

= 2.5.1 (2026-02-12 15:27 EET) =
* Added: AI modal preview
* Minor fixes and optimizations

= 2.5.0 (2026-02-09 15:44 EET) =
* Added: AI features for code generation, fix & optimization
* Updated: VueJS updated to 2.7.16
* Tested on WordPress 7.0-alpha
* General improvements, optimizations, and bug fixes
* Vendor packages updated

= 2.3.93 (2025-12-16 18:23 EET) =
* Fixed: Attachment post type was not added to the locations list
* Freemius SDK updated
* Tested on WordPress 6.9

= 2.3.92 (2025-08-30 21:30 EET) =
* DOING_AJAX check removed on PHP code releaser to be able to add hooks for AJAX requests (Thanks to @yoancutillas)
* Unused variable call removed from the code releaser and added the missing one (Thanks to @yoancutillas)
* Freemius SDK updated
* Tested on WordPress 6.8

= 2.3.91 (2025-03-24 22:35 EET) =
* PHP support for < 8.x on SCSS compilation

= 2.3.9 (2025-02-21 05:58 EET) =
* Minor fixes
* Vendor packages updated
* Tested on WordPress 6.7

= 2.3.8 (2024-05-06 18:17 EET) =
* Minor fixes
* Vendor packages updated
* Tested on WordPress 6.5

= 2.3.7 (2023-12-25 19:21 EET) =
* Minor fixes
* Vendor packages updated
* Tested on WordPress 6.4

= 2.3.6 (2023-07-08 02:07 EET) =
* Freemius SDK updated

= 2.3.5 (2023-02-25 16:32 EET) =
* Unsaved warning quick fix

= 2.3.4 (2023-02-25 15:42 EET) =
* Tested on WordPress 6.2
* Custom login URLs detection improvements

= 2.3.3 (2023-02-14 20:54 EET) =
* Freemius SDK updated to 2.5.3
* Login Screen location is now supporting custom login URLs

= 2.3.2 (2022-11-08 21:58 EET) =
* Codes directory has been updated on multisite to prevent conflicts
* Old codes in common folder will be moved automatically after the update

= 2.3.1 (2022-11-05 03:44 EET) =
* Freemius SDK updated to 2.4.5
* Tested on WordPress 6.1
* Description field added
* Codes are now duplicateable
* Bug fix related to WooCommerce Addons page issue
* Bug fix related to saving draft codes

= 2.3 (2022-03-07 00:23 EET) =
* Freemius SDK updated to 2.4.3
* Tested on WordPress 6.0

= 2.2.9 (2021-09-25 23:24 EET) =
* Spacing added to end of the editor
* Yarn package manager is now being used for dev
* Tested on WordPress 5.9

= 2.2.8 (2021-06-28 01:20 EET) =
* VueJS and CodeMirror updates
* Bug fixes related to double curly braces in editor
* PHP editor description placeholder updated
* Tested on WordPress 5.8

= 2.2.7 (2021-05-23 18:04 EET) =
* UI fixes
* Tested on WordPress 5.7.2
* Language updates
* Introduction website released (www.codekitwp.com)

= 2.2.6 (2021-04-22 03:22 EET) =
* Bug fixes

= 2.2.5 (2021-04-22 02:58 EET) =
* WP Filesystem API configuration error catching

= 2.2.4 (2021-04-19 23:16 EET) =
* Fix: Disable the not working PRO languages on language switch for free users
* Tested on WordPress 5.7.1
* Default output order is now "Desktop First"
* Some translation updates

= 2.2.3 (2021-02-25 15:16 EET) =
* Show current media query around the style editors
* Minor fixes

= 2.2.2 (2021-02-14 16:24 EET) =
* SCSS sourcemaps are now available
* Minor fixes

= 2.2.1 (2021-02-07 15:02 EET) =
* Bug fix related to the includes metabox

= 2.2.0 (2021-02-06 20:00 EET) =
* Breakpoints usage switch
* Stability improvements
* CodeKit PRO is now available!

= 2.1.91 (2021-01-30 11:35 EET) =
* Hide Codes in nav menus
* Custom Code title reflected to the page title
* Use the WP default update-post nonce
* Bug fixes and stability updates

= 2.1.9 (2021-01-19 17:27 EET) =
* Various bug fixes, security updates, and optimizations
* Better error handling
* PHP Safe Mode with "?codes_safemode" query string
* "New Code" link on admin bar
* New shortcuts

= 2.1.8 (2020-12-19 00:06 EET) =
* Bug fixes
* Version update on SCSS compiler
* Expanded SCSS outputs

= 2.1.7 (2020-12-14 21:25 EET) =
* Bug fixes
* Nowhere location icon on admin columns

= 2.1.6 (2020-12-13 23:23 EET) =
* Bug fixes
* Nowhere location for includeable codes

= 2.1.5 (2020-12-09 16:26 EET) =
* Tested on WordPress 5.6
* Code title text on full screen
* Minor fixes

= 2.1.4 (2020-12-08 12:16 EET) =
* Minor bug fixes

= 2.1.3 (2020-12-07 16:10 EET) =
* Allow BRs on setting descriptions

= 2.1.2 (2020-12-07 15:28 EET) =
* Bug that prevents saving admin roles has been fixed
* Bug fixes related to WordPress 5.4.x default option issue

= 2.1.1 (2020-12-07 12:57 EET) =
* Quick fix

= 2.1.0 (2020-12-07 08:44 EET) =
* Minor bug fixes
* WP Filesystem API is now being used
* WPCS Coding standards applied to all the files
* More security updates
* Performance improvements

= 2.0.9 (2020-12-02 17:08 EET) =
* Bug fix related to the code orders

= 2.0.8 (2020-11-30 17:41 EET) =
* Minor fixes
* New Style Setting: Initial Editor Tab
* Translation updates

= 2.0.7 (2020-11-25 17:59 EET) =
* Bug fix that prevents plugin to be removed

= 2.0.6 (2020-11-22 16:27 EET) =
* Editor and output file names in Location metabox
* Click to Copy file names
* Code Order moved into the Location metabox

= 2.0.5 (2020-11-22 13:25 EET) =
* Tidy codes in current editor with "Command/Ctrl + 8"
* 100% Turkish translations

= 2.0.4 (2020-11-21 20:15 EET) =
* Fixes the wrong permission notifications on Windows servers

= 2.0.3 (2020-11-20 15:50 EET) =
* Different icon for global style editors
* Import old mixins as a new custom code
* Minor improvements

= 2.0.2 (2020-11-17 17:24 EET) =
* Overlaying codes on the shortcuts box has been fixed
* Emmet abbreviations previews disabled, not to confuse with autocomplete

= 2.0.1 (2020-11-16 21:04 EET) =
* Fixed issue that prevents opening CSS outputs
* Fixed the insecure content error message in some cases

= 2.0.0 (2020-11-12 19:02 EET) =
* Major performance and security improvements
* New IDE UI & UX
* New settings page, with more settings
* Emmet code hints on editor
* Ability to add custom JS into the head tag, or after the opening body tag, or just before closing body tag
* Ability to add custom HTML into the head tag, or after the opening body tag, or just before closing body tag
* Ability to add custom PHP for frontend as well
* Ability to add multiple custom codes on different locations (Frontend, or Backend, or Login Page, or Everywhere)
* Ability to add backend custom codes for all roles (If not specified)
* Ability to disable any custom code
* Ability to order the codes added
* Translations are now available

= 1.0.2 (2019-11-7 12:02 EET) =
* Tested on Wordpress 5.3

= 1.0.1 (2018-11-16 16:49 EET) =
* AutoPrefixer feature disabled for now..

= 1.0.0 (2018-11-16 14:53 EET) =
* Tested on Wordpress 5.0
* AutoPrefixer feature added!
* SASS updated
* CodeMirror updated
* Some optimizations has been made
* Minor bug fixes

= 0.3.7 (2018-08-31 15:15 EET) =
* Tested on Wordpress 4.9.8
* Open source license type changed
* Plugin URL updated

= 0.3.6 (2018-04-17 17:51 EET) =
* Tested on Wordpress 4.9.5

= 0.3.5 (2018-01-05 19:16 EET) =
* Bug fix related to empty desktop sass file template.

= 0.3.4 (2017-08-10 14:04 EET) =
* A small bug fix related to CSS output editor's read-only state after saving.

= 0.3.3 (2017-08-03 18:53 EET) =
* Old version plugin settings, roles, capabilities changes (Bug fix).

= 0.3.2 (2017-08-03 18:12 EET) =
* Old version plugin settings, roles, capabilities changes.
* Small corrections.

= 0.3.1 (2017-07-07 15:51 EET) =
* Prefix added to enquee IDs.

= 0.3.0 (2017-06-09 13:36 EET) =
* Plugin moved to the Wordpress.org plugin repository

= 0.2.2 (2017-06-02 11:40 EET) =
* Removed slashes from the readme file

= 0.2.1 (2017-06-02 03:32 EET) =
* Readme files corrections

= 0.2.0 (2017-05-08 17:40 EET) =
* Moved to Github

= 0.1.9 (2017-05-08 17:14 EET) =
* Version count added
* Bug fixes

= 0.1.8 (2017-01-24 21:07 EET) =
* Some optimizations

= 0.1.7 (2017-01-24 14:19 EET) =
* Fatal Error catcher is removed
* Plugin Update Checker updated

= 0.1.6 (2016-09-24 12:32 EET) =
* Bug fixes

= 0.1.5 (2016-09-08 15:05 EET) =
* Enabled error reporting for the admin_functions.php

= 0.1.4 (2016-09-08 12:57 EET) =
* Bug fixes
* Tested on Wordpress 4.6.1

= 0.1.3 (2016-09-06 13:21 EET) =
* Bug on Google Chrome Stable 53.0.2785.89 fixed

= 0.1.2 (2016-09-05 13:02 EET) =
* CodeMirror and Sass updated to latest versions

= 0.1.1 (2016-09-01 17:30 EET) =
* Plugin Update Checker updated

= 0.1 (2016-09-01 15:43 EET) =
* New ideas added

= 0.0.9 (2016-08-28 18:01 EET) =
* Tested on Wordpress 4.6

= 0.0.8 (2016-08-28 17:51 EET) =
* Emmet features added

= 0.0.7 (2016-08-21 20:00 EET) =
* Roles selector to show the plugin

= 0.0.6 (2016-08-14 01:18 EET) =
* Bug fixes

= 0.0.5 (2016-08-14 00:58 EET) =
* Bug fixes

= 0.0.4 (2016-08-14 00:19 EET) =
* Roles selector for admin side CSS and JS

= 0.0.3 (2016-08-13 22:41 EET) =
* Bug fixes related to tabs

= 0.0.2 (2016-08-13 20:29 EET) =
* Bug fixes
* "Saving.." overlay added

= 0.0.1 (2016-06-27 14:36 EET) =
* Initial commit

== Upgrade Notice ==

= 3.0.0 =
Major upgrade! Adds PHP Syntax Check & Automatic Crash Guard, 90-Template Snippet Library, PRO Shortcodes/WooCommerce Auto-Insert, Smart Conditional Logic, Code Revisions & Diff Viewer, and brings Code Folding, Smart Autocomplete Hints & Auto-Closing Tags to all Free users.

= 2.5.0 =
CodeKit now has AI superpowers! Generate, fix, and optimize your custom codes with Google Gemini or OpenAI.

= 2.0.0 =
This is a major upgrade. Please backup both files and database before updating.
