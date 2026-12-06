@extends('layouts.app')
@section('title', $member->username)
@section('content')
<div class="block" style="margin-top:14px;">
    <div class="profileHeader @if($member->coverUrl()) has-cover @endif" @if($member->coverUrl()) style="--cover: url('{{ $member->coverUrl() }}')" @endif>
        <img src="{{ $member->avatarUrl() }}" class="avatar avatar--large" alt="">
        <div class="profileHeader-main">
            <div class="profileHeader-name" style="{{ optional($member->primaryGroup)->username_css }}">{{ $member->username }}</div>
            <div class="profileHeader-meta">
                {{ $member->displayTitle() }}
                @if($member->is_banned) · <span class="label label--red">Banned</span> @endif
                @if($member->location) · <x-icon name="map-pin" /> {{ $member->location }} @endif
            </div>
            @if($member->about)
                <p class="profileHeader-about">{{ $member->about }}</p>
            @endif
            <div class="profileHeader-stats">
                <div class="profileStat"><span class="profileStat-value">{{ number_format($member->message_count) }}</span><span class="profileStat-label">Messages</span></div>
                <div class="profileStat"><span class="profileStat-value">{{ number_format($member->reaction_score) }}</span><span class="profileStat-label">Reaction score</span></div>
                <div class="profileStat"><span class="profileStat-value">{{ number_format($trophies->sum(fn ($award) => $award->trophy->points ?? 0)) }}</span><span class="profileStat-label">Trophy points</span></div>
                <div class="profileStat"><span class="profileStat-value">{{ $member->created_at->format('M j, Y') }}</span><span class="profileStat-label">Joined</span></div>
                @if($member->last_activity_at)
                    <div class="profileStat"><span class="profileStat-value">{{ $member->last_activity_at->diffForHumans(short: true) }}</span><span class="profileStat-label">Last seen</span></div>
                @endif
            </div>
            @if($trophies->isNotEmpty())
                <div class="profileHeader-trophies">
                    @foreach($trophies as $award)
                        <span class="label" title="{{ $award->trophy->description }}"><x-icon name="trophy" /> {{ $award->trophy->title }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="profileHeader-actions">
            @auth
                @if($member->id !== auth()->id())
                    @if($isFollowing)
                        <form method="POST" action="{{ route('members.unfollow', $member) }}">@csrf @method('DELETE')<button class="button button--small">Following <x-icon name="check" /></button></form>
                    @else
                        <form method="POST" action="{{ route('members.follow', $member) }}">@csrf<button class="button button--small button--primary">Follow</button></form>
                    @endif
                    @perm('startConversation')
                        <form method="POST" action="{{ route('conversations.store') }}">
                            @csrf
                            <input type="hidden" name="recipients" value="{{ $member->username }}">
                            <input type="hidden" name="title" value="Hi {{ $member->username }}">
                            <button class="button button--small" formaction="{{ route('conversations.create') }}" formmethod="GET"><x-icon name="envelope" /> Message</button>
                        </form>
                    @endperm
                    <details class="headerTools">
                        <summary class="button button--small" aria-label="Member tools"><x-icon name="sliders" /> Tools</summary>
                        <div class="headerTools-panel">
                            @if($isIgnoring)
                                <form method="POST" action="{{ route('members.unignore', $member) }}">@csrf @method('DELETE')<button class="button button--small">Unignore</button></form>
                            @else
                                <form method="POST" action="{{ route('members.ignore', $member) }}">@csrf<button class="button button--small">Ignore</button></form>
                            @endif
                            @perm('warn')
                                <a href="{{ route('members.warn', $member) }}" class="button button--small"><x-icon name="warning" /> Warn</a>
                                @if($member->is_banned)
                                    <form method="POST" action="{{ route('members.unban', $member) }}">@csrf @method('DELETE')<button class="button button--small">Unban</button></form>
                                @else
                                    <form method="POST" action="{{ route('members.ban', $member) }}" onsubmit="return confirm('Ban {{ $member->username }}?')">@csrf<button class="button button--small button--danger">Ban</button></form>
                                @endif
                            @endperm
                            @perm('spamClean')
                                <form method="POST" action="{{ route('members.spam-clean', $member) }}" onsubmit="return confirm('Delete all content by {{ $member->username }} and ban them?')">@csrf<button class="button button--small button--danger"><x-icon name="sparkles" /> Spam clean</button></form>
                            @endperm
                            @if(auth()->user()->is_admin)
                                <a href="{{ route('admin.users.edit', $member) }}" class="button button--small">Edit in admin</a>
                            @endif
                        </div>
                    </details>
                @else
                    <a href="{{ route('account.index') }}" class="button button--small">Edit profile</a>
                @endif
            @endauth
        </div>
    </div>
    <div class="tabs">
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'activity']) }}" class="{{ $tab === 'activity' ? 'is-active' : '' }}">Latest activity</a>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'posts']) }}" class="{{ $tab === 'posts' ? 'is-active' : '' }}">Profile posts</a>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'threads']) }}" class="{{ $tab === 'threads' ? 'is-active' : '' }}">Postings</a>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'about']) }}" class="{{ $tab === 'about' ? 'is-active' : '' }}">About</a>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'followers']) }}" class="{{ $tab === 'followers' ? 'is-active' : '' }}">Followers ({{ $member->followers()->count() }})</a>
        <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'following']) }}" class="{{ $tab === 'following' ? 'is-active' : '' }}">Following ({{ $member->following()->count() }})</a>
        @if(!is_null($warningsCount))
            <a href="{{ route('members.warnings', $member) }}">Warnings ({{ $warningsCount }})</a>
        @endif
    </div>


    @if($tab === 'activity')
        @forelse($activity as $row)
            @if($row->kind === 'post')
                <div class="memberRow" style="align-items:flex-start;">
                    <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
                    <div class="memberRow-main">
                        <div style="color:var(--text-tertiary);font-size:12px;">Replied to <a href="{{ $row->post->thread?->url() }}">{{ $row->post->thread?->title }}</a> · {{ $row->at->diffForHumans() }}</div>
                        <div style="margin-top:4px;"><a href="{{ route('posts.show', ['post' => $row->post->id]) }}" style="color:inherit;">{!! bbtext(\Illuminate\Support\Str::limit($row->post->message, 300)) !!}</a></div>
                    </div>
                </div>
            @else
                <div class="memberRow" style="align-items:flex-start;">
                    <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
                    <div class="memberRow-main">
                        <div style="color:var(--text-tertiary);font-size:12px;">Wrote on their own profile · {{ $row->at->diffForHumans() }}</div>
                        <div style="margin-top:4px;"><a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'posts']) }}#profile-post-{{ $row->profilePost->id }}" style="color:inherit;">{!! bbtext(\Illuminate\Support\Str::limit($row->profilePost->message, 300)) !!}</a></div>
                    </div>
                </div>
            @endif
        @empty
            <div class="emptyState">No activity yet.</div>
        @endforelse
    @elseif($tab === 'posts' && $profilePosts)
        @auth
            @if($canPostOnWall)
                <div class="block-body" style="border-bottom:1px solid var(--separator);">
                    <form method="POST" action="{{ route('profile-posts.store', $member) }}">
                        @csrf
                        <textarea name="message" maxlength="1000" placeholder="Write something on {{ $member->username }}'s profile…" style="min-height:60px;"></textarea>
                        @error('message')<div class="formHint" style="color:var(--danger);margin-top:6px;">{{ $message }}</div>@enderror
                        <div style="margin-top:8px;text-align:right;"><button class="button button--small button--primary">Post</button></div>
                    </form>
                </div>
            @else
                <div class="block-body" style="border-bottom:1px solid var(--separator);">
                    <p class="formHint">{{ $member->username }} is not accepting profile posts from you.</p>
                </div>
            @endif
        @endauth
        @php
            $activeReactions = \App\Models\Reaction::where('active', true)->orderBy('display_order')->get();
            $viewer = auth()->user();
            $wallUrl = route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'posts']);
        @endphp
        @forelse($profilePosts as $profilePost)
            @php
                $canDeletePost = $viewer && ($viewer->id === $profilePost->user_id || $viewer->id === $profilePost->profile_user_id || $viewer->is_admin || user_perm('deleteAnyProfilePost'));
                $canEditPost = $viewer && (($viewer->id === $profilePost->user_id && user_perm('editProfile')) || user_perm('editAnyProfilePost') || $viewer->is_admin);
                $visibleComments = $profilePost->comments->where('message_state', 'visible')->values();
                $extraComments = $visibleComments->slice(3);
            @endphp
            <div class="memberRow" id="profile-post-{{ $profilePost->id }}" style="align-items:flex-start;">
                <img src="{{ $profilePost->user->avatarUrl() }}" class="avatar" alt="">
                <div class="memberRow-main">
                    <div><strong>{{ $profilePost->username }}</strong> <span style="color:var(--text-tertiary);font-size:12px;">{{ $profilePost->created_at->diffForHumans() }}@if($profilePost->edited_at) · edited {{ $profilePost->edited_at->diffForHumans() }}@endif</span></div>
                    <div style="margin:4px 0;">{!! bbcode($profilePost->message) !!}</div>
                    <div class="message-reactions">
                        @foreach($profilePost->reactions->groupBy('reaction_id') as $reactionId => $group)
                            @php $mineReaction = $viewer && $group->contains('user_id', $viewer->id); @endphp
                            <span class="reactionChip {{ $mineReaction ? 'is-mine' : '' }}" title="{{ $group->map(fn ($r) => $r->user->username)->join(', ') }}">
                                <x-reaction :reaction="$group->first()->reaction" :size="16" />
                                <span class="reactionChip-count">{{ $group->count() }}</span>
                            </span>
                        @endforeach
                        @auth
                            @if($profilePost->comments->count() > 3)
                                <button type="button" class="message-action" data-show-comments>{{ $profilePost->comments->count() }} comments</button>
                            @endif
                            <div class="reactionWrap" data-reaction-menu>
                                <button class="message-action" data-reaction-toggle><img src="{{ \App\Models\Reaction::assetUrlFor('like') }}" alt="" class="reactionArt" width="16" height="16" style="width:16px;height:16px;" decoding="async"> Like</button>
                                <div class="reactionMenu">
                                    @foreach($activeReactions as $reaction)
                                        <button data-react-url="{{ route('profile-posts.react', $profilePost) }}" data-reaction-id="{{ $reaction->id }}" title="{{ $reaction->title }}"><x-reaction :reaction="$reaction" :size="20" /></button>
                                    @endforeach
                                </div>
                            </div>
                            <a class="message-action" href="{{ route('profile-posts.report', $profilePost) }}"><x-icon name="flag" /> Report</a>
                            @if($canEditPost)
                                <a class="message-action" href="{{ route('profile-posts.edit', $profilePost) }}"><x-icon name="pencil" /> Edit</a>
                            @endif
                            @if($canDeletePost)
                                <form method="POST" action="{{ route('profile-posts.destroy', $profilePost) }}" onsubmit="return confirm('Delete this profile post?')" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="message-action"><x-icon name="trash" /> Delete</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                    @foreach($visibleComments as $index => $comment)
                        <div class="profileComment" @if($index >= 3) hidden @endif style="margin-top:6px;padding:8px 12px;background:var(--fill);border-radius:9px;font-size:13.5px;">
                            <strong>{{ $comment->username }}</strong> {{ bbtext($comment->message) }}
                            <span style="color:var(--text-tertiary);font-size:11.5px;"> · {{ $comment->created_at->diffForHumans() }} @if($comment->edited_at)· edited @endif</span>
                            <div class="message-reactions" style="margin-top:2px;">
                                @foreach($comment->reactions->groupBy('reaction_id') as $reactionId => $group)
                                    @php $mineReaction = $viewer && $group->contains('user_id', $viewer->id); @endphp
                                    <span class="reactionChip {{ $mineReaction ? 'is-mine' : '' }}" title="{{ $group->map(fn ($r) => $r->user->username)->join(', ') }}">
                                        <x-reaction :reaction="$group->first()->reaction" :size="16" />
                                        <span class="reactionChip-count">{{ $group->count() }}</span>
                                    </span>
                                @endforeach
                                @auth
                                    <div class="reactionWrap" data-reaction-menu>
                                        <button class="message-action" data-reaction-toggle><img src="{{ \App\Models\Reaction::assetUrlFor('like') }}" alt="" class="reactionArt" width="16" height="16" style="width:16px;height:16px;" decoding="async"> Like</button>
                                        <div class="reactionMenu">
                                            @foreach($activeReactions as $reaction)
                                                <button data-react-url="{{ route('profile-post-comments.react', $comment) }}" data-reaction-id="{{ $reaction->id }}" title="{{ $reaction->title }}"><x-reaction :reaction="$reaction" :size="20" /></button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <a class="message-action" href="{{ route('profile-post-comments.report', $comment) }}"><x-icon name="flag" /> Report</a>
                                    @if($viewer && (($viewer->id === $comment->user_id && user_perm('editProfile')) || user_perm('editAnyProfilePost') || $viewer->is_admin))
                                        <a class="message-action" href="{{ route('profile-post-comments.edit', $comment) }}"><x-icon name="pencil" /> Edit</a>
                                    @endif
                                    @if($viewer && ($viewer->id === $comment->user_id || $viewer->id === $profilePost->profile_user_id || $viewer->is_admin || user_perm('deleteAnyProfilePost')))
                                        <form method="POST" action="{{ route('profile-posts.comment.destroy', $comment) }}" onsubmit="return confirm('Delete this comment?')" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button class="message-action"><x-icon name="trash" /> Delete</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>
                        </div>
                    @endforeach
                    @if($extraComments->isNotEmpty())
                        <button type="button" class="button button--small" data-show-comments style="margin-top:6px;">
                            Show {{ $extraComments->count() }} more comment{{ $extraComments->count() === 1 ? '' : 's' }}
                        </button>
                    @endif
                    @auth
                        <form method="POST" action="{{ route('profile-posts.comment', $profilePost) }}" style="margin-top:6px;display:flex;gap:6px;">
                            @csrf
                            <input type="text" name="message" placeholder="Write a comment…" maxlength="500" style="font-size:13px;">
                            <button class="button button--small">Reply</button>
                        </form>
                    @endauth
                </div>
            </div>
        @empty
            <div class="emptyState">No profile posts yet.</div>
        @endforelse
        {{ $profilePosts?->links('partials.pagination') }}
    @elseif($tab === 'threads' && $threads)
        @forelse($threads as $thread)
            <div class="threadRow">
                <div class="threadRow-main">
                    <div class="threadRow-title">
                        @if($thread->prefix)<span class="label {{ $thread->prefix->css_class }}">{{ $thread->prefix->title }}</span>@endif
                        <a class="title" href="{{ $thread->url() }}">{{ $thread->title }}</a>
                    </div>
                    <div class="threadRow-meta">{{ $thread->node->title }} · {{ $thread->created_at->diffForHumans() }} · {{ $thread->reply_count }} replies</div>
                </div>
            </div>
        @empty
            <div class="emptyState">No threads yet.</div>
        @endforelse
        {{ $threads?->links('partials.pagination') }}

        @if($replies && $replies->isNotEmpty())
            <div class="block-header" style="border-top:1px solid var(--separator);">Replies</div>
            @foreach($replies as $reply)
                <div class="memberRow" style="align-items:flex-start;">
                    <img src="{{ $member->avatarUrl() }}" class="avatar" alt="">
                    <div class="memberRow-main">
                        <div style="color:var(--text-tertiary);font-size:12px;">Replied to <a href="{{ $reply->thread?->url() }}">{{ $reply->thread?->title }}</a> · {{ $reply->created_at->diffForHumans() }}</div>
                        <div style="margin-top:4px;">{!! bbtext(\Illuminate\Support\Str::limit($reply->message, 300)) !!}</div>
                    </div>
                </div>
            @endforeach
            {{ $replies->links('partials.pagination') }}
        @endif
    @elseif($tab === 'followers' && $followers)
        @forelse($followers as $follower)
            <div class="memberRow">
                <img src="{{ $follower->avatarUrl() }}" class="avatar" alt="">
                <div class="memberRow-main"><a href="{{ route('members.show', ['user' => $follower->id, 'slug' => $follower->username]) }}" style="font-weight:600;color:var(--text);">{{ $follower->username }}</a></div>
            </div>
        @empty
            <div class="emptyState">No followers yet.</div>
        @endforelse
        {{ $followers?->links('partials.pagination') }}
    @elseif($tab === 'following' && $following)
        @forelse($following as $followed)
            <div class="memberRow">
                <img src="{{ $followed->avatarUrl() }}" class="avatar" alt="">
                <div class="memberRow-main"><a href="{{ route('members.show', ['user' => $followed->id, 'slug' => $followed->username]) }}" style="font-weight:600;color:var(--text);">{{ $followed->username }}</a></div>
            </div>
        @empty
            <div class="emptyState">Not following anyone yet.</div>
        @endforelse
        {{ $following?->links('partials.pagination') }}
    @elseif($tab === 'about')
        <div class="block-body">
            <div class="formRow"><label>Joined</label><div>{{ $member->created_at->format('F j, Y') }}</div></div>
            <div class="formRow"><label>Last seen</label><div>{{ $member->last_activity_at ? $member->last_activity_at->diffForHumans() : 'Unknown' }}</div></div>
            <div class="formRow"><label>Messages</label><div>{{ number_format($member->message_count) }}</div></div>
            <div class="formRow"><label>Reaction score</label><div>{{ number_format($member->reaction_score) }}</div></div>
            <div class="formRow"><label>Trophy points</label><div>{{ number_format($trophies->sum(fn ($award) => $award->trophy->points ?? 0)) }}</div></div>
            @if($member->custom_title)
                <div class="formRow"><label>Custom title</label><div>{{ $member->custom_title }}</div></div>
            @endif
            @if($member->location)
                <div class="formRow"><label>Location</label><div>{{ $member->location }}</div></div>
            @endif
            @if($member->website)
                <div class="formRow"><label>Website</label><div><a href="{{ $member->website }}" rel="nofollow noopener" target="_blank">{{ $member->website }}</a></div></div>
            @endif
            @if($member->about)
                <div class="formRow"><label>About</label><div style="white-space:pre-line;">{{ $member->about }}</div></div>
            @endif
            @if($member->signature)
                <div class="formRow"><label>Signature</label><div class="message-signature">{!! bbcode($member->signature) !!}</div></div>
            @endif
            <div class="formRow">
                <label>Find content</label>
                <div style="display:flex;gap:14px;flex-wrap:wrap;">
                    <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'threads']) }}">Threads and posts by {{ $member->username }}</a>
                    <a href="{{ route('members.show', ['user' => $member->id, 'slug' => $member->username, 'tab' => 'posts']) }}">Profile posts</a>
                </div>
            </div>
            @if($member->groups->isNotEmpty())
                <div class="formRow"><label>Groups</label><div style="display:flex;gap:6px;flex-wrap:wrap;">
                    @foreach($member->groups as $group)
                        <span class="label" style="{{ $group->username_css }}">{{ $group->title }}</span>
                    @endforeach
                </div></div>
            @endif
        </div>
    @endif
</div>
@endsection
