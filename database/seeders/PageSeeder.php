<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Help pages and policies every board starts with. Existing pages are left
 * alone, so an upgrade never overwrites what the client has edited.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::pages() as $index => $page) {
            Page::firstOrCreate(
                ['slug' => $page['slug']],
                $page + ['position' => $index + 1, 'is_system' => true, 'in_help_index' => true]
            );
        }
    }

    public static function pages(): array
    {
        return [
            [
                'slug' => 'getting-started',
                'title' => 'Getting started',
                'section' => 'help',
                'body' => <<<'TXT'
[h]Welcome[/h]
This is a place to ask questions, share what you are working on and follow the discussions you care about. You can read everything without an account. Posting, following a thread and sending a private message need one.

[h]Finding your way[/h]
The home page lists the forums. A forum holds threads, and a thread holds posts in the order they were written. Pinned threads stay at the top of a forum.
[b]What's new[/b] shows threads with posts you have not read yet, with a link that jumps straight to the first unread post.

[h]Joining a discussion[/h]
Open a forum and choose [b]Post new thread[/b]. Give the thread a clear title and pick a prefix if the forum offers them. To reply, write in the box at the bottom of the thread and choose Post reply.

[h]Following what matters[/h]
Choose [b]Watch[/b] on a thread or a forum to be told about new posts. Alerts appear under the bell in the header, and email notifications follow your account preferences.
TXT,
            ],
            [
                'slug' => 'threads-and-posts',
                'title' => 'Threads, posts and replies',
                'section' => 'help',
                'body' => <<<'TXT'
[h]Writing a post[/h]
The editor takes formatting: bold, italic, underline, links, quotes and lists. Choose Preview to check a post before it goes live. A draft stays in the box until you post it or discard it.

[h]Quoting[/h]
Choose Quote on any post to reply with its text quoted above your answer. Select part of a post first and Quote takes only that part, so long posts do not fill the reply box.

[h]Editing[/h]
You can edit your own posts for a short while after posting. An edited post says that it was edited, and the earlier version stays in the moderation log.

[h]Attachments[/h]
Where a forum allows them, you can attach images and files to a post. Images show inline; other files appear as a download with their name and size.

[h]Reactions and bookmarks[/h]
React to a post to show you found it useful or funny. Bookmark a post or a thread to find it again later from your account.

[h]Being quoted or mentioned[/h]
Type an at sign followed by a member's name to mention them. Mentions and quotes arrive as alerts, so you can answer without watching the whole thread.
TXT,
            ],
            [
                'slug' => 'messages',
                'title' => 'Private messages',
                'section' => 'help',
                'body' => <<<'TXT'
[h]Conversations[/h]
A conversation is a private thread between you and one or more members. Open yours from the envelope in the header or from a member's profile.

[h]Starting one[/h]
Choose New conversation, add one or more recipients, write a title and your message. Unless you switch it off, the people in the conversation can add someone else to it later.

[h]Keeping track[/h]
Star a conversation to keep it at the top of the list. Leave a conversation to stop receiving it; another participant can add you back.

[h]Rules[/h]
Private messages follow the same rules as public posts. If someone breaks them, report the conversation to the moderators rather than answering in kind.
TXT,
            ],
            [
                'slug' => 'account-and-security',
                'title' => 'Your account and security',
                'section' => 'help',
                'body' => <<<'TXT'
[h]Your account[/h]
Your account page holds your profile, preferences, alerts and security settings.

[h]Password[/h]
Choose a password you do not use anywhere else. You can change it on this account page at any time.

[h]Email address[/h]
Your email address signs you in, resets your password and carries notifications. Changing it needs confirmation from the new address.

[h]Two-step verification[/h]
Under Account, then Security you can turn on two-step verification. You need an authenticator app on your phone: it shows a six-digit code that changes every 30 seconds, and you enter that code after your password when you sign in. You are given ten recovery codes when you turn it on. Each works once, so keep them somewhere you can reach without your phone.

[h]Trusted devices[/h]
When you enter a code you can tick "trust this device" and the forum will not ask for a code on that browser for 30 days. Account, then Security lists those devices; revoke one there and it is asked for a code again.

[h]Recent sign-ins[/h]
The same Security page lists your recent sign-ins with the time, the address and the browser. If you see one you do not recognise, change your password and revoke the devices you do not know.

[h]Leaving[/h]
Ask an administrator to close your account. Posts you made stay in the forum unless you ask for them to be removed.
TXT,
            ],
            [
                'slug' => 'rules',
                'title' => 'House rules',
                'section' => 'help',
                'body' => <<<'TXT'
[h]Keeping this a good place[/h]
These are the house rules. Moderators apply them, and the Terms of service set out the formal side.

[list]
[*]Be civil. Argue with the point, not the person.
[*]No harassment, hate speech, threats or personal attacks.
[*]No spam, undisclosed advertising or referral links.
[*]Post in the forum that fits the subject and keep threads on topic.
[*]Do not post anyone else's private information.
[*]Do not post material you have no right to share.
[*]One account per person.
[/list]

[h]When a rule is broken[/h]
A moderator may edit or remove a post, send a warning, or suspend an account. Warnings carry points, and enough points suspend an account for a while. You can ask a moderator to look at a decision again.
TXT,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms of service',
                'section' => 'legal',
                'body' => <<<'TXT'
[h]1. Who we are[/h]
This forum is run by the organisation named on the contact page. In these terms "we" and "us" mean that organisation, and "you" means the person using the forum.

[h]2. Using the forum[/h]
You may read the forum without an account. Posting needs an account, and you must give accurate details and keep your password to yourself. You are responsible for what is posted from your account.

[h]3. Your content[/h]
You keep the copyright in what you post. By posting, you give us a non-exclusive licence to store, display and back up that content while it is on the forum, and to show it to other users in the ways the forum normally works. You confirm you have the right to post what you post.

[h]4. What is not allowed[/h]
Do not post anything unlawful, threatening, harassing, hateful, defamatory or invasive of another person's privacy. Do not post spam or undisclosed advertising, break into another account, scrape the forum, or attempt to overload it. Do not post material that infringes copyright or other rights.

[h]5. Moderation[/h]
Moderators may edit, move or remove content, and may warn, suspend or close an account that breaks these terms or the house rules. We keep a log of moderation decisions. If you think a decision was wrong, write to us through the contact page.

[h]6. Availability[/h]
We aim to keep the forum running, but we do not promise uninterrupted service. We may change, suspend or close the forum, and will give reasonable notice where we can.

[h]7. Liability[/h]
The forum is provided as it is. To the extent the law allows, we are not liable for indirect or consequential losses, or for content posted by users. Nothing in these terms limits liability that cannot be limited by law.

[h]8. Closing your account[/h]
You can ask us to close your account at any time. We may suspend or close an account that breaks these terms.

[h]9. Changes[/h]
We may update these terms. The date on this page shows the current version, and continuing to use the forum after a change means you accept it.

[h]10. Contact[/h]
Questions about these terms go through the contact page.
TXT,
            ],
            [
                'slug' => 'privacy',
                'title' => 'Privacy policy',
                'section' => 'legal',
                'body' => <<<'TXT'
[h]What we collect[/h]
Account details you give us: your username, email address, a hashed password, and anything you add to your profile. Content you post: threads, posts, private messages, attachments and reactions. Technical records: IP address, browser and device type, times of sign-in and pages requested, kept in server and moderation logs. Preferences: your notification and privacy settings.

[h]Why we keep it[/h]
To run your account and show the forum to you; to send the notifications you asked for; to keep the forum safe, including checks for spam and abuse; and to understand how the forum is used so we can improve it.

[h]Cookies[/h]
We use a small number of cookies and similar storage: a session cookie that keeps you signed in, a remember-me cookie if you ask to stay signed in, a security token cookie that protects forms, and a cookie that remembers whether you chose the light or the dark theme. We do not use advertising cookies.

[h]Who sees it[/h]
Moderators and administrators can see your account details, your posts, and the technical records needed to moderate. Other members see what you post and whatever your profile shows. We do not sell personal data. We share it with the hosting and email providers that run the forum, and with authorities where the law requires it.

[h]How long we keep it[/h]
Account data is kept while your account is open. Posts stay after an account is closed unless you ask for them to be removed. Logs are kept for a limited period and then deleted. Backups are kept on a rolling basis.

[h]Your choices[/h]
You can see and change your details in your account, download your posts, turn notifications off, and ask us to correct or delete your data. Where the law gives you the right, you can object to processing or ask for your data in a portable format. Write to us through the contact page and we will answer within the time the law allows.

[h]Security[/h]
Passwords are stored hashed, sign-in is rate limited against guessing, and access to the server is limited to the people who run the forum. No system is perfect; tell us at once if you think someone else has your account.

[h]Children[/h]
The forum is not intended for children below the age set by the data law where you live, and we do not knowingly keep their data.

[h]Changes and contact[/h]
We update this page when our practices change. Questions go through the contact page.
TXT,
            ],
        ];
    }
}
