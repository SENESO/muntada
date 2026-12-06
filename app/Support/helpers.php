<?php

use App\Models\Node;
use App\Services\BbCodeParser;
use App\Services\PermissionService;
use App\Support\OptionRepository;

function option(string $key): mixed
{
    return app(OptionRepository::class)->get($key);
}

function user_perm(string $permissionId): bool|int
{
    return app(PermissionService::class)->globalValue(auth()->user(), $permissionId);
}

function node_perm(Node $node, string $permissionId): bool|int
{
    return app(PermissionService::class)->nodeValue(auth()->user(), $node, $permissionId);
}

function bbcode(string $text, array $attachments = []): string
{
    return app(BbCodeParser::class)->render($text, $attachments);
}

function bbtext(string $text): string
{
    return app(BbCodeParser::class)->toPlainText($text);
}
