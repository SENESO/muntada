<?php

namespace App\Mail;

class MentionMail extends BoardMail
{
    public function __construct(
        string $threadTitle,
        string $author,
        string $excerpt,
        string $url,
        ?string $unsubscribeUrl = null,
    ) {
        parent::__construct(
            headline: $author.' mentioned you',
            intro: 'You were mentioned in "'.$threadTitle.'": "'.$excerpt.'"',
            actionUrl: $url,
            actionLabel: 'Read the post',
            boardTitle: option('boardTitle'),
            unsubscribeUrl: $unsubscribeUrl,
        );
    }
}
