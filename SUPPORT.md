# Muntada — a short guide for the board owner

Everything below is done from the control panel at `/admin` unless stated.

## Everyday moderation

- **Reports** — members report a post; the report center lists open reports and
  lets you resolve or reject them.
- **Approval queue** — the first few posts of new members are held for approval.
  Approve or delete them here. The number of held posts is set in Options.
- **Warnings** — warn a member from their profile. Warning points add up; at the
  threshold in Options the member is banned automatically.
- **Spam cleaner** — removes all of one member's content and bans them in one step.
- **Moderator log** — every moderation action, who did it and when.

## Members and groups

- **Users** — search, edit, or tick several members and apply an action in bulk
  (activate, ban, lift ban, add to group, remove from group, send an alert).
- **User groups** — create groups, set their banner and colours, and edit
  permissions per group.
- **Promotions** — move members into a group automatically once they reach a
  post count, reaction score or account age. Runs hourly with cron, or press
  "Run now".
- **Trophies** — award badges for milestones; shown on member profiles.

## Content

- **Nodes** — your forums and categories. Drag order is set by the display order
  field. A node can be a forum or a category, and can be private (permission
  controlled).
- **Thread prefixes** — labels members can put in front of a thread title.
- **Reactions** — the reaction set members can use on posts.
- **Notices** — messages shown across the top of the board.

## Appearance

- **Style properties** — accent colour, content width, corner radius, heading
  weight and the default theme, with a live preview. Changes apply board-wide.
- **Options → Appearance** — page sizes and the footer line.

## Email

Options → Email holds the SMTP settings and the switch for notification email.
Members can turn email off for themselves in their account preferences.

## The install is protected

Once installed, `/install` redirects to the board. The upgrade screen only
appears when the version stamp is behind the code.

## If something looks wrong

- Blank page: check `storage/logs/laravel.log`.
- 500 after moving hosts: confirm `storage/` and `bootstrap/cache/` are writable
  and that `APP_URL` matches the domain.
- Email not arriving: send a test from Options → Email; most hosts require the
  from-address to be on your own domain.
