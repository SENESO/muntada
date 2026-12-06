<?php

namespace App\Support;

use App\Models\Option;
use Illuminate\Support\Facades\Cache;

class OptionRepository
{
    public const DEFAULTS = [
        'boardTitle' => 'Muntada',
        'boardDescription' => 'A modern community platform',
        'boardActive' => true,
        'boardInactiveMessage' => 'The board is temporarily unavailable. Please check back soon.',
        'registrationEnabled' => true,
        'defaultTheme' => 'system', // system, light, dark
        'accentColor' => '#0a84ff',
        'styleContentWidth' => 980,
        'styleCornerRadius' => 14,
        'styleHeadingWeight' => 600,
        'postsPerPage' => 10,
        'threadsPerPage' => 20,
        'conversationsPerPage' => 15,
        'membersPerPage' => 30,
        'alertsPerPage' => 25,
        'firstPostsModerated' => 3,
        'newMemberThreshold' => 5,
        'maxUrlsForNewMembers' => 2,
        'warningBanPoints' => 10,
        'showOnlineUsers' => true,
        'mailNotifications' => true,
        'mailFromAddress' => 'board@example.com',
        'mailFromName' => 'Muntada',
        'mailHost' => '',
        'mailPort' => 587,
        'mailUsername' => '',
        'mailPassword' => '',
        'mailEncryption' => 'tls',
        'allowThreadTags' => true,
        'maxTagsPerThread' => 5,
        'footerCredit' => 'Powered by Muntada',
        'contactEnabled' => true,
        'contactEmail' => 'board@example.com',
    ];

    /** Human labels and sections for the admin options form. */
    public const LABELS = [
        'boardTitle' => ['Board title', 'Board'],
        'boardDescription' => ['Board description', 'Board'],
        'boardActive' => ['Board is open', 'Board'],
        'boardInactiveMessage' => ['Message when the board is closed', 'Board'],
        'registrationEnabled' => ['Registration open', 'Board'],
        'defaultTheme' => ['Default theme', 'Appearance'],
        'accentColor' => ['Accent colour', 'Appearance'],
        'styleContentWidth' => ['Content width (px)', 'Appearance'],
        'styleCornerRadius' => ['Corner radius (px)', 'Appearance'],
        'styleHeadingWeight' => ['Heading weight (400-800)', 'Appearance'],
        'postsPerPage' => ['Posts per page', 'Appearance'],
        'threadsPerPage' => ['Threads per page', 'Appearance'],
        'conversationsPerPage' => ['Conversations per page', 'Appearance'],
        'membersPerPage' => ['Members per page', 'Appearance'],
        'alertsPerPage' => ['Alerts per page', 'Appearance'],
        'footerCredit' => ['Footer credit line', 'Appearance'],
        'contactEnabled' => ['Contact form is open', 'Board'],
        'contactEmail' => ['Email address the contact form writes to', 'Board'],
        'firstPostsModerated' => ['First posts of new members held for approval', 'Spam and moderation'],
        'newMemberThreshold' => ['Posts before a member is no longer new', 'Spam and moderation'],
        'maxUrlsForNewMembers' => ['Links allowed in a new member post', 'Spam and moderation'],
        'warningBanPoints' => ['Warning points that trigger a ban', 'Spam and moderation'],
        'showOnlineUsers' => ['Show who is online', 'Board'],
        'allowThreadTags' => ['Allow thread tags', 'Board'],
        'maxTagsPerThread' => ['Maximum tags per thread', 'Board'],
        'mailNotifications' => ['Send notification email', 'Email'],
        'mailFromAddress' => ['From address', 'Email'],
        'mailFromName' => ['From name', 'Email'],
        'mailHost' => ['SMTP host', 'Email'],
        'mailPort' => ['SMTP port', 'Email'],
        'mailUsername' => ['SMTP username', 'Email'],
        'mailPassword' => ['SMTP password', 'Email'],
        'mailEncryption' => ['SMTP encryption', 'Email'],
    ];

    public function get(string $key): mixed
    {
        try {
            $all = Cache::remember('options:all', 3600, function () {
                return Option::pluck('option_value', 'option_key')->all();
            });
        } catch (\Throwable) {
            // Before installation, or while the database is unreachable, the
            // board runs on its defaults instead of throwing.
            return static::DEFAULTS[$key] ?? null;
        }

        if (array_key_exists($key, $all)) {
            $value = $all[$key];

            return is_array($value) && count($value) === 1 && array_key_exists(0, $value) ? $value[0] : $value;
        }

        return static::DEFAULTS[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        Option::put($key, $value);
        Cache::forget('options:all');
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Option::put($key, $value);
        }
        Cache::forget('options:all');
    }
}
