<?php

namespace App\Mail;

class ThreadReplyMail extends BoardMail
{
    public function __construct(
        string $threadTitle,
        string $replier,
        string $excerpt,
        string $url,
        ?string $unsubscribeUrl = null,
    ) {
        parent::__construct(
            headline: 'New reply: '.$threadTitle,
            intro: $replier.' replied to a thread you are watching: "'.$excerpt.'"',
            actionUrl: $url,
            actionLabel: 'View the reply',
            boardTitle: option('boardTitle'),
            unsubscribeUrl: $unsubscribeUrl,
        );
    }
}
