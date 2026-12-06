<?php

namespace App\Http\Controllers;

use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Services\ReactionService;
use App\Services\ReportService;
use App\Models\Thread;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Http\Request;

class MemberController extends Controller
{

    /**
     * Username lookup for the recipient chips on a new conversation.
     * Only members who can actually receive a conversation come back.
     */
    public function lookup(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = User::where('user_state', 'valid')
            ->where('id', '!=', auth()->id())
            ->where('username', 'like', $term.'%')
            ->orderBy('username')
            ->limit(8)
            ->get(['id', 'username', 'avatar_path']);

        if ($results->isEmpty()) {
            $results = User::where('user_state', 'valid')
                ->where('id', '!=', auth()->id())
                ->where('username', 'like', '%'.$term.'%')
                ->orderBy('username')
                ->limit(8)
                ->get(['id', 'username', 'avatar_path']);
        }

        return response()->json([
            'results' => $results->map(fn (User $user) => [
                'id' => $user->id,
                'username' => $user->username,
                'avatar' => $user->avatarUrl(),
            ])->values(),
        ]);
    }

    public function index(Request $request)
    {
        abort_unless(user_perm('viewMemberLists'), 403);

        $members = User::where('user_state', 'valid')
            ->with('primaryGroup')
            ->when($request->input('q'), fn ($q, $search) => $q->where('username', 'like', $search.'%'))
            ->when($request->input('sort') === 'messages', fn ($q) => $q->orderByDesc('message_count'))
            ->when($request->input('sort') === 'points', fn ($q) => $q->orderByDesc('reaction_score'))
            ->when(! $request->input('sort') || $request->input('sort') === 'joined', fn ($q) => $q->orderByDesc('created_at'))
            ->paginate((int) option('membersPerPage'))
            ->withQueryString();

        return view('members.index', compact('members'));
    }

    public function online()
    {
        abort_unless(user_perm('viewMemberLists'), 403);

        $online = User::where('last_activity_at', '>=', now()->subMinutes(15))
            ->where(fn ($q) => $q->where('show_online', true)->orWhere('id', auth()->id()))
            ->orderBy('username')
            ->get();

        return view('members.online', compact('online'));
    }

    public function show(User $user, ?string $slug = null)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($user->user_state === 'disabled' && ! auth()->user()?->is_admin, 404);

        if ($slug !== $user->username) {
            return redirect()->route('members.show', ['user' => $user->id, 'slug' => $user->username], 301);
        }

        $tab = request()->input('tab', 'activity');
        // An unknown tab falls back to the default instead of rendering an empty card.
        if (! in_array($tab, ['activity', 'posts', 'threads', 'about', 'followers', 'following'], true)) {
            $tab = 'activity';
        }
        $viewer = auth()->user();

        $activity = null;
        if ($tab === 'activity') {
            $replies = \App\Models\Post::where('user_id', $user->id)
                ->where('message_state', 'visible')
                ->with('thread.node')
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn ($post) => (object) ['kind' => 'post', 'at' => $post->created_at, 'post' => $post]);

            $wall = ProfilePost::where('user_id', $user->id)
                ->where('message_state', 'visible')
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn ($post) => (object) ['kind' => 'profile_post', 'at' => $post->created_at, 'profilePost' => $post]);

            $activity = $replies->concat($wall)->sortByDesc(fn ($row) => $row->at->getTimestamp())->take(20)->values();
        }

        return view('members.show', [
            'member' => $user->load('primaryGroup', 'groups'),
            'trophies' => \App\Models\TrophyAward::with('trophy')->where('user_id', $user->id)->latest('awarded_at')->get(),
            'tab' => $tab,
            'canPostOnWall' => $this->mayPostOnWall($viewer, $user),
            'activity' => $activity,
            'profilePosts' => $tab === 'posts'
                ? ProfilePost::where('profile_user_id', $user->id)->where('message_state', 'visible')->with(['user', 'reactions.user', 'reactions.reaction', 'comments.user', 'comments.reactions.user', 'comments.reactions.reaction'])->latest()->paginate(10)->withQueryString()
                : null,
            'threads' => $tab === 'threads'
                ? Thread::where('user_id', $user->id)->where('discussion_state', 'visible')->with('node')->latest('last_post_at')->paginate(15, ['*'], 'threads_page')->withQueryString()
                : null,
            'replies' => $tab === 'threads'
                ? \App\Models\Post::where('user_id', $user->id)->where('message_state', 'visible')->with('thread.node')->latest()->paginate(10, ['*'], 'replies_page')->withQueryString()
                : null,
            'followers' => $tab === 'followers' ? $user->followers()->paginate(30)->withQueryString() : null,
            'following' => $tab === 'following' ? $user->following()->paginate(30)->withQueryString() : null,
            'isFollowing' => $viewer && $viewer->following()->where('follow_user_id', $user->id)->exists(),
            'isIgnoring' => $viewer && $viewer->ignoredUsers()->where('ignored_user_id', $user->id)->exists(),
            'warningsCount' => $viewer && ($viewer->is_admin || user_perm('warn')) ? $user->warnings()->where('is_expired', false)->count() : null,
        ]);
    }

    /** Small profile summary for the hover card. */
    public function card(User $user)
    {
        abort_unless(user_perm('viewProfiles'), 403);

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'title' => $user->displayTitle(),
            'avatar' => $user->avatarUrl(),
            'url' => route('members.show', ['user' => $user->id, 'slug' => $user->username]),
            'messages' => number_format($user->message_count),
            'score' => number_format($user->reaction_score),
            'joined' => $user->created_at->format('M j, Y'),
            'last_seen' => $user->last_activity_at?->diffForHumans(),
            'online' => $user->last_activity_at && $user->last_activity_at->gt(now()->subMinutes(15)),
        ]);
    }

    public function follow(Request $request, User $user)
    {
        abort_unless(user_perm('followMembers'), 403);
        abort_if($user->id === $request->user()->id, 422);

        $request->user()->following()->syncWithoutDetaching([$user->id]);
        app(AlertService::class)->alert($user, $request->user(), 'user', $user->id, 'follow');

        return back()->with('success', 'You are now following '.$user->username.'.');
    }

    public function unfollow(Request $request, User $user)
    {
        $request->user()->following()->detach($user->id);

        return back()->with('success', 'You unfollowed '.$user->username.'.');
    }

    public function ignore(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422);
        abort_if($user->is_admin, 422, 'Administrators cannot be ignored.');

        $request->user()->ignoredUsers()->syncWithoutDetaching([$user->id]);

        return back()->with('success', 'You are now ignoring '.$user->username.'.');
    }

    public function unignore(Request $request, User $user)
    {
        $request->user()->ignoredUsers()->detach($user->id);

        return back()->with('success', 'You stopped ignoring '.$user->username.'.');
    }

    /** Whether the viewer may leave a post on this member's profile. */
    public function mayPostOnWall(?User $viewer, User $owner): bool
    {
        if (! $viewer) {
            return false;
        }
        if ($viewer->id === $owner->id || $viewer->is_admin) {
            return true;
        }

        return match ($owner->profile_post_privacy ?? 'anyone') {
            'nobody' => false,
            'followed' => $owner->followers()->where('user_id', $viewer->id)->exists(),
            default => true,
        };
    }

    public function postProfilePost(Request $request, User $user)
    {
        abort_unless(user_perm('editProfile'), 403);

        if (! $this->mayPostOnWall($request->user(), $user)) {
            return back()->withErrors(['message' => $user->username.' is not accepting profile posts from you.']);
        }

        $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);

        $profilePost = ProfilePost::create([
            'profile_user_id' => $user->id,
            'user_id' => $request->user()->id,
            'username' => $request->user()->username,
            'message' => $validated['message'],
        ]);

        app(AlertService::class)->alert($user, $request->user(), 'profile_post', $profilePost->id, 'profile_post');

        return back()->with('success', 'Posted.');
    }

    public function commentProfilePost(Request $request, ProfilePost $profilePost)
    {
        abort_unless(user_perm('editProfile'), 403);

        $validated = $request->validate(['message' => ['required', 'string', 'max:500']]);

        $comment = $profilePost->comments()->create([
            'user_id' => $request->user()->id,
            'username' => $request->user()->username,
            'message' => $validated['message'],
        ]);
        $profilePost->increment('comment_count');

        $owner = User::find($profilePost->user_id);
        if ($owner) {
            app(AlertService::class)->alert($owner, $request->user(), 'profile_post', $profilePost->id, 'comment');
        }

        return back()->with('success', 'Comment added.');
    }

    public function reactProfilePost(Request $request, ProfilePost $profilePost)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($profilePost->message_state !== 'visible', 404);

        $validated = $request->validate(['reaction_id' => ['required', 'integer', 'exists:reactions,id']]);
        [$current, $count] = app(ReactionService::class)->react($request->user(), 'profile_post', $profilePost->id, $validated['reaction_id']);

        if ($request->expectsJson()) {
            return response()->json(['current' => $current, 'count' => $count]);
        }

        return back();
    }

    public function reactProfilePostComment(Request $request, ProfilePostComment $comment)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($comment->message_state !== 'visible', 404);

        $validated = $request->validate(['reaction_id' => ['required', 'integer', 'exists:reactions,id']]);
        [$current, $count] = app(ReactionService::class)->react($request->user(), 'profile_post_comment', $comment->id, $validated['reaction_id']);

        if ($request->expectsJson()) {
            return response()->json(['current' => $current, 'count' => $count]);
        }

        return back();
    }

    public function editProfilePost(ProfilePost $profilePost)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($profilePost->message_state !== 'visible', 404);
        $this->authorizeProfilePostEdit($profilePost);

        return view('profile-posts.edit', [
            'heading' => 'Edit profile post',
            'action' => route('profile-posts.update', $profilePost),
            'value' => $profilePost->message,
            'maxlength' => 1000,
            'cancel' => route('members.show', ['user' => $profilePost->profile_user_id, 'slug' => $profilePost->profileUser->username, 'tab' => 'posts']),
        ]);
    }

    public function updateProfilePost(Request $request, ProfilePost $profilePost)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($profilePost->message_state !== 'visible', 404);
        $this->authorizeProfilePostEdit($profilePost);

        $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        $profilePost->update(['message' => $validated['message'], 'edited_at' => now()]);

        return redirect()
            ->route('members.show', ['user' => $profilePost->profile_user_id, 'slug' => $profilePost->profileUser->username, 'tab' => 'posts'])
            ->with('success', 'Profile post updated.');
    }

    public function editProfilePostComment(ProfilePostComment $comment)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($comment->message_state !== 'visible', 404);
        $this->authorizeProfileCommentEdit($comment);

        return view('profile-posts.edit', [
            'heading' => 'Edit comment',
            'action' => route('profile-post-comments.update', $comment),
            'value' => $comment->message,
            'maxlength' => 500,
            'cancel' => route('members.show', ['user' => $comment->profilePost->profile_user_id, 'slug' => $comment->profilePost->profileUser->username, 'tab' => 'posts']),
        ]);
    }

    public function updateProfilePostComment(Request $request, ProfilePostComment $comment)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($comment->message_state !== 'visible', 404);
        $this->authorizeProfileCommentEdit($comment);

        $validated = $request->validate(['message' => ['required', 'string', 'max:500']]);
        $comment->update(['message' => $validated['message'], 'edited_at' => now()]);

        return redirect()
            ->route('members.show', ['user' => $comment->profilePost->profile_user_id, 'slug' => $comment->profilePost->profileUser->username, 'tab' => 'posts'])
            ->with('success', 'Comment updated.');
    }

    protected function authorizeProfilePostEdit(ProfilePost $profilePost): void
    {
        $viewer = auth()->user();
        $can = ($viewer->id === $profilePost->user_id && user_perm('editProfile'))
            || user_perm('editAnyProfilePost')
            || $viewer->is_admin;

        abort_unless($can, 403);
    }

    protected function authorizeProfileCommentEdit(ProfilePostComment $comment): void
    {
        $viewer = auth()->user();
        $can = ($viewer->id === $comment->user_id && user_perm('editProfile'))
            || user_perm('editAnyProfilePost')
            || $viewer->is_admin;

        abort_unless($can, 403);
    }

    public function reportProfilePost(Request $request, ProfilePost $profilePost)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($profilePost->message_state !== 'visible', 404);

        $wall = route('members.show', ['user' => $profilePost->profile_user_id, 'slug' => $profilePost->profileUser->username, 'tab' => 'posts']);

        if ($request->isMethod('post')) {
            $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);
            app(ReportService::class)->report($request->user(), 'profile_post', $profilePost->id, $validated['message']);

            return redirect($wall)->with('success', 'Thank you. A moderator will review this.');
        }

        return view('profile-posts.report', [
            'heading' => 'Report profile post',
            'author' => $profilePost->username,
            'excerpt' => \Illuminate\Support\Str::limit(bbtext($profilePost->message), 200),
            'action' => route('profile-posts.report', $profilePost),
            'cancel' => $wall,
        ]);
    }

    public function reportProfilePostComment(Request $request, ProfilePostComment $comment)
    {
        abort_unless(user_perm('viewProfiles'), 403);
        abort_if($comment->message_state !== 'visible', 404);

        $wall = route('members.show', ['user' => $comment->profilePost->profile_user_id, 'slug' => $comment->profilePost->profileUser->username, 'tab' => 'posts']);

        if ($request->isMethod('post')) {
            $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);
            app(ReportService::class)->report($request->user(), 'profile_post_comment', $comment->id, $validated['message']);

            return redirect($wall)->with('success', 'Thank you. A moderator will review this.');
        }

        return view('profile-posts.report', [
            'heading' => 'Report profile post comment',
            'author' => $comment->username,
            'excerpt' => \Illuminate\Support\Str::limit(bbtext($comment->message), 200),
            'action' => route('profile-post-comments.report', $comment),
            'cancel' => $wall,
        ]);
    }

    public function deleteProfilePost(Request $request, ProfilePost $profilePost)
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $profilePost->user_id
            || $viewer->id === $profilePost->profile_user_id
            || $viewer->is_admin
            || user_perm('deleteAnyProfilePost'),
            403
        );

        $profilePost->update(['message_state' => 'deleted']);

        return back()->with('success', 'Profile post deleted.');
    }

    public function deleteComment(Request $request, \App\Models\ProfilePostComment $comment)
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $comment->user_id
            || $viewer->id === $comment->profilePost->profile_user_id
            || $viewer->is_admin
            || user_perm('deleteAnyProfilePost'),
            403
        );

        app(ReactionService::class)->purge('profile_post_comment', $comment->id);

        $comment->delete();
        $comment->profilePost->decrement('comment_count');

        return back()->with('success', 'Comment deleted.');
    }
}
