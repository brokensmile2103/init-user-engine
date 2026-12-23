=== Init User Engine – Gamified, Fast, Frontend-First ===
Contributors: brokensmile.2103
Tags: user, level, check-in, referral, vip
Requires at least: 5.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gamified user engine with EXP levels, Coin/Cash wallet, check-in, VIP, inbox, and referral – powered by REST API and Vanilla JS.

== Description ==

**Init User Engine** is a lightweight, no-bloat user system for modern WordPress sites. It's designed for maximum frontend flexibility and gamified user engagement. All dynamic interfaces are rendered via JavaScript with real-time REST API interaction.

No jQuery. Minimal settings. Smart by default.

What you get:

- Display user avatar and dashboard via shortcode
- Show level, EXP, Coin/Cash, and full user wallet
- Frontend login & registration modal with Cloudflare Turnstile (or built-in math captcha) protection
- Optional **Secret Question** on registration: your own questions and answers, in place of the math captcha or on top of Turnstile
- Let users check-in daily and receive timed rewards
- Auto-track referral registrations with reward system
- Let users buy VIP status using Coin, Cash, or both
- Redeem Code / Gift Code and dedicated VIP Code system, with CSV export from wp-admin
- Built-in inbox for notifications (uses custom DB table), with pinned/expiring messages and a stats dashboard
- Custom avatar support with upload & preview modal
- Send custom notifications to selected users or all members from wp-admin
- Optional "Require Login to Access Site" mode that gates the entire frontend behind the built-in login modal – and, by default, also closes the REST API, feeds and other back doors to visitors
- Login Lock Page with 5 designs (Classic Window, Centered Card, Split Screen, Glass, Minimal) that show your logo, title, tagline and a notice automatically – and can be overridden by your theme
- Optional one-step "Login After Register" so new users land on the site already signed in

This plugin is the core user system behind the [Init Plugin Suite](https://en.inithtml.com/init-plugin-suite-minimalist-powerful-and-free-wordpress-plugins/) – optimized for frontend-first interaction, extensibility, and real-time gamification.

GitHub repository: [https://github.com/brokensmile2103/init-user-engine](https://github.com/brokensmile2103/init-user-engine)

== Features ==

**Profile & Avatar**

- Avatar shortcode `[init_user_engine]` – renders the guest login button or the logged-in avatar with dropdown dashboard automatically  
- Modal dashboard showing level, EXP progress, Coin/Cash wallet, and quick links  
- Custom avatar upload with live preview, crop-free flow, and one-click revert to the default/Gravatar image  
- Configurable upload policy (allow everyone, VIP only, or disable uploads entirely) with a configurable max file size  
- Optional display name change limit (e.g. once every 7 days, like TikTok), enforced in the profile modal, `wp-admin/profile.php`, the REST API and WooCommerce Account details  
- Configurable length limits for every Edit Profile field (display name, bio, Discord, links), with a live character counter for the bio  
- Hardened Edit Profile: changing the password asks for the current password, signs out other devices and sends the WordPress "password changed" email  
- Theme override support: any template file can be overridden by copying it to `your-theme/init-user-engine/`

**Accounts, Login & Registration**

- Frontend login & registration modal – no theme editing or template overrides required  
- "Login After Register" option to automatically sign users in right after they create an account (disabled by default)  
- Failed logins reopen the login modal on the current page with an inline error message, instead of redirecting to `wp-login.php`  
- Cloudflare Turnstile captcha on registration, with a built-in math-question captcha as automatic fallback when no Turnstile keys are set  
- Optional Secret Question on registration (Settings → General → Secret Question): one or many questions with accepted answers, answered all at once or one at a time (rotating)  
- Optional protection of the native WordPress login, registration, and lost-password forms (`wp-login.php`) using the same Turnstile setup  
- "Forgot password?" form right inside the login modal, using the native WordPress reset flow (can be turned off; a custom Lost Password URL always takes priority)  
- Custom redirect URLs for "Register" and "Lost password" links  
- Optional "Require Login to Access Site" mode that gates the entire frontend behind the built-in login modal  
- **Block Back Doors** for that mode (on by default): visitors who are not logged in cannot read the site through the REST API, RSS/Atom feeds, oEmbed or XML-RPC pingbacks, and `?p=123` links no longer reveal post addresses. Logged-in members, Application Passwords and the plugin's own login / register forms keep working; extra REST routes (e.g. payment webhooks) can be allowed one per line  
- **Login Lock Page** designs for that mode: Classic Window, Centered Card, Split Screen, Glass and Minimal. Logo, title, tagline and notice are filled in automatically (Site Logo / Site Icon, site title, tagline) unless you type your own; optional background image, light / dark / auto color scheme, admin preview of every design, and theme override files (`your-theme/init-user-engine/login-lock.php`, `login-lock/{design}.php`, `login-lock/form.php`)  
- Block members from **Users** (row link or bulk action) or from their profile: a blocked member is signed out of every device and cannot log in until an administrator unblocks them  
- Ability to temporarily disable new registrations without affecting other plugins or WordPress core

**Gamification**

- EXP & Level system with hookable progression logic  
- Coin & Cash dual-wallet system with transaction logs and a configurable exchange rate between the two currencies  
- Daily check-in with streak milestones and an online-time bonus timer  
- Optional **Streak Recovery**: members who miss a few days can spend Coin to keep their check-in streak alive (allowed missed days and Coin price per day are configurable, off by default)  
- Built-in reward hooks for registration, daily login, comments, published posts, and completed WooCommerce orders (when WooCommerce is active)

**VIP Membership**

- VIP membership system with Coin-based, Cash-based, or combined purchase options  
- Multiple configurable pricing tiers per duration, including a lifetime option  
- VIP bonus multipliers for Coin/EXP earning  
- Optional VIP purchase lock (globally disable new purchases) and stacking restriction

**Referral**

- Referral module with cookie-based signup tracking  
- Separate, configurable rewards for both the referrer and the newly referred user

**Redeem & VIP Codes**

- Redeem Code / Gift Code module – code in, rewards out  
- Dedicated VIP Codes module to grant VIP duration through a code  
- One-click CSV export for both code lists (full list, streamed in batches, UTF-8 BOM, and sanitized against CSV/formula injection)

**Inbox & Notifications**

- Built-in inbox system with pagination and read/claim/delete actions  
- Pinned messages that automatically unpin once read, or once their optional expiration time passes  
- Admin panel to send custom notifications to selected users or all members, with priority and expiration  
- Inbox Statistics dashboard (Users → Init User Engine → Inbox Statistics) with date-range filtering
- Optional automatic cleanup of read messages older than a set number of days (unread, pinned and assigned-code messages are always kept)

**Admin Tools**

- Manual Top-up tool for Coin/Cash (Users → Init User Engine → Top-up Coin/Cash)  
- Per-user overview metabox on the WordPress profile/edit-user screen (level, wallet, VIP status, recent activity), with one-click Remove VIP, Ban Avatar Upload and Unlock Display Name actions

**Developer-Friendly**

- REST API for all features (read/write/modify)  
- Action/filter hooks for full customization  
- Pure Vanilla JS frontend – no jQuery, no server bloat

== Screenshots ==

1. General settings: theme color, Coin/Cash labels, exchange rates, admin bar, captcha, registration and lost password options.
2. Display Name settings: how many days members wait between two display name changes.
3. Profile Field Limits: maximum characters of the Edit Profile fields.
4. Avatar settings: upload policy, original GIF for VIPs, avatar sizes, max upload size and Gravatar control.
5. Cloudflare Turnstile settings with Site Key, Secret Key, API test and theme.
6. Protect Default WordPress Forms: Cloudflare Turnstile on the native WordPress login, registration and lost password forms.
7. Custom Links section for setting Register and Lost Password URLs.
8. Check-in Reward configuration, including Coin, EXP, and Cash per check-in.
9. Online Reward configuration based on active time with reward values.
10. Daily Tasks settings: claimable tasks with goals and Coin/EXP/Cash rewards, all-done bonus, plus toast position and duration.
11. VIP Pricing options for various durations, including lifetime.
12. VIP Bonus settings to configure extra Coin/EXP for VIP users.
13. Referral Reward settings for both referrer and new user.
14. Admin panel to send notifications with content, targeting, priority, and expiration.
15. Login modal interface for non-logged-in users.
16. Registration modal with username, email, and password fields.
17. Avatar button with dropdown panel showing user info, level, stats, and quick links.
18. VIP Membership modal with Coin-based purchase options and expiration note.
19. Inbox modal showing system messages, rewards, and user notifications.
20. Transaction history modal showing all reward activities (check-in, referral, online time...).
21. Referral modal with shareable code/link, social sharing buttons, and referral history.
22. Login Lock Page settings: Require Login to Access Site, design picker with preview, color scheme, logo, title, tagline, notice and background image.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/init-user-engine`  
2. Activate it via the Plugins screen  
3. Use `[init_user_engine]` in any page/post/template  
4. You're done – modals and logic load automatically  

== Developer Hooks ==

=== Filters ===

- `init_plugin_suite_user_engine_online_minutes` – Modify required online minutes after check-in  
- `init_plugin_suite_user_engine_vip_prices` – Modify VIP package prices  
- `init_plugin_suite_user_engine_referral_rewards` – Modify referral rewards  
- `init_plugin_suite_user_engine_localized_data` – Modify frontend JS data  
- `init_plugin_suite_user_engine_calculated_coin_amount` – Modify Coin reward before apply  
- `init_plugin_suite_user_engine_calculated_exp_amount` – Modify EXP reward before apply  
- `init_plugin_suite_user_engine_exp_required` – Modify EXP required per level  
- `init_plugin_suite_user_engine_checkin_milestones` – Set milestone streak days  
- `init_plugin_suite_user_engine_format_inbox` – Modify formatted inbox data  
- `init_plugin_suite_user_engine_render_level_badge` – Customize level badge HTML  
- `init_plugin_suite_user_engine_inbox_insert_data` – Modify inbox data before inserting into database  
- `init_plugin_suite_user_engine_validate_register_fields` – Validate or modify registration fields before account creation  
- `init_plugin_suite_user_engine_after_register` – Hook after successful user registration (pass user ID and submitted data)  
- `init_plugin_suite_user_engine_daily_tasks` – Add or modify daily task list and logic  
- `init_plugin_suite_user_engine_captcha_bank` – Extend or modify the internal captcha question bank used for fallback validation  
- `init_plugin_suite_user_engine_secret_questions` – Modify the secret questions of the registration form (each item has `id`, `question` and `answers`)
- `init_plugin_suite_user_engine_secret_question_match` – Modify how an answer to a secret question is compared (receives the result, the typed answer, the accepted answers and the question)
- `init_plugin_suite_user_engine_format_log_message` – Customize transaction log message display with access to entry data, source, type, and amount  
- `init_plugin_suite_user_engine_should_keep_original` – Override decision to keep original uploaded avatar (GIF or other formats)  
- `init_plugin_suite_user_engine_vip_expire_soon_threshold` – Modify the threshold (in seconds) used to determine when VIP is considered close to expiration  
- `init_plugin_suite_user_engine_body_vip_classes` – Add, remove, or modify VIP-related CSS classes applied to the `<body>` element
- `init_plugin_suite_user_engine_theme_colors` – Modify theme color system (primary and active colors)
- `init_plugin_suite_user_engine_streak_restore_max_days` – Modify how many missed check-in days a user may cover to keep their streak (return `0` to disable it for that user)
- `init_plugin_suite_user_engine_streak_restore_cost` – Modify the Coin cost of keeping a streak (receives total cost, missed days, and user ID)
- `init_plugin_suite_user_engine_lostpassword_modal_enabled` – Enable or disable the lost password form inside the login modal (receives the current value and the plugin settings)
- `init_plugin_suite_user_engine_display_name_change_days` – Modify how many days a member has to wait between two display name changes (receives the days from the settings and the user ID; `0` = unlimited)
- `init_plugin_suite_user_engine_display_name_limit_applies` – Return `false` to let a user (or role) change their display name freely (receives the current value and the user ID)
- `init_plugin_suite_user_engine_inbox_auto_delete_days` – Modify how many days read Inbox messages are kept before automatic deletion (`0` = never)
- `init_plugin_suite_user_engine_inbox_auto_delete_keep_meta_keys` – Metadata keys that mark an Inbox message to keep during automatic deletion (default `created_by`)
- `init_plugin_suite_user_engine_inbox_auto_delete_batch` / `init_plugin_suite_user_engine_inbox_auto_delete_time_limit` – Ids per `DELETE` (default 5000) and seconds per run (default 20) of the automatic deletion
- `init_plugin_suite_user_engine_dashboard_stats_max_age` – How old (in seconds) the Dashboard Inbox widget numbers may be before a background refresh (default 900)
- `init_plugin_suite_user_engine_profile_field_limits` – Modify the maximum characters of the Edit Profile fields (keys `display_name`, `bio`, `discord`, `url`; values are clamped to the hard ceilings 250 / 10000 / 255 / 2048)
- `init_plugin_suite_user_engine_profile_url_hosts` – Domains accepted for the `facebook`, `twitter` and `website` fields (return an empty array to accept any domain)
- `init_plugin_suite_user_engine_profile_genders` – Allowed values of the Gender field (default `''`, `male`, `female`, `other`)
- `init_plugin_suite_user_engine_profile_update_rate_limit` – Edit Profile saves allowed per minute (default 10, `0` = no limit)
- `init_plugin_suite_user_engine_require_current_password` – Whether the current password is required to set a new one (default `true`, not recommended to turn off)
- `init_plugin_suite_user_engine_current_password_attempts` – Wrong current passwords allowed per 15 minutes (default 5)
- `init_plugin_suite_user_engine_password_max_length` – Maximum length of a new password (default 128)
- `init_plugin_suite_user_engine_validate_new_password` – Return a `WP_Error` to refuse a new password (for a stronger policy)
- `init_plugin_suite_user_engine_avatar_mimes` – File types accepted for avatar uploads (default jpg, png, gif, webp; SVG is never accepted)
- `init_plugin_suite_user_engine_avatar_upload_rate_limit` – Avatar uploads allowed per hour (default 10, `0` = no limit)
- `init_plugin_suite_user_engine_avatar_sizes` – Avatar sizes in pixels cut from each new upload (default from the settings: 50, 80, 150; each from 16 to 512)
- `init_plugin_suite_user_engine_login_lock_styles` – Add or remove Login Lock Page designs (`label`, `description`, `inline`); ship the template `your-theme/init-user-engine/login-lock/{key}.php`
- `init_plugin_suite_user_engine_login_lock_data` – Modify the logo, title, tagline, notice, footer and background passed to the Login Lock Page templates
- `init_plugin_suite_user_engine_require_login_bypass` – Return `true` to let the current request through Require Login to Access Site (e.g. a payment callback). Since 1.8.7 it is also asked for REST API, feed and redirect requests while Block Back Doors is on
- `init_plugin_suite_user_engine_login_lock_block_back_doors` – Whether the REST API, feeds and other back doors are closed for the current visitor (default: Require Login and Block Back Doors are both on)
- `init_plugin_suite_user_engine_login_lock_rest_allowed_routes` – REST routes visitors can still reach while the back doors are closed (default: `/inituser/v1` plus the Allowed REST Routes setting; each route also allows the routes below it)

=== Actions ===

- `init_plugin_suite_user_engine_level_up` – When user levels up  
- `init_plugin_suite_user_engine_exp_added` – After EXP is added  
- `init_plugin_suite_user_engine_transaction_logged` – After Coin/Cash is logged  
- `init_plugin_suite_user_engine_exp_logged` – After EXP log is recorded  
- `init_plugin_suite_user_engine_inbox_inserted` – After new inbox message  
- `init_plugin_suite_user_engine_inbox_auto_deleted` – After an automatic cleanup of read Inbox messages finishes (number deleted, cutoff)
- `init_plugin_suite_user_engine_referral_completed` – When referral is completed  
- `init_plugin_suite_user_engine_after_checkin` – After user check-in  
- `init_plugin_suite_user_engine_streak_restored` – After a user paid Coin to keep their check-in streak (user ID, missed days, cost, new streak)  
- `init_plugin_suite_user_engine_after_claim_reward` – After user claims reward  
- `init_plugin_suite_user_engine_vip_purchased` – After VIP is purchased  
- `init_plugin_suite_user_engine_add_exp` – Triggered when adding EXP via hook  
- `init_plugin_suite_user_engine_add_coin` – Triggered when adding Coin via hook  
- `init_plugin_suite_user_engine_coin_changed` – After user’s Coin balance is updated  
- `init_plugin_suite_user_engine_cash_changed` – After user’s Cash balance is updated  
- `init_plugin_suite_user_engine_admin_send_notice` – When admin sends notification via wp-admin.
- `init_plugin_suite_user_engine_display_name_unlocked` – After an administrator lets a member change their display name again (user ID)
- `init_plugin_suite_user_engine_after_update_profile` – After a member saved the Edit Profile modal (user ID, submitted data without passwords)
- `init_plugin_suite_user_engine_password_changed` – After a member changed their password from the Edit Profile modal (user ID)
- `init_plugin_suite_user_engine_user_blocked` / `init_plugin_suite_user_engine_user_unblocked` – After a member is blocked / unblocked (user ID, admin ID)
- `init_plugin_suite_user_engine_before_login_lock` – Before the Login Lock Page is printed (page data)
- `init_plugin_suite_user_engine_login_lock_before_form` / `init_plugin_suite_user_engine_login_lock_after_form` – Around the forms of the Login Lock Page designs (page data)
- `init_plugin_suite_user_engine_security_event` – When a dangerous request is refused: a logged-in member calling an admin action of the plugin without permission, or an endpoint the interface never offers them (endpoint, action, status code, context IDs). The plugin records nothing itself; a theme or security plugin can log it

=== REST API Endpoints ===

**Base:** `/wp-json/inituser/v1/`

- `POST /register` – Create a new user account  
- `POST /checkin` – Daily check-in (optional JSON body: `prompt_restore`, `restore_streak`, `restore_cost` for Streak Recovery)  
- `POST /claim-reward` – Claim reward after online duration  
- `GET  /transactions` – Get Coin/Cash transaction log  
- `GET  /exp-log` – Get EXP log  
- `GET  /inbox` – Get inbox messages  
- `POST /inbox/mark-read` – Mark a message as read  
- `POST /inbox/mark-all-read` – Mark all as read  
- `POST /inbox/delete` – Delete a single message  
- `POST /inbox/delete-all` – Delete all messages  
- `POST /vip/purchase` – Purchase VIP package  
- `GET  /referral-log` – Get referral history  
- `POST /avatar` – Upload new avatar  
- `POST /avatar/remove` – Remove custom avatar and revert to default  
- `GET  /profile/me` – Get current user profile (includes `display_name_limit`: `days`, `locked`, `next_change`, `notice`; `limits`: maximum characters per field; `require_current_password`)  
- `POST /profile/update` – Update profile information. Every field is checked before anything is saved; errors return HTTP 400/403/429 with `data.field` naming the field. Changing the password needs `current_password` and returns a new `nonce`
- `GET  /daily-tasks` – Get list of completed daily tasks and rewards
- `POST /exchange` – Convert Cash → Coin based on exchange rate
- `POST /redeem-code` – Redeem gift code (returns Coin/Cash rewards)

== Frequently Asked Questions ==

= How do I customize the UI? =  
The frontend is written in modular Vanilla JS with minimal HTML structure.  
Override styles via your theme or inject custom JS as needed.

= Can I change the page visitors see when "Require Login to Access Site" is on? =  
Yes. Go to **User Engine → Login Lock Page**, turn on **Require Login to Access Site**, pick a design and press **Preview** to see it without logging out. To change the HTML, copy a file from the plugin's `templates/login-lock/` folder (or `templates/login-lock.php` for the whole page) into `your-theme/init-user-engine/` and edit it there.

= When the site is locked, can visitors still read it through the REST API or the RSS feed? =  
Not since 1.8.7, as long as **Block Back Doors** (User Engine → Login Lock Page) is on – it is on by default. The REST API answers `401`, feeds answer `403`, and logged-in members are not affected. If a payment service or another outside tool must call a REST route of your site without logging in, add that route under **Allowed REST Routes**. Files in `wp-content/uploads` are served by your web server, not by WordPress, so no plugin setting can lock them; protect them in the server configuration if they must stay private.

= Where is user data stored? =  
- `user_meta`: EXP, level, Coin, Cash, VIP, referral  
- `wp_init_user_engine_inbox`: inbox messages (custom DB table)

= Can I extend or integrate it? =  
Yes. The plugin is built around WordPress hooks and REST API. You can inject logic via `add_action`, `add_filter`, or build your own UI on top of the endpoints.

= Is it compatible with WooCommerce or BuddyPress? =  
Not officially, but it’s modular and can be integrated via code or future addons.

= How do I send messages to users manually? =  
Go to **Users → Init User Engine → Send Notification** in wp-admin.  
You can search users, customize message type, link, priority, and even set expiration.

== Changelog ==

= 1.9.0 – December 24, 2026 =
- Improved: settings pages on phones. The Settings and Login Lock Page screens no longer run off the screen, and long text and fields fit the space there is, and choices no longer touch each other
- Improved: the tables of redeem codes, VIP codes, top-up logs and background jobs scroll sideways on narrow screens instead of squeezing their columns

= 1.8.9 – December 23, 2026 =
- Fixed: a site that had never saved its settings showed the default VIP prices but refused every purchase with "This VIP package is disabled". The VIP window and the purchase now read the same prices
- Changed: prices returned by the filters `init_plugin_suite_user_engine_vip_prices` and `init_plugin_suite_user_engine_vip_cash_prices` are now also the prices charged. Before, they only changed what members saw. If you use these filters, check that they return the price you want to charge
- Improved: visitors no longer cost a database query on every page for the Privacy Policy checkbox of the register form (sites without Redis or Memcached). The saved address and title are refreshed when a page is changed
- New (developers): functions for apps and custom screens – `init_plugin_suite_user_engine_get_vip_packages()`, `init_plugin_suite_user_engine_get_vip_prices( $currency )`, `init_plugin_suite_user_engine_get_checkin_status( $user_id )` and `init_plugin_suite_user_engine_get_online_minutes( $user_id )`

= 1.8.8 – December 21, 2026 =
- Changed: the interface icons now come from one set, **Material Symbols** by Google (Apache License 2.0): dashboard, daily tasks, inbox, toasts, login window, Login Lock Page and the default avatar. The icons used before came from several sources
- Changed: the admin menu icon is now "user-circle" from Teenyicons (MIT License)
- Changed: the Facebook, X, Google and WhatsApp logos in Invite Friends now come from Simple Icons (CC0 1.0)
- Icon names (`data-iue-icon`, the `icon` of daily tasks), sizes, colors and CSS classes are the same, so themes and add-ons need no change
- New: license texts in the `licenses` folder and a Credits section in the readme

= 1.8.7 – December 20, 2026 =
- New: **Block Back Doors** for Require Login to Access Site (User Engine → Login Lock Page). Until now a locked site still let visitors read its content through the REST API and the feeds. With this option, visitors who are not logged in get `401 rest_not_logged_in` from every REST route (posts, pages, users, search, the `/wp-json/` index, oEmbed, batch – with pretty permalinks and `?rest_route=`), `403` from RSS/Atom feeds, comment feeds and trackbacks, and the XML-RPC pingback methods are removed
- Also closed: `?p=123` and old post addresses no longer redirect visitors to the post address (which revealed post titles one number at a time), and the Login Lock Page no longer links to the feeds, the REST API, oEmbed or the shortlink, nor prints "Post title » Comments Feed" in its head
- **On by default, also for sites that already use Require Login.** If an outside service reads your REST API or feeds without logging in, add its route under **Allowed REST Routes** (one per line, e.g. `/my-plugin/v1/webhook`; a route also allows the routes below it) or untick **Block Back Doors**
- Not affected: logged-in members, apps that sign in with Application Passwords, XML-RPC methods that need a password, AJAX, cron, robots.txt, and every route of Init User Engine (`/inituser/v1`), so the login, register and lost password forms of the Login Lock Page keep working. Nothing changes while Require Login to Access Site is off
- New (developers): filters `init_plugin_suite_user_engine_login_lock_block_back_doors` and `init_plugin_suite_user_engine_login_lock_rest_allowed_routes`; `init_plugin_suite_user_engine_require_login_bypass` is now also asked for REST API, feed and redirect requests, so a webhook let through by it keeps working
- Translations: POT file updated, Vietnamese translation updated

= 1.8.6 – December 14, 2026 =
- New: **Secret Question** on the register form (Settings → General → Secret Question, off by default). Write your own questions, one per line, as `Question | answer | another accepted answer`; capital letters, extra spaces and accents are ignored ("Ha Noi" matches "Hà Nội")
- If the math captcha is on, the secret question replaces it. If Cloudflare Turnstile is on, Turnstile stays and the question is added. The **Disable Captcha** switch does not turn the question off
- **Answer Mode**: *All questions* (the visitor answers every question) or *Rotate* (the server picks one random question and the visitor answers only that one)
- Answers never reach the browser. The form gets the question and a one-time token from `GET /inituser/v1/secret-question` (never cached, so page caches cannot freeze a question), and `POST /inituser/v1/register` checks `secret_token` and `secret_answers` after Turnstile. A token expires after 15 minutes, is used up by the first right answer, and allows 3 wrong tries; an IP address is refused after 20 wrong answers. Error codes: `secret_required`, `secret_invalid`, `secret_expired`, `secret_wrong`, `secret_attempts`, `secret_rate_limit`
- Safe by design: the question stays off while the list has no valid line, so a typing mistake can never lock visitors out. Settings shows how many valid questions were found and which lines were ignored
- Works in the popup window and on every Login Lock Page design, in light and dark mode. Theme overrides of `register-form.php` made before 1.8.6 keep working: `guest.js` adds the question and removes the old math captcha by itself
- Improved: the Turnstile widget of the register form is reset after any failed registration (a Turnstile token works only once)
- New (developers): filters `init_plugin_suite_user_engine_secret_questions` (change the questions) and `init_plugin_suite_user_engine_secret_question_match` (change how an answer is compared), helper `init_plugin_suite_user_engine_secret_question_active()`
- Translations: POT file updated, Vietnamese translation updated

= 1.8.5 – December 13, 2026 =
- New: **Enable noindex** on the Login Lock Page (User Engine → Login Lock Page → Search Engines). Adds the robots `noindex` tag to the page visitors see while **Require Login to Access Site** is on. Off by default, so the page can be indexed
- New: **Enable nocache_headers** on the Login Lock Page (Browser Cache). Sends WordPress's no-cache headers with the page. Off by default, so the page can be cached
- Changed: these two used to be always on since 1.8.1. After updating the Login Lock Page is no longer sent with `noindex` and no-cache headers unless you tick them – tick both to keep the old behavior
- Improved: the Vietnamese name of the screen is now "Khóa đăng nhập" (was "Trang khóa đăng nhập")
- New (developers): the Login Lock Page data (filter `init_plugin_suite_user_engine_login_lock_data`) now has `noindex` and `nocache`, so a filter can override either option for a request
- Translations: POT file updated, Vietnamese translation updated

= 1.8.4 – December 12, 2026 =
- New: **Privacy Policy checkbox** on the register form. When the site has a published Privacy Policy page (Settings → Privacy), a "I have read and agree to the Privacy Policy" checkbox appears above the Register button, with a link to the page (opens in a new tab, using the page's own title). Nothing changes on sites without a published page
- Registration is refused until the box is ticked, both in the form and in `POST /inituser/v1/register` (new field `privacy_consent`, error code `privacy_required`), so the check cannot be skipped
- Works in the popup window and on every Login Lock Page design, in light and dark mode
- Theme overrides of `register-form.php` made before 1.8.4 get the checkbox added by `guest.js`, so registrations keep working; to place it yourself, call `init_plugin_suite_user_engine_register_privacy_field()` before the submit button
- New (developers): filter `init_plugin_suite_user_engine_register_privacy_policy` (change the page `url` / `title`, or return null to hide the checkbox and stop requiring it)
- Translations: POT file updated, Vietnamese translation updated

= 1.8.3 – December 11, 2026 =
- New: **Export & Erase Personal Data** – WordPress's Tools → Export Personal Data / Erase Personal Data now cover Init User Engine: account and progress, profile, VIP purchases, Coin/Cash history, EXP history, inbox, and gift / VIP codes the member used or was given (histories are exported page by page, so members with a lot of data never time out)
- Erasing deletes the profile details, uploaded avatar, "invited by", VIP purchase list, inbox and EXP history; Coin/Cash history is kept without the member so site totals stay right; code redemptions keep only the member ID so a code cannot be used twice. Balance, level, VIP time and check-in progress stay with the account (WordPress lists them as kept) until the account is deleted
- New: suggested text for your privacy policy (Settings → Privacy → Policy Guide)
- Improved: deleting an account now also removes the member's login and display name saved with the gift / VIP codes they used
- Fixed: with the Lazy Mini Dashboard, themes or templates that find the current page from `$wp->request` highlight the right menu item again
- New (developers): filter `init_plugin_suite_user_engine_privacy_erase_mode` (delete / anonymize / retain for each part), filter `init_plugin_suite_user_engine_privacy_per_page`, action `init_plugin_suite_user_engine_personal_data_erased`
- Translations: POT file updated, Vietnamese translation updated

= 1.8.2 – December 11, 2026 =
- New: **Lazy Mini Dashboard** (Settings → General, on by default). The header now prints only the avatar; the mini dashboard is fetched the first time the member opens it (or hovers / focuses the avatar), so every page is lighter and faster to build. The online reward countdown, unread dot and keyboard shortcuts keep working without opening it
- New: `GET /inituser/v1/dashboard` returns the dashboard HTML rendered from `dashboard.php`, so a theme override in `your-theme/init-user-engine/dashboard.php` is used exactly as before
- New (developers): filter `init_plugin_suite_user_engine_lazy_dashboard` (return false to print the dashboard in the page as before), filters `init_plugin_suite_user_engine_dashboard_args` and `init_plugin_suite_user_engine_dashboard_placeholder`, action `init_plugin_suite_user_engine_before_dashboard_render`, helper `init_plugin_suite_user_engine_dashboard_page_url()` (the page the member is on, for active menu items), JS event `iue:dashboard:loaded` and `window.InitUserEngineDashboard` (`load()`, `open()`, `isLoaded()`)
- Improved: the Experience Log (Alt + E) opens right away without loading the dashboard; the number shortcuts (Alt + 1…9) load it first when needed
- Translations: POT file updated, Vietnamese translation updated

= 1.8.1 – December 4, 2026 =
- New: **Login Lock Page** settings screen (User Engine → Login Lock Page, above Send Notification). **Require Login to Access Site** moved here from Settings → General as the first option; the design options below it are dimmed while it is off. Saved values are kept, and saving either screen never resets the other
- New: the page visitors see while **Require Login to Access Site** is on now has 5 designs:
  - **Classic Window** – the theme-colored page with the login window on top (same as before, and the default, so nothing changes after updating)
  - **Centered Card** – logo, title, tagline, notice and the form in one card over a soft background
  - **Split Screen** – a large brand panel (background image or a Theme Color gradient) next to the form; stacks on phones
  - **Glass** – a frosted glass card over your background image or a moving gradient
  - **Minimal** – a plain page with a large heading
- New: automatic content. Logo (Site Logo of the theme → Site Icon → first letter of the site title), title (site title), tagline (Settings → General) and notice are filled in by themselves; type your own text, or untick any of them (and the copyright line) to hide it. The notice accepts links, bold and italic
- New: Color Scheme (Auto / Light / Dark) and an optional Background Image picked from the Media Library
- New: **Preview** link for every design in Settings. It opens the page as visitors see it, without logging out; forms are not sent in the preview
- New: theme overrides. Copy `templates/login-lock.php` (whole page), `templates/login-lock/{design}.php` or `templates/login-lock/form.php` (the shared form panel) into `your-theme/init-user-engine/`
- New (developers): filters `init_plugin_suite_user_engine_login_lock_styles` (add your own design) and `init_plugin_suite_user_engine_login_lock_data`; actions `init_plugin_suite_user_engine_before_login_lock`, `init_plugin_suite_user_engine_login_lock_before_form`, `init_plugin_suite_user_engine_login_lock_after_form`
- Improved: the Login Lock Page tells search engines not to index it, and no longer prints a second `<title>` with themes that manage the title themselves
- Improved: `guest.js` can run the login / register / lost password forms inside a page (`#iue-lock-form`), not only in the popup window. `window.openLoginModal()` accepts `{ focus: false }`
- Translations: POT file updated, Vietnamese translation updated

= 1.8.0 – November 27, 2026 =
- New: **Block wp-admin (Subscriber)** (Settings → General, under Hide Admin Bar). Users who cannot edit posts are sent to the homepage when they open wp-admin, and after logging in through `wp-login.php`. `admin-ajax.php`, `admin-post.php`, `async-upload.php`, REST API and cron keep working, so front-end features are not affected. Off by default. Filters `init_plugin_suite_user_engine_block_wp_admin` and `init_plugin_suite_user_engine_block_wp_admin_redirect`
- New: **Claimable Daily Tasks** (Settings → Daily Tasks, off by default). Tasks now have a progress bar ("2/3") and a reward the member claims from the Daily Tasks window, with a **Claim all** button
  - Built-in tasks: **Post N comments** (default 3) and **Read N different posts** (default off), each with its own Coin / EXP / Cash reward, paid on top of the usual comment reward
  - **All-done Bonus**: an extra reward once the member has checked in, claimed the online reward and claimed every other task today
  - Progress resets every day (site time zone) and is kept in one user meta per member that is overwritten each day, so nothing piles up. Claims run under the per-user lock, so a reward cannot be paid twice by parallel requests
  - The **Daily Tasks** menu item shows how many rewards are waiting
  - Check-in, Online Reward and the tasks added with the old `init_plugin_suite_user_engine_daily_tasks` filter stay in the list as automatic tasks; the redesigned window gives every task an icon, a short description and reward chips, in light and dark mode
  - Rewards are logged as "Daily task reward" and "Bonus for completing all daily tasks"
- New (developers): themes and plugins can add their own claimable tasks
  - Filter `init_plugin_suite_user_engine_daily_task_definitions` (or `init_plugin_suite_user_engine_register_daily_task()`): title, description, target, rewards, icon, order, url, vip_only, bonus
  - Count progress with `do_action( 'init_plugin_suite_user_engine_daily_task_progress', $user_id, $key, $amount, $object_id )`; an object ID (a post, a chapter…) counts only once a day
  - Actions `init_plugin_suite_user_engine_daily_task_progressed`, `_daily_task_completed`, `_daily_task_claimed`; filters `_daily_tasks_enabled`, `_daily_task_available`, `_daily_task_rewards`, `_daily_bonus_rewards`, `_daily_bonus_tasks`, `_daily_task_list`, `_daily_task_read_post_types`
  - REST `POST /daily-tasks/claim` (`key` = a task, `all_done` or `all`); `GET /daily-tasks` keeps the 1.7.x fields (`title`, `completed`, `reward`) and adds `key`, `status`, `progress`, `target`, `rewards`, `icon`, `mode`
- Improved: **Toast notifications** redesigned. Icon in a tinted bubble, optional title, countdown bar that pauses on hover or focus, swipe to dismiss on phones, at most 4 on screen (the oldest leaves first), the same message is not stacked twice, `role="status"` / `role="alert"` for screen readers. Full width on phones, RTL aware, respects reduced motion
  - New settings (Settings → Toast Notifications): **Position** (6 positions) and **Duration**
  - Colors are CSS variables (`--iue-toast-bg`, `--iue-toast-text`, `--iue-toast-radius`…), so themes can match their skins and dark mode
  - `InitUserEngineToast.show( message, type, duration )` works as before; the third argument can also be `{ duration, title, action }`. New shortcuts `success()`, `error()`, `warning()`, `info()`, `dismissAll()`. Filter `init_plugin_suite_user_engine_toast_config`
- Fix: the toast followed the dark mode of the operating system instead of the site, so a light site on a dark computer showed dark toasts (and the reverse). It now follows the same theme setting as the modal
- Fix: the toast only existed for logged-in members, so messages shown to guests by themes did not appear. It is now loaded for everyone (`toast.js` / `toast.css`)
- Fix: with "reduce motion" turned on in the system, a toast could stay on screen forever (it waited for an animation that never ran)
- Fix: an old-API daily task whose check was a class method (`[ $object, 'method' ]`) was always shown as not done
- Translations: POT file updated, Vietnamese translation updated (also fixes 3 plural entries that stopped `msgfmt` from compiling the file)

View full changelog (all versions): [Init User Engine – Changelog](https://en.inithtml.com/plugin/init-user-engine/)

== Credits ==

- Icons: [Material Symbols](https://fonts.google.com/icons) by Google, Apache License 2.0 (full text in `licenses/material-symbols.txt`)
- Admin menu icon: [user-circle](https://www.svgrepo.com/svg/369630/user-circle) from [Teenyicons](https://github.com/teenyicons/teenyicons), Copyright (c) 2020 Anja van Staden, MIT License (full text in `licenses/teenyicons.txt`)
- Facebook, X, Google and WhatsApp logos: [Simple Icons](https://simpleicons.org/), CC0 1.0. The logos are trademarks of their owners

== License ==

This plugin is licensed under the GPLv2 or later.  
You are free to use, modify, and distribute it under the same license.
