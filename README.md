# Muntada

A complete, self-hosted forum: boards and threads, conversations, search, moderation and an admin area, built with Laravel and plain Blade, CSS and JavaScript with no build step.

![The board home](docs/screenshots/board-home.png)

Muntada is a forum script you install on your own hosting. One database, one folder, an installer that walks you through it, and an admin area that covers everything from node order to the wording of the templates.

## What it does

**Reading and posting.** Categories and forums with optional sub-forums, thread prefixes, sticky and locked threads, polls, attachments, and a rich text editor with quotes and `@mentions`. Posts can be edited with an edit history, quoted with the original kept in the reply, reacted to with six reactions, reported, and moderated inline.

**Finding things.** Search across threads and posts, inside a single thread, and by author. Read state is tracked per member, so a thread knows what you have already seen, "go to first unread" lands on the right post, and **What's new** collects the threads you have not read.

**People.** Profiles with activity, profile posts and reactions, followers and ignored members, member cards on hover, alerts and watched threads and forums, private conversations with multiple participants, and account settings for signature, timezone, and privacy.

**Running the board.** A moderation queue and report center, warnings with points and automatic bans, user groups and per-node permissions, promotions, trophies, notices, email bans, an admin log, and board statistics.

**Signing in safely.** Two-step verification with an authenticator app, ten single-use recovery codes, trusted devices for 30 days, and a sign-in history on the account page.

**Written pages.** Help centre with guides and policies (terms of service and privacy policy), a contact form that reaches the admin area, and an RSS feed and sitemap.

**Making it yours.** Style properties for accent colour, content width, corner radius, heading weight and the default light or dark theme, plus a template editor in the admin area: every one of the 102 templates can be edited from the browser, is refused if it would not compile, and can be reverted to the shipped version.

## Screenshots

| | |
| --- | --- |
| **A forum** ![A forum](docs/screenshots/forum.png) | **A thread with replies** ![A thread](docs/screenshots/thread.png) |
| **What's new** ![What's new](docs/screenshots/whats-new.png) | **Search** ![Search](docs/screenshots/search.png) |
| **A profile** ![A profile](docs/screenshots/profile.png) | **Private conversations** ![Conversations](docs/screenshots/conversations.png) |
| **Account security and two-step verification** ![Security](docs/screenshots/security.png) | **The help centre** ![Help](docs/screenshots/help.png) |

**The admin dashboard**

![The admin dashboard](docs/screenshots/admin.png)

**On a phone**: the same board at 390px wide.

| | |
| --- | --- |
| ![Board home on a phone](docs/screenshots/mobile-home.png) | ![A thread on a phone](docs/screenshots/mobile-thread.png) |

## Stack

- PHP 8.4
- Laravel 13
- MySQL 8.0 (MariaDB 10.6 and later also work)
- Blade templates and hand-written CSS and JavaScript in `public/assets`, with no Node, no build step and no compiled assets

Requirements in full: PHP 8.4 with the `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` and `curl` extensions, MySQL 8.0, and a web server that can serve `public/`.

## Installing

1. Upload the application folder to your host and point the document root at `public/`.
2. Create an empty MySQL database and a user that can write to it.
3. Open the site in a browser. The installer checks the server, asks for the database details and an administrator account, and finishes.
4. Sign in at `/admin` and set the board title, the node structure and the mail settings.

The full walkthrough, including how to upgrade an existing install, is in [INSTALL.md](INSTALL.md). Day-to-day moderation and admin tasks are covered in [SUPPORT.md](SUPPORT.md).

## Running the tests

```
php artisan test
```

The suite covers the board end to end (posting, permissions, moderation, search, read state, conversations, alerts, two-step verification, the template editor and the installer) and it runs against a real MySQL database.

## Version

1.0.2

## Rights

The source is published for viewing. All rights reserved.
