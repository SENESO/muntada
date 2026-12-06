@extends('layouts.app')

@section('title', $thread->title)
@section('meta')
    <meta property="og:title" content="{{ $thread->title }}">
    <meta property="og:type" content="article">
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'DiscussionForumPosting',
        'headline' => $thread->title,
        'author' => ['@type' => 'Person', 'name' => $thread->username],
        'datePublished' => $thread->created_at->toIso8601String(),
        'interactionStatistic' => ['@type' => 'InteractionCounter', 'userInteractionCount' => $thread->reply_count],
    ], JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@section('content')
@php
    $crumbs = [];
    $cursor = $thread->node;
    $chain = [];
    while ($cursor) { array_unshift($chain, $cursor); $cursor = $cursor->parent; }
    foreach ($chain as $n) { $crumbs[] = ['title' => $n->title, 'url' => $n->url()]; }
    $crumbs[] = ['title' => $thread->title, 'url' => $thread->url()];
@endphp
@include('partials.breadcrumbs', ['crumbs' => $crumbs])

<div class="pageHeader">
    <h1>
        @if($thread->sticky)<x-icon name="pin" /> @endif
        @if(!$thread->discussion_open)<x-icon name="lock" /> @endif
        @if($thread->prefix)<span class="label {{ $thread->prefix->css_class }}">{{ $thread->prefix->title }}</span>@endif
        {{ $thread->title }}
    </h1>
    <div class="pageHeader-actions">
        @auth
            @if($watching)
                <form method="POST" action="{{ route('threads.unwatch', $thread) }}">@csrf @method('DELETE')
                    <button class="button button--small">Unwatch</button>
                </form>
            @else
                <form method="POST" action="{{ route('threads.watch', $thread) }}">@csrf
                    <button class="button button--small"><x-icon name="eye" /> Watch</button>
                </form>
            @endif
        @endauth
        @php $canEditThread = auth()->check() && (($thread->user_id === auth()->id() && node_perm($thread->node, 'editThreadBySelf')) || node_perm($thread->node, 'editAnyThread')); @endphp
        @if($canEditThread)
            <a href="{{ route('threads.edit', $thread) }}" class="button button--small"><x-icon name="pencil" /> Edit thread</a>
        @endif
        @perm('search')
            <a href="{{ route('search.index', ['thread' => $thread->id]) }}" class="button button--small"><x-icon name="search" /> Search this thread</a>
        @endperm
        @auth
            <form method="POST" action="{{ route('threads.mark-unread', $thread) }}">@csrf
                <button class="button button--small" title="Mark this thread unread so it stands out again">Mark unread</button>
            </form>
        @endauth
        @nodeperm($thread->node, 'manageAnyThread')
            <div class="dropdown">
                <button class="button button--small" data-dropdown-toggle><x-icon name="sliders" /> Moderation ▾</button>
                <div class="dropdown-menu" style="right:0;left:auto;">
                    <form method="POST" action="{{ route('threads.moderate', [$thread, 'lock']) }}">@csrf<button><x-icon name="lock" /> {{ $thread->discussion_open ? 'Lock thread' : 'Unlock thread' }}</button></form>
                    <form method="POST" action="{{ route('threads.moderate', [$thread, 'stick']) }}">@csrf<button><x-icon name="pin" /> {{ $thread->sticky ? 'Unstick thread' : 'Stick thread' }}</button></form>
                    <a href="{{ route('threads.move', $thread) }}"><x-icon name="arrow-right" /> Move thread</a>
                    <a href="{{ route('threads.merge', $thread) }}"><x-icon name="merge" /> Merge thread</a>
                    @nodeperm($thread->node, 'deleteAnyPost')
                        @if($thread->discussion_state === 'deleted')
                            <form method="POST" action="{{ route('threads.moderate', [$thread, 'approve']) }}">@csrf<button><x-icon name="restore" /> Restore thread</button></form>
                            <form method="POST" action="{{ route('threads.moderate', [$thread, 'hard_delete']) }}" onsubmit="return confirm('Permanently delete this thread? This cannot be undone.')">@csrf<button style="color:var(--danger);"><x-icon name="trash" /> Delete permanently</button></form>
                        @else
                            <form method="POST" action="{{ route('threads.moderate', [$thread, 'delete']) }}">@csrf<button style="color:var(--danger);"><x-icon name="trash" /> Delete thread</button></form>
                        @endif
                    @endnodeperm
                    @if($thread->discussion_state === 'moderated')
                        <form method="POST" action="{{ route('threads.moderate', [$thread, 'approve']) }}">@csrf<button><x-icon name="check" /> Approve thread</button></form>
                    @endif
                </div>
            </div>
        @endnodeperm
    </div>
</div>

@if($thread->tags->isNotEmpty())
    <div style="margin-bottom:12px;">
        @foreach($thread->tags as $tag)
            <a href="{{ route('search.index', ['tag' => $tag->tag]) }}" class="label label--gray"><x-icon name="tag" /> {{ $tag->tag }}</a>
        @endforeach
    </div>
@endif

@if($thread->poll)
    @include('threads._poll', ['poll' => $thread->poll, 'myVotes' => $myVotes, 'thread' => $thread])
@endif

@php
    $canInlineMod = auth()->check() && (node_perm($thread->node, 'deleteAnyPost') || node_perm($thread->node, 'approveUnapprove'));
@endphp
<div class="block threadPosts">
    @if($canInlineMod)
        <div class="block-header inlineModHeader">
            <label class="inlineModSelectAll">
                <input type="checkbox" data-inline-select-all> Select all posts
            </label>
            <span class="inlineModHint">Tick posts to moderate them here</span>
        </div>
    @endif
    @foreach($posts as $post)
        @php
            $postAttachments = $attachments->get($post->id, collect());
            $postReactions = $reactions->get($post->id, collect());
            $isIgnored = in_array($post->user_id, $ignored);
        @endphp
        <div class="threadRow postRow" id="post-{{ $post->id }}" style="{{ $post->message_state !== 'visible' ? 'opacity:0.75;' : '' }}">
            <div class="message-user">
                <a href="{{ route('members.show', ['user' => $post->user_id, 'slug' => $post->username]) }}">
                    <img src="{{ $post->user?->avatarUrl() }}" class="avatar" alt="">
                </a>
                <div class="message-userName">
                    <a href="{{ route('members.show', ['user' => $post->user_id, 'slug' => $post->username]) }}" style="color:inherit;{{ optional($post->user?->primaryGroup)->username_css }}">{{ $post->username }}</a>
                </div>
                @if($post->user)
                    <div class="message-userTitle">{{ $post->user->displayTitle() }}</div>
                    @php $banner = $post->user->primaryGroup?->banner_text ?? $post->user->groups->sortByDesc('display_style_priority')->first()?->banner_text; @endphp
                    @if($banner)
                        @php $bannerClass = $post->user->primaryGroup?->banner_text ? $post->user->primaryGroup->banner_class : $post->user->groups->sortByDesc('display_style_priority')->first()->banner_class; @endphp
                        <div><span class="message-userBanner {{ $bannerClass }}">{{ $banner }}</span></div>
                    @endif
                    <div class="message-userStats">
                        {{ number_format($post->user->message_count) }} messages<br>
                        {{ number_format($post->user->reaction_score) }} points
                    </div>
                @endif
            </div>
            <div class="message-content">
                <div class="message-header">
                    <span class="message-headerMeta">
                        @if($canInlineMod && $post->position > 0 && $post->message_state !== 'deleted')
                            <input type="checkbox" class="inlineModCheck" data-inline-select value="{{ $post->id }}" aria-label="Select post #{{ $post->position + 1 }} by {{ $post->username }}">
                        @endif
                        #{{ $post->position + 1 }} · {{ $post->created_at->format('M j, Y · g:i A') }}
                    </span>
                    <span>
                        @if($post->message_state === 'moderated')<span class="label label--orange">Awaiting approval</span>@endif
                        @if($post->message_state === 'deleted')<span class="label label--red">Deleted</span>@endif
                        @if($post->last_edited_at)<span title="Edited {{ $post->last_edited_at->diffForHumans() }}"><x-icon name="pencil" /> edited</span>@endif
                    </span>
                </div>

                @if($isIgnored && $post->message_state === 'visible')
                    <div class="message-body" style="color:var(--text-tertiary);font-style:italic;">
                        You are ignoring {{ $post->username }}.
                        <a href="#" onclick="document.getElementById('ignored-{{ $post->id }}').style.display='block';this.parentNode.style.display='none';return false;">Show anyway</a>
                    </div>
                    <div id="ignored-{{ $post->id }}" style="display:none;">
                @endif

                @if($post->message_state === 'deleted' && !node_perm($thread->node, 'viewDeleted'))
                    <div class="message-body" style="color:var(--text-tertiary);font-style:italic;">This message has been deleted.</div>
                @else
                    <div class="message-body">{!! bbcode($post->message, $postAttachments->all()) !!}</div>

                    @php $unattached = $postAttachments->filter(fn ($a) => !str_contains($post->message, '[attach='.$a->id.']')); @endphp
                    @if($unattached->isNotEmpty())
                        <div class="message-attachments">
                            @foreach($unattached as $attachment)
                                @if($attachment->is_image)
                                    <a href="{{ $attachment->url() }}" target="_blank"><img src="{{ $attachment->url() }}" style="max-width:180px;max-height:120px;border-radius:9px;" alt="{{ $attachment->filename }}"></a>
                                @else
                                    <a class="attachment-file" href="{{ $attachment->url() }}"><x-icon name="paperclip" /> {{ $attachment->filename }} <span style="color:var(--text-tertiary);">({{ number_format($attachment->size / 1024, 1) }} KB)</span></a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endif

                @if($post->user?->signature && $post->message_state === 'visible' && user_perm('useSignature'))
                    <div class="message-signature">{!! bbcode($post->user->signature) !!}</div>
                @endif

                @if($isIgnored && $post->message_state === 'visible')
                    </div>
                @endif

                <div class="message-footer">
                    <div class="message-reactions">
                        @foreach($postReactions->groupBy('reaction_id') as $reactionId => $group)
                            @php $mineReaction = auth()->check() && $group->contains('user_id', auth()->id()); @endphp
                            <span class="reactionChip {{ $mineReaction ? 'is-mine' : '' }}" title="{{ $group->map(fn ($r) => $r->user->username)->join(', ') }}">
                                <x-reaction :reaction="$group->first()->reaction" :size="16" />
                                <span class="reactionChip-count">{{ $group->count() }}</span>
                            </span>
                        @endforeach
                        @if($postReactions->isNotEmpty())
                            <a href="{{ route('posts.reactions', $post) }}" style="font-size:12px;color:var(--text-tertiary);align-self:center;">details</a>
                        @endif
                    </div>

                    @if($post->message_state === 'deleted')
                        @auth
                            @nodeperm($thread->node, 'deleteAnyPost')
                                <form method="POST" action="{{ route('posts.restore', $post) }}" style="display:inline;">@csrf
                                    <button class="message-action"><x-icon name="restore" /> Restore</button>
                                </form>
                                <form method="POST" action="{{ route('posts.destroy', $post) }}" style="display:inline;" onsubmit="return confirm('Permanently delete?')">@csrf @method('DELETE')
                                    <input type="hidden" name="hard" value="1">
                                    <button class="message-action" style="color:var(--danger);">Delete permanently</button>
                                </form>
                            @endnodeperm
                            <span class="message-action" style="cursor:default;">This post was removed.</span>
                        @endauth
                    @else
                    @auth
                        @nodeperm($thread->node, 'react')
                            <div class="reactionWrap" data-reaction-menu>
                                <button class="message-action" data-reaction-toggle><img src="{{ \App\Models\Reaction::assetUrlFor('like') }}" alt="" class="reactionArt" width="16" height="16" style="width:16px;height:16px;" decoding="async"> Like</button>
                                <div class="reactionMenu">
                                    @foreach(\App\Models\Reaction::where('active', true)->orderBy('display_order')->get() as $reaction)
                                        <button data-react-url="{{ route('posts.react', $post) }}" data-reaction-id="{{ $reaction->id }}" title="{{ $reaction->title }}"><x-reaction :reaction="$reaction" :size="20" /></button>
                                    @endforeach
                                </div>
                            </div>
                        @endnodeperm
                        @nodeperm($thread->node, 'postReply')
                            @if($thread->discussion_open || node_perm($thread->node, 'lockThread'))
                                <button class="message-action" data-quote-url="{{ route('posts.quote', $post) }}" data-quote-id="{{ $post->id }}" aria-pressed="false" title="Quote this post"><x-icon name="quote" /><span data-quote-label>+ Quote</span></button>
                            @endif
                        @endnodeperm
                        @if(auth()->id() === $post->user_id ? node_perm($thread->node, 'editOwnPost') : node_perm($thread->node, 'editAnyPost'))
                            <a class="message-action" href="{{ route('posts.edit', $post) }}"><x-icon name="pencil" /> Edit</a>
                        @endif
                        @if(auth()->id() === $post->user_id ? node_perm($thread->node, 'deleteOwnPost') : node_perm($thread->node, 'deleteAnyPost'))
                            @if($post->message_state !== 'deleted')
                                <form method="POST" action="{{ route('posts.destroy', $post) }}" style="display:inline;" onsubmit="return confirm('Delete this post?')">@csrf @method('DELETE')
                                    <button class="message-action"><x-icon name="trash" /> Delete</button>
                                </form>
                            @endif
                        @endif
                        @nodeperm($thread->node, 'deleteAnyPost')
                            @if($post->message_state === 'deleted')
                                <form method="POST" action="{{ route('posts.restore', $post) }}" style="display:inline;">@csrf
                                    <button class="message-action"><x-icon name="restore" /> Restore</button>
                                </form>
                                <form method="POST" action="{{ route('posts.destroy', $post) }}" style="display:inline;" onsubmit="return confirm('Permanently delete?')">@csrf @method('DELETE')
                                    <input type="hidden" name="hard" value="1">
                                    <button class="message-action" style="color:var(--danger);">Delete permanently</button>
                                </form>
                            @endif
                            @if($post->message_state === 'moderated')
                                <form method="POST" action="{{ route('posts.restore', $post) }}" style="display:inline;">@csrf
                                    <button class="message-action"><x-icon name="check" /> Approve</button>
                                </form>
                            @endif
                        @endnodeperm
                        @perm('reportContent')
                            <a class="message-action" href="{{ route('posts.report', $post) }}"><x-icon name="flag" /> Report</a>
                        @endperm
                        <form method="POST" action="{{ route('posts.bookmark', $post) }}" style="display:inline;">@csrf
                            <button class="message-action"><x-icon name="bookmark" /></button>
                        </form>
                        @nodeperm($thread->node, 'warn')
                            @if($post->user_id !== auth()->id())
                                <a class="message-action" href="{{ route('members.warn', $post->user_id) }}?post={{ $post->id }}"><x-icon name="warning" /> Warn</a>
                            @endif
                        @endnodeperm
                        @perm('viewIps')
                            <button class="message-action" onclick="fetch('{{ route('posts.ip', $post) }}',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>alert('IP: '+d.ip))"><x-icon name="globe" /> IP</button>
                        @endperm
                    @endauth
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

{{ $posts->links('partials.pagination') }}

@if($canInlineMod)
    <div class="inlineModBar" data-inline-bar data-inline-url="{{ route('threads.inline-mod', $thread) }}" hidden>
        <span class="inlineModCount"><strong data-inline-count>0</strong> selected</span>
        <div class="inlineModActions">
            @nodeperm($thread->node, 'approveUnapprove')
                <button type="button" class="button button--small" data-inline-action="approve">Approve</button>
            @endnodeperm
            @nodeperm($thread->node, 'deleteAnyPost')
                <button type="button" class="button button--small button--danger" data-inline-action="delete">Delete</button>
            @endnodeperm
            <button type="button" class="button button--small" data-inline-clear>Clear</button>
        </div>
    </div>
@endif

@auth
    @if(($thread->discussion_open || node_perm($thread->node, 'lockThread')) && node_perm($thread->node, 'postReply') && $thread->discussion_state !== 'deleted')
        <div class="block" style="margin-top:20px;">
            <div class="block-header">Reply to this thread</div>
            <div class="block-body">
                <form method="POST" action="{{ route('threads.reply', $thread) }}">
                    @csrf
                    @include('partials.editor', [
                        'textareaId' => 'quickReply',
                        'value' => old('message', $draft?->message),
                        'draftType' => 'post',
                        'draftKey' => 'thread:'.$thread->id,
                    ])
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;flex-wrap:wrap;gap:8px;">
                        <label style="font-size:13.5px;color:var(--text-secondary);">
                            <input type="checkbox" name="watch" value="1" {{ $watching ? 'checked' : '' }}> Watch this thread
                        </label>
                        <div style="display:flex;gap:8px;">
                            <button type="button" class="button button--small" data-insert-quotes><span>Insert quotes (<span class="quoteCount">0</span>)</span></button>
                            <button class="button button--primary">Post reply</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @elseif(!$thread->discussion_open)
        <div class="flash" style="background:var(--fill);color:var(--text-secondary);"><x-icon name="lock" /> This thread is locked. Replies are closed.</div>
    @endif
@endauth
@guest
    <div class="block"><div class="block-body" style="text-align:center;">
        <a href="{{ route('login') }}" class="button button--primary">Log in</a>
        <a href="{{ route('register') }}" class="button">Register</a>
        <span style="color:var(--text-secondary);font-size:13.5px;margin-left:8px;">to join the conversation</span>
    </div></div>
@endguest
@endsection
