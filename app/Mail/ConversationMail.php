<?php

namespace App\Mail;

class ConversationMail extends BoardMail
{
    public function __construct(
        string $conversationTitle,
        string $sender,
        string $excerpt,
        string $url,
        ?string $unsubscribeUrl = null,
    ) {
        parent::__construct(
            headline: 'New message: '.$conversationTitle,
            intro: $sender.' sent you a message: "'.$excerpt.'"',
            actionUrl: $url,
            actionLabel: 'Open the conversation',
            boardTitle: option('boardTitle'),
            unsubscribeUrl: $unsubscribeUrl,
        );
    }
}
