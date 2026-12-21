# Init User Engine – Gamified, Fast, Frontend-First

> Add a modern, gamified user system to WordPress with EXP levels, Coin/Cash wallet, check-in streaks, VIP, referral, and full JS modals – all powered by REST API.

**Pure JavaScript. Real-time REST API. Built for frontend-first WordPress.**

[![Version](https://img.shields.io/badge/stable-v1.8.8-blue.svg)](https://wordpress.org/plugins/init-user-engine/)
[![License](https://img.shields.io/badge/license-GPLv2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
![Made with ❤️ in HCMC](https://img.shields.io/badge/Made%20with-%E2%9D%A4%EF%B8%8F%20in%20HCMC-blue)

## Overview

Init User Engine is a gamified user module built from scratch for frontend-first WordPress sites. Everything runs via REST API and Vanilla JS — no jQuery, no PHP-based forms, no bloat.

You get full control over user interactions: check-in, VIP purchase, Coin/EXP rewards, inbox notifications, referral tracking — all in one slick modal dashboard.

## Features

- Shortcode `[init_user_engine]` to display avatar + modal dashboard
- Lazy Mini Dashboard (on by default): the header prints only the avatar, the dashboard loads on click / hover / focus. Online reward countdown, unread dot and Alt + E work before it is opened
- Frontend login & registration modal with Cloudflare Turnstile (or built-in math captcha) protection
- Optional Secret Question on registration (your own questions and answers), in place of the math captcha or on top of Turnstile
- Optional "Login After Register" to sign users in automatically right after they create an account (disabled by default)
- Failed logins reopen the login modal on the current page with an inline error message, instead of redirecting to `wp-login.php`
- "Forgot password?" form inside the login modal using the native WordPress reset flow (optional, on by default; a custom Lost Password URL always wins)
- Optional protection of the native WordPress login/register/lost-password forms using the same Turnstile setup
- Optional "Require Login to Access Site" mode with a customizable Login Lock Page (several designs, automatic logo/title/tagline, admin preview)
- Block Back Doors (on by default): while the site is locked, visitors cannot read it through the REST API, RSS/Atom feeds, oEmbed or XML-RPC pingbacks; extra REST routes (e.g. payment webhooks) can be allowed
- Option to temporarily disable new registrations, plus custom Register / Lost Password URLs
- Block members from **Users** (row link or bulk action): they are signed out everywhere and cannot log in until unblocked
- EXP & level system with streaks, milestones, and bonuses
- Coin & Cash dual-wallet system with transaction history, custom currency labels, and a configurable exchange rate between the two currencies
- Race-safe wallet: every Coin/Cash change is a single atomic update, and spending flows (check-in, VIP, exchange, rewards) run under a per-user lock
- Live balance sync: every Coin/Cash number on the page updates as soon as the balance changes, across open tabs too
- Manual Coin/Cash top-up and deduction tool for selected users, active VIPs, or all members
- Daily check-in with streak milestones, an online-time reward, and optional Coin-powered streak recovery
- Daily Tasks with per-task rewards
- Automatic rewards for registration, daily login, comments (with a daily cap), first published post, and completed WooCommerce orders
- VIP membership system with Coin-based, Cash-based, or combined purchases, multiple duration tiers, a lifetime option, and VIP bonuses
- Referral system with cookie-based tracking and separate rewards for referrer and new user
- Redeem Code / Gift Code system with auto rewards (Coin/Cash), plus a dedicated VIP Codes module — both exportable to CSV from wp-admin
- Built-in inbox system (custom DB table) with pinned/expiring messages, optional auto-delete of read messages, and an Inbox Statistics dashboard
- Profile editing: display name, bio, social links, gender, and date of birth, with configurable field length limits
- Password change asks for the current password and signs out other devices
- Optional display name change limit (e.g. once every 7 days, like TikTok), enforced everywhere including `wp-admin/profile.php`, with an admin "Unlock Display Name" button
- Custom avatar upload & preview, with configurable upload policy (everyone / VIP only / disabled), max file size and three avatar sizes (HiDPI `srcset`); optional Gravatar disable
- Admin panel to send targeted notifications, plus a per-user overview metabox on the profile screen
- Automatic cleanup of a user's EXP log and Inbox when the account is permanently deleted (Coin/Cash transaction history is intentionally kept for reconciliation)
- Export & Erase Personal Data (WordPress Tools): exports account, profile, VIP, Coin/Cash and EXP history, inbox and codes; erasing deletes personal details and histories, keeps Coin/Cash history without the member, and keeps balance / level / VIP until the account is deleted
- Theme override support: copy any template (including the Login Lock Page) to `your-theme/init-user-engine/`
- REST API for all user actions – no reloads, no delays
- Fully i18n-ready with JS-based validation & messages (Vietnamese translation included)
- Lightweight, modern UI – no jQuery, no dependencies

## Shortcode

### `[init_user_engine]`

Outputs the avatar button and attaches the mini dashboard. With Lazy Mini Dashboard on, the dashboard is an empty placeholder until the member opens it, then comes from `GET /dashboard` (theme override of `dashboard.php` included).

## REST API Endpoints

Base: `/wp-json/inituser/v1/`

- `POST /register` – Create new user account  
- `GET  /captcha` – Get a fallback math captcha (used when Turnstile is not configured)  
- `GET  /secret-question` – Get a one-time token and the secret question(s) for the register form  
- `POST /checkin` – Daily check-in (see [Streak Recovery flow](#streak-recovery-flow))  
- `POST /claim-reward` – Claim online reward  
- `GET  /transactions` – View wallet logs  
- `GET  /exp-log` – View EXP history  
- `GET  /daily-tasks` – Get list of completed daily tasks and rewards  
- `GET  /inbox` – Fetch inbox messages  
- `POST /inbox/mark-read` – Mark a message as read  
- `POST /inbox/mark-all-read` – Mark all messages as read  
- `POST /inbox/delete` – Delete a message  
- `POST /inbox/delete-all` – Delete all messages  
- `POST /vip/purchase` – Buy VIP membership  
- `POST /exchange` – Convert Cash to Coin  
- `POST /exchange-reverse` – Convert Coin to Cash  
- `GET  /referral-log` – Get referral history  
- `POST /avatar` – Upload avatar  
- `POST /avatar/remove` – Revert to default avatar  
- `GET  /profile/me` – Get current user profile (includes `display_name_limit`)  
- `POST /profile/update` – Update profile information  
- `POST /redeem-code` – Redeem gift code → returns `{ success, message, Coin, Cash }`  
- `POST /redeem-vip-code` – Redeem a VIP code → grants VIP duration  
- `GET  /balance` – Get the current member's Coin/Cash balance
- `GET  /dashboard` – Mini dashboard HTML (`{ html }`), rendered from `dashboard.php`. Optional `url` = page the member is on, for active menu items

### Streak Recovery flow

`POST /checkin` accepts three optional JSON fields. Clients that don't send them behave exactly as before.

| Field | Type | Purpose |
| --- | --- | --- |
| `prompt_restore` | bool | If the streak can be kept, answer with `status: "restore_available"` (streak, missed days, cost, balance) instead of checking in. Nothing is changed or charged |
| `restore_streak` | bool | Pay the Coin cost for the missed days and keep the streak |
| `restore_cost` | int | The price the user was shown; the request is rejected with `409 restore_changed` if it no longer matches |

Other responses you may see: `409 restore_unavailable` (nothing to restore), `400 not_enough_coin`, `409 busy` (another check-in is already running for this user). A successful response includes `streak_restored` (bool).

## Developer Hooks

### Filters

- `init_plugin_suite_user_engine_localized_data` – Modify frontend JS data  
- `init_plugin_suite_user_engine_exp_required` – Modify EXP required per level  
- `init_plugin_suite_user_engine_vip_prices` – Modify VIP package prices (Coin)  
- `init_plugin_suite_user_engine_vip_cash_prices` – Modify VIP package prices (Cash)  
- `init_plugin_suite_user_engine_referral_rewards` – Modify referral rewards  
- `init_plugin_suite_user_engine_calculated_coin_amount` – Modify Coin reward before apply  
- `init_plugin_suite_user_engine_calculated_cash_amount` – Modify Cash reward before apply  
- `init_plugin_suite_user_engine_calculated_exp_amount` – Modify EXP reward before apply  
- `init_plugin_suite_user_engine_user_register_rewards` – Modify the rewards given on registration  
- `init_plugin_suite_user_engine_daily_login_rewards` – Modify the daily login rewards  
- `init_plugin_suite_user_engine_publish_post_rewards` – Modify the rewards for a first published post  
- `init_plugin_suite_user_engine_update_profile_rewards` – Modify the rewards for a profile update  
- `init_plugin_suite_user_engine_checkin_milestones` – Set milestone streak days  
- `init_plugin_suite_user_engine_online_minutes` – Modify required online minutes after check-in  
- `init_plugin_suite_user_engine_streak_restore_max_days` – Modify how many missed check-in days a user may cover to keep their streak (return `0` to disable it for that user)  
- `init_plugin_suite_user_engine_streak_restore_cost` – Modify the Coin cost of keeping a streak (receives total cost, missed days, and user ID)  
- `init_plugin_suite_user_engine_exchange_min_cash` / `_max_cash` – Set per-exchange limits for Cash → Coin (`0` = unlimited for max)  
- `init_plugin_suite_user_engine_exchange_min_coin` / `_max_coin` – Set per-exchange limits for Coin → Cash (`0` = unlimited for max)  
- `init_plugin_suite_user_engine_format_inbox` – Modify formatted inbox data  
- `init_plugin_suite_user_engine_inbox_insert_data` – Modify inbox data before inserting into database  
- `init_plugin_suite_user_engine_inbox_bulk_chunk_size` – Change the batch size used for bulk inbox inserts (default 500)  
- `init_plugin_suite_user_engine_inbox_bulk_row_data` – Adjust each row before a bulk inbox insert  
- `init_plugin_suite_user_engine_render_level_badge` – Customize level badge HTML  
- `init_plugin_suite_user_engine_validate_register_fields` – Validate or modify registration fields before account creation  
- `init_plugin_suite_user_engine_daily_tasks` – Add or modify daily task list and logic  
- `init_plugin_suite_user_engine_captcha_bank` – Extend the captcha question bank with custom items  
- `init_plugin_suite_user_engine_secret_questions` – Modify the secret questions (`id`, `question`, `answers`)  
- `init_plugin_suite_user_engine_secret_question_match` – Modify how a secret question answer is compared  
- `init_plugin_suite_user_engine_format_log_message` – Customize transaction log message display with access to entry data, source, type, and amount  
- `init_plugin_suite_user_engine_exp_log_label` – Customize the label shown for an EXP log entry  
- `init_plugin_suite_user_engine_should_keep_original` – Override decision to keep original uploaded avatar (GIF or other formats)  
- `init_plugin_suite_user_engine_vip_expire_soon_threshold` – Modify the threshold (in seconds) used to determine when VIP is considered close to expiration  
- `init_plugin_suite_user_engine_body_vip_classes` – Add, remove, or modify VIP-related CSS classes applied to the `<body>` element  
- `init_plugin_suite_user_engine_theme_colors` – Modify theme color system (primary and active colors)  
- `init_plugin_suite_user_engine_require_login_bypass` – Exclude a specific request from the "Require Login to Access Site" gate (also REST API and feed requests while Block Back Doors is on)  
- `init_plugin_suite_user_engine_login_lock_block_back_doors` – Decide whether the REST API, feeds and other back doors are closed for the current visitor
- `init_plugin_suite_user_engine_login_lock_rest_allowed_routes` – Modify the REST routes visitors can still reach while the site is locked
- `init_plugin_suite_user_engine_login_lock_styles` – Add or remove Login Lock Page designs  
- `init_plugin_suite_user_engine_login_lock_data` – Modify the content passed to the Login Lock Page templates  
- `init_plugin_suite_user_engine_admin_user_extra_stats` – Add extra stat items to the per-user overview metabox in wp-admin  
- `init_plugin_suite_user_engine_lostpassword_modal_enabled` – Enable or disable the lost password form inside the login modal  
- `init_plugin_suite_user_engine_user_lock_ttl` – Change how long a per-user lock may live (default 30 seconds)  
- `init_plugin_suite_user_engine_balance_sync_enabled` – Turn live balance sync off for a request  
- `init_plugin_suite_user_engine_display_name_change_days` – Modify the days a member must wait between display name changes (`0` = unlimited)  
- `init_plugin_suite_user_engine_display_name_limit_applies` – Return `false` to let a user change their display name freely
- `init_plugin_suite_user_engine_avatar_sizes` – Modify the avatar sizes
- `init_plugin_suite_user_engine_profile_field_limits` – Modify the max characters of profile fields
- `init_plugin_suite_user_engine_is_user_blocked` – Decide whether a member is blocked
- `init_plugin_suite_user_engine_blocked_message` – Modify the message shown to a blocked member at login
- `init_plugin_suite_user_engine_lazy_dashboard` – Return `false` to print the mini dashboard in the page (as before 1.8.2)
- `init_plugin_suite_user_engine_dashboard_args` – Modify the variables passed to `dashboard.php` when it is loaded on demand
- `init_plugin_suite_user_engine_dashboard_placeholder` – Modify the placeholder HTML (keep `.iue-dashboard[data-iue-lazy]` and its `data-*` attributes)
- `init_plugin_suite_user_engine_privacy_erase_mode` – How each part is erased by Erase Personal Data (`delete` / `anonymize` / `retain`)
- `init_plugin_suite_user_engine_privacy_per_page` – Rows exported per page of a history (default 500)

### Actions

- `init_plugin_suite_user_engine_level_up` – When user levels up  
- `init_plugin_suite_user_engine_exp_added` – After EXP is added  
- `init_plugin_suite_user_engine_transaction_logged` – After Coin/Cash is logged  
- `init_plugin_suite_user_engine_exp_logged` – After EXP log is recorded  
- `init_plugin_suite_user_engine_inbox_inserted` – After new inbox message is created  
- `init_plugin_suite_user_engine_inbox_bulk_inserted` – After a batch of inbox messages is inserted  
- `init_plugin_suite_user_engine_referral_completed` – When referral is completed  
- `init_plugin_suite_user_engine_after_checkin` – After user check-in  
- `init_plugin_suite_user_engine_streak_restored` – After a user paid Coin to keep their check-in streak (user ID, missed days, cost, new streak)  
- `init_plugin_suite_user_engine_after_claim_reward` – After user claims reward  
- `init_plugin_suite_user_engine_after_exchange` – After a Cash → Coin exchange  
- `init_plugin_suite_user_engine_after_exchange_reverse` – After a Coin → Cash exchange  
- `init_plugin_suite_user_engine_vip_purchased` – After VIP is purchased  
- `init_plugin_suite_user_engine_vip_removed` – After an admin removes a user's VIP  
- `init_plugin_suite_user_engine_avatar_ban_toggled` – After an admin bans or allows a user's avatar uploads  
- `init_plugin_suite_user_engine_after_register` – After successful user registration  
- `init_plugin_suite_user_engine_after_update_profile` – After a user updates their profile  
- `init_plugin_suite_user_engine_user_data_purged` – After a deleted user's EXP log and Inbox have been cleaned up (fires with the user ID)  
- `init_plugin_suite_user_engine_add_exp` – Triggered when adding EXP via hook  
- `init_plugin_suite_user_engine_add_coin` – Triggered when adding Coin via hook  
- `init_plugin_suite_user_engine_coin_changed` – After user's Coin balance changes  
- `init_plugin_suite_user_engine_cash_changed` – After user's Cash balance changes  
- `init_plugin_suite_user_engine_display_name_unlocked` – After an admin lets a member change their display name again
- `init_plugin_suite_user_engine_password_changed` – After a member changed their password in the profile modal
- `init_plugin_suite_user_engine_user_blocked` / `_user_unblocked` – After a member is blocked / unblocked (user ID, admin ID)
- `init_plugin_suite_user_engine_before_login_lock` / `_login_lock_before_form` / `_login_lock_after_form` – Around the Login Lock Page and its forms
- `init_plugin_suite_user_engine_security_event` – A dangerous request was refused (endpoint, action, status, context IDs). The plugin logs nothing; a theme or security plugin can
- `init_plugin_suite_user_engine_before_dashboard_render` – Before `GET /dashboard` renders the dashboard (user ID, page URL)
- `init_plugin_suite_user_engine_personal_data_erased` – After Erase Personal Data cleared a member's data (user ID, result)

### JavaScript events

- `iue:checkin:success` – Fired on `document` after a successful check-in (`event.detail` holds the response, including `streak` and `streak_restored`)  
- `iue:reward:claimed` – After the online reward is claimed  
- `iue:level:up` – After a level-up  
- `iue:balance:change` – After the Coin/Cash balance changes (`event.detail`: `{ coin, cash, changed }`)
- `iue:dashboard:loaded` – After the lazy dashboard replaced its placeholder (`event.detail.dashboard`). Re-run code that needs dashboard elements here

JS API:

- `window.InitUserEngineBalance` – `set()`, `get()`, `refresh()`
- `window.InitUserEngineDashboard` – `load()`, `open()` (both return a Promise of the dashboard element), `isLoaded()`

### PHP helpers

- `init_plugin_suite_user_engine_wallet_change( $user_id, $currency, $delta )` – Atomic Coin/Cash change  
- `init_plugin_suite_user_engine_spend_coin()` / `_spend_cash()` – Charge a price or return `WP_Error`  
- `init_plugin_suite_user_engine_lock_user()` / `_unlock_user()` – Per-user lock for your own balance flows  
- `init_plugin_suite_user_engine_get_balances( $user_id )` – Current Coin and Cash  
- `init_plugin_suite_user_engine_is_display_name_locked( $user_id )` / `_unlock_display_name( $user_id )` – Display name limit status and reset
- `init_plugin_suite_user_engine_block_user( $user_id )` / `_unblock_user( $user_id )` / `_is_user_blocked( $user_id )` – Block a member, unblock, check
- `init_plugin_suite_user_engine_dashboard_page_url()` – Page the member is on while `GET /dashboard` renders (empty on normal page loads), for active menu items in your `dashboard.php`

## Installation

1. Upload to `/wp-content/plugins/init-user-engine`  
2. Activate via WordPress admin  
3. Add `[init_user_engine]` anywhere to get started  
4. Done — the dashboard and all modals load automatically  
5. Optional: enable streak recovery in **Init User Engine → Settings → Streak Recovery**  
6. Optional: set a display name change limit in **Init User Engine → Settings → Display Name**
7. Optional: make the site members-only in **Init User Engine → Login Lock Page**
8. Optional: turn off **Lazy Mini Dashboard** in **Init User Engine → Settings → General** if your theme's JS reads the dashboard on page load and has not been updated for `iue:dashboard:loaded`

## Credits

- Icons: [Material Symbols](https://fonts.google.com/icons) by Google, Apache License 2.0 (full text in [`licenses/material-symbols.txt`](licenses/material-symbols.txt))
- Facebook, X, Google and WhatsApp logos: [Simple Icons](https://simpleicons.org/), CC0 1.0. The logos are trademarks of their owners
- Admin menu icon, plugin icon and banner images: [user-circle](https://www.svgrepo.com/svg/369630/user-circle) from [Teenyicons](https://github.com/teenyicons/teenyicons), Copyright (c) 2020 Anja van Staden, MIT License (full text in [`licenses/teenyicons.txt`](licenses/teenyicons.txt))

## License

GPLv2 or later — open-source, extensible, built for performance.

## Part of Init Plugin Suite

Init User Engine is part of the [Init Plugin Suite](https://en.inithtml.com/init-plugin-suite-minimalist-powerful-and-free-wordpress-plugins/) — a collection of fast, no-bloat plugins built for modern WordPress developers.
