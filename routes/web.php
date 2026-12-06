<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\AccountAlertController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\WhatsNewController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\Json;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\Mod;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ThreadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ForumController::class, 'index'])->name('home');

// Help, policies and the contact form. These work for guests too.
Route::get('/help', [HelpController::class, 'index'])->name('help.index');
Route::get('/terms', [HelpController::class, 'show'])->defaults('page', 'terms')->name('terms');
Route::get('/privacy', [HelpController::class, 'show'])->defaults('page', 'privacy')->name('privacy');
Route::get('/help/{page}', [HelpController::class, 'show'])->where('page', '[a-z0-9\-]+')->name('help.show');
Route::get('/login/two-step', [Auth\TwoFactorController::class, 'show'])->name('login.two-step');
Route::post('/login/two-step', [Auth\TwoFactorController::class, 'store'])->middleware('throttle:20,60')->name('login.two-step.store');
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,60')->name('contact.store');

// Install wizard: requirements, database, administrator, finished.
Route::get('/install', [InstallController::class, 'requirements'])->name('install.show');
Route::get('/install/database', [InstallController::class, 'database'])->name('install.database');
Route::post('/install/database', [InstallController::class, 'storeDatabase'])->name('install.database.store');
Route::get('/install/administrator', [InstallController::class, 'administrator'])->name('install.admin');
Route::post('/install/administrator', [InstallController::class, 'storeAdministrator'])->name('install.admin.store');
Route::get('/install/finished', [InstallController::class, 'finish'])->name('install.finish');
Route::get('/install/language/{locale}', [InstallController::class, 'language'])->name('install.language');
Route::get('/install/upgrade', [InstallController::class, 'showUpgrade'])->name('install.upgrade');
Route::post('/install/upgrade', [InstallController::class, 'upgrade']);

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'store']);
    Route::get('/register/captcha', [Auth\RegisterController::class, 'captcha'])->name('register.captcha');
    Route::get('/login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'store']);
    Route::get('/password/forgot', [Auth\PasswordResetController::class, 'showForgot'])->name('password.forgot');
    Route::post('/password/forgot', [Auth\PasswordResetController::class, 'sendReset']);
    Route::get('/password/reset/{token}', [Auth\PasswordResetController::class, 'showReset'])->name('password.reset.form');
    Route::post('/password/reset', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
});
Route::post('/logout', [Auth\LogoutController::class, 'store'])->name('logout');
Route::get('/banned', fn () => response()->view('banned', ['ban' => auth()->user()?->ban]))->name('banned');

// Forums & threads
Route::get('/forums/{node}/post-thread', [ThreadController::class, 'create'])->name('threads.create')->middleware('auth')->whereNumber('node');
Route::post('/forums/{node}/threads', [ThreadController::class, 'store'])->name('threads.store')->middleware('auth')->whereNumber('node');
Route::post('/forums/{node}/watch', [ForumController::class, 'watch'])->name('forums.watch')->middleware('auth')->whereNumber('node');
Route::delete('/forums/{node}/watch', [ForumController::class, 'unwatch'])->name('forums.unwatch')->middleware('auth')->whereNumber('node');
Route::get('/forums/{node}/{slug?}', [ForumController::class, 'show'])->name('forums.show')->whereNumber('node')->where('slug', '^(?!post-thread|watch|rss\.xml$).*');

Route::get('/threads/{thread}/{slug?}', [ThreadController::class, 'show'])->name('threads.show')->whereNumber('thread')->where('slug', '^(?!edit|move|merge|replies|watch|moderate).*');
Route::post('/threads/{thread}/replies', [ThreadController::class, 'reply'])->name('threads.reply')->middleware('auth')->whereNumber('thread');
    Route::post('/threads/{thread}/mark-unread', [ThreadController::class, 'markUnread'])->name('threads.mark-unread')->middleware('auth')->whereNumber('thread');
Route::get('/threads/{thread}/edit', [ThreadController::class, 'edit'])->name('threads.edit')->middleware('auth')->whereNumber('thread');
Route::put('/threads/{thread}', [ThreadController::class, 'update'])->name('threads.update')->middleware('auth')->whereNumber('thread');
Route::post('/threads/{thread}/watch', [ThreadController::class, 'watch'])->name('threads.watch')->middleware('auth')->whereNumber('thread');
Route::delete('/threads/{thread}/watch', [ThreadController::class, 'unwatch'])->name('threads.unwatch')->middleware('auth')->whereNumber('thread');
Route::post('/threads/{thread}/moderate/{action}', [Mod\ThreadModerationController::class, 'handle'])->name('threads.moderate')->middleware('auth')->whereNumber('thread');
    Route::post('/threads/{thread}/inline-mod', [Mod\ThreadModerationController::class, 'inline'])->name('threads.inline-mod')->middleware('auth')->whereNumber('thread');
Route::get('/threads/{thread}/move', [Mod\ThreadModerationController::class, 'showMove'])->name('threads.move')->middleware('auth')->whereNumber('thread');
Route::post('/threads/{thread}/move', [Mod\ThreadModerationController::class, 'move'])->middleware('auth')->whereNumber('thread');
Route::get('/threads/{thread}/merge', [Mod\ThreadModerationController::class, 'showMerge'])->name('threads.merge')->middleware('auth')->whereNumber('thread');
Route::post('/threads/{thread}/merge', [Mod\ThreadModerationController::class, 'merge'])->middleware('auth')->whereNumber('thread');

// Posts
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show')->whereNumber('post');
Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit')->middleware('auth')->whereNumber('post');
Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update')->middleware('auth')->whereNumber('post');
Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy')->middleware('auth')->whereNumber('post');
Route::post('/posts/{post}/restore', [PostController::class, 'restore'])->name('posts.restore')->middleware('auth')->whereNumber('post');
Route::post('/posts/{post}/react', [PostController::class, 'react'])->name('posts.react')->middleware('auth')->whereNumber('post');
Route::get('/posts/{post}/reactions', [PostController::class, 'reactions'])->name('posts.reactions')->whereNumber('post');
Route::get('/posts/{post}/quote', [PostController::class, 'quote'])->name('posts.quote')->middleware('auth')->whereNumber('post');
Route::get('/posts/{post}/history', [PostController::class, 'history'])->name('posts.history')->middleware('auth')->whereNumber('post');
Route::match(['get', 'post'], '/posts/{post}/report', [PostController::class, 'report'])->name('posts.report')->middleware('auth')->whereNumber('post');
Route::post('/posts/{post}/bookmark', [PostController::class, 'bookmark'])->name('posts.bookmark')->middleware('auth')->whereNumber('post');
Route::get('/posts/{post}/ip', [PostController::class, 'ip'])->name('posts.ip')->middleware('auth')->whereNumber('post');

// Polls
Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])->name('polls.vote')->middleware('auth')->whereNumber('poll');

// Attachments & avatars
Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store')->middleware('auth');
Route::get('/attachments/{attachment}/{filename?}', [AttachmentController::class, 'show'])->name('attachments.show')->whereNumber('attachment');
Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy')->middleware('auth')->whereNumber('attachment');
Route::get('/avatars/{user}', [AvatarController::class, 'show'])->name('avatar.show')->whereNumber('user');
Route::get('/covers/{user}', [CoverController::class, 'show'])->name('covers.show')->whereNumber('user');
Route::get('/avatars/{user}/initial.png', [AvatarController::class, 'initial'])->name('avatar.initial')->whereNumber('user');

// Members & profiles
Route::get('/members', [MemberController::class, 'index'])->name('members.index');
Route::get('/members/online', [MemberController::class, 'online'])->name('members.online');
Route::get('/members/{user}/card', [MemberController::class, 'card'])->name('members.card')->whereNumber('user');
Route::post('/members/{user}/follow', [MemberController::class, 'follow'])->name('members.follow')->middleware('auth')->whereNumber('user');
Route::delete('/members/{user}/follow', [MemberController::class, 'unfollow'])->name('members.unfollow')->middleware('auth')->whereNumber('user');
Route::post('/members/{user}/ignore', [MemberController::class, 'ignore'])->name('members.ignore')->middleware('auth')->whereNumber('user');
Route::delete('/members/{user}/ignore', [MemberController::class, 'unignore'])->name('members.unignore')->middleware('auth')->whereNumber('user');
Route::match(['get', 'post'], '/members/{user}/warn', [Mod\WarningController::class, 'warn'])->name('members.warn')->middleware('auth')->whereNumber('user');
Route::get('/members/{user}/warnings', [Mod\WarningController::class, 'index'])->name('members.warnings')->middleware('auth')->whereNumber('user');
Route::post('/members/{user}/ban', [Mod\BanController::class, 'ban'])->name('members.ban')->middleware('auth')->whereNumber('user');
Route::delete('/members/{user}/ban', [Mod\BanController::class, 'unban'])->name('members.unban')->middleware('auth')->whereNumber('user');
Route::post('/members/{user}/spam-clean', [Mod\SpamController::class, 'clean'])->name('members.spam-clean')->middleware('auth')->whereNumber('user');
// The profile route comes last: its optional slug would otherwise swallow
// /members/{id}/warnings and /members/{id}/warn as if they were usernames.
Route::get('/members/{user}/{slug?}', [MemberController::class, 'show'])->name('members.show')->whereNumber('user');
Route::post('/members/{user}/profile-posts', [MemberController::class, 'postProfilePost'])->name('profile-posts.store')->middleware('auth')->whereNumber('user');
Route::post('/profile-posts/{profilePost}/comments', [MemberController::class, 'commentProfilePost'])->name('profile-posts.comment')->middleware('auth')->whereNumber('profilePost');
Route::delete('/profile-posts/{profilePost}', [MemberController::class, 'deleteProfilePost'])->name('profile-posts.destroy')->middleware('auth')->whereNumber('profilePost');
Route::post('/profile-posts/{profilePost}/react', [MemberController::class, 'reactProfilePost'])->name('profile-posts.react')->middleware('auth')->whereNumber('profilePost');
Route::post('/profile-post-comments/{comment}/react', [MemberController::class, 'reactProfilePostComment'])->name('profile-post-comments.react')->middleware('auth')->whereNumber('comment');
Route::get('/profile-posts/{profilePost}/edit', [MemberController::class, 'editProfilePost'])->name('profile-posts.edit')->middleware('auth')->whereNumber('profilePost');
Route::put('/profile-posts/{profilePost}', [MemberController::class, 'updateProfilePost'])->name('profile-posts.update')->middleware('auth')->whereNumber('profilePost');
Route::get('/profile-post-comments/{comment}/edit', [MemberController::class, 'editProfilePostComment'])->name('profile-post-comments.edit')->middleware('auth')->whereNumber('comment');
Route::put('/profile-post-comments/{comment}', [MemberController::class, 'updateProfilePostComment'])->name('profile-post-comments.update')->middleware('auth')->whereNumber('comment');
Route::match(['get', 'post'], '/profile-posts/{profilePost}/report', [MemberController::class, 'reportProfilePost'])->name('profile-posts.report')->middleware('auth')->whereNumber('profilePost');
Route::match(['get', 'post'], '/profile-post-comments/{comment}/report', [MemberController::class, 'reportProfilePostComment'])->name('profile-post-comments.report')->middleware('auth')->whereNumber('comment');
Route::delete('/profile-post-comments/{comment}', [MemberController::class, 'deleteComment'])->name('profile-posts.comment.destroy')->middleware('auth')->whereNumber('comment');

// Account
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::post('/details', [AccountController::class, 'updateDetails'])->name('details');
    Route::post('/password', [AccountController::class, 'updatePassword'])->name('password');
    Route::post('/signature', [AccountController::class, 'updateSignature'])->name('signature');
    Route::post('/avatar', [AccountController::class, 'updateAvatar'])->name('avatar');
    Route::post('/cover', [AccountController::class, 'updateCover'])->name('cover');
    Route::delete('/cover', [AccountController::class, 'removeCover'])->name('cover.remove');
    Route::post('/preferences', [AccountController::class, 'updatePreferences'])->name('preferences');
    Route::get('/security', [Account\SecurityController::class, 'index'])->name('security');
    Route::post('/security/two-step', [Account\SecurityController::class, 'start'])->name('security.start');
    Route::post('/security/two-step/confirm', [Account\SecurityController::class, 'confirm'])->name('security.confirm');
    Route::post('/security/two-step/cancel', [Account\SecurityController::class, 'cancel'])->name('security.cancel');
    Route::delete('/security/two-step', [Account\SecurityController::class, 'disable'])->name('security.disable');
    Route::post('/security/recovery-codes', [Account\SecurityController::class, 'regenerateRecoveryCodes'])->name('security.recovery-codes');
    Route::delete('/security/devices', [Account\SecurityController::class, 'revokeAllDevices'])->name('security.devices.revoke-all');
    Route::delete('/security/devices/{device}', [Account\SecurityController::class, 'revokeDevice'])->name('security.devices.revoke');
    Route::get('/alerts', [AccountAlertController::class, 'index'])->name('alerts');
    Route::post('/alerts/read-all', [AccountAlertController::class, 'markAllRead'])->name('alerts.read-all');
    Route::get('/following', [AccountController::class, 'following'])->name('following');
    Route::get('/ignoring', [AccountController::class, 'ignoring'])->name('ignoring');
    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks');
    Route::get('/watched-threads', [AccountController::class, 'watched'])->name('watched');
    Route::get('/watched-forums', [AccountController::class, 'watchedForums'])->name('watched-forums');
});

// Conversations
Route::middleware('auth')->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/create', [ConversationController::class, 'create'])->name('conversations.create');
    Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show')->whereNumber('conversation');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'reply'])->name('conversations.reply')->whereNumber('conversation');
    Route::post('/conversations/{conversation}/leave', [ConversationController::class, 'leave'])->name('conversations.leave')->whereNumber('conversation');
    Route::post('/conversations/{conversation}/star', [ConversationController::class, 'star'])->name('conversations.star')->whereNumber('conversation');
});

// Search
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
    Route::get('/whats-new', [WhatsNewController::class, 'index'])->name('whats-new.index')->middleware('auth');
    Route::get('/members/lookup', [MemberController::class, 'lookup'])->name('members.lookup')->middleware('auth');

// Moderation center
Route::middleware('auth')->prefix('mod')->name('mod.')->group(function () {
    Route::get('/reports', [Mod\ReportCenterController::class, 'index'])->name('reports');
    Route::get('/reports/{report}', [Mod\ReportCenterController::class, 'show'])->name('reports.show')->whereNumber('report');
    Route::post('/reports/{report}/comment', [Mod\ReportCenterController::class, 'comment'])->name('reports.comment')->whereNumber('report');
    Route::post('/reports/{report}/state', [Mod\ReportCenterController::class, 'changeState'])->name('reports.state')->whereNumber('report');
    Route::get('/approval-queue', [Mod\ApprovalController::class, 'index'])->name('approval');
    Route::post('/approval', [Mod\ApprovalController::class, 'handle'])->name('approval.handle');
    Route::get('/approval-queue', [Mod\ApprovalController::class, 'index'])->name('approval');
    Route::post('/approval/threads/{thread}/approve', [Mod\ApprovalController::class, 'approveThread'])->name('approval.thread.approve')->whereNumber('thread');
    Route::post('/approval/threads/{thread}/delete', [Mod\ApprovalController::class, 'deleteThread'])->name('approval.thread.delete')->whereNumber('thread');
    Route::post('/approval/posts/{post}/approve', [Mod\ApprovalController::class, 'approvePost'])->name('approval.post.approve')->whereNumber('post');
    Route::post('/approval/posts/{post}/delete', [Mod\ApprovalController::class, 'deletePost'])->name('approval.post.delete')->whereNumber('post');
    Route::get('/log', [Mod\ModLogController::class, 'index'])->name('log');
});

// Admin control panel
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('index');
    Route::resource('nodes', Admin\NodeController::class)->except(['show']);
    Route::post('/nodes/reorder', [Admin\NodeController::class, 'reorder'])->name('nodes.reorder');
    Route::post('/users/batch', [Admin\UserController::class, 'batch'])->name('users.batch');
    Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
    Route::resource('groups', Admin\GroupController::class)->except(['show']);
    Route::resource('promotions', Admin\PromotionController::class)->except(['show']);
    Route::post('/promotions/run', [Admin\PromotionController::class, 'run'])->name('promotions.run');
    Route::get('/logs', [Admin\AdminLogController::class, 'index'])->name('logs.index');
    Route::get('/pages', [Admin\PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
    Route::get('/contact-messages', [Admin\ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::post('/contact-messages/{contactMessage}/handled', [Admin\ContactMessageController::class, 'toggle'])->name('contact-messages.toggle');
    Route::delete('/contact-messages/{contactMessage}', [Admin\ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    Route::get('/trophies', [Admin\TrophyController::class, 'index'])->name('trophies.index');
    Route::post('/trophies', [Admin\TrophyController::class, 'store'])->name('trophies.store');
    Route::post('/trophies/run', [Admin\TrophyController::class, 'run'])->name('trophies.run');
    Route::put('/trophies/{trophy}', [Admin\TrophyController::class, 'update'])->name('trophies.update');
    Route::delete('/trophies/{trophy}', [Admin\TrophyController::class, 'destroy'])->name('trophies.destroy');
    Route::get('/permissions', [Admin\PermissionController::class, 'index'])->name('permissions.index');
    Route::post('/permissions/{group}', [Admin\PermissionController::class, 'updateGroup'])->name('permissions.group')->whereNumber('group');
    Route::get('/permissions/user/{user}', [Admin\PermissionController::class, 'editUser'])->name('permissions.user')->whereNumber('user');
    Route::post('/permissions/user/{user}', [Admin\PermissionController::class, 'updateUser'])->whereNumber('user');
    Route::get('/permissions/node/{node}', [Admin\PermissionController::class, 'editNode'])->name('permissions.node')->whereNumber('node');
    Route::post('/permissions/node/{node}', [Admin\PermissionController::class, 'updateNode'])->whereNumber('node');
    Route::get('/options', [Admin\OptionController::class, 'index'])->name('options.index');
    Route::get('/templates', [Admin\TemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/{key}/edit', [Admin\TemplateController::class, 'edit'])->name('templates.edit')->where('key', '[A-Za-z0-9._-]+');
    Route::put('/templates/{key}', [Admin\TemplateController::class, 'update'])->name('templates.update')->where('key', '[A-Za-z0-9._-]+');
    Route::post('/templates/{key}/revert', [Admin\TemplateController::class, 'revert'])->name('templates.revert')->where('key', '[A-Za-z0-9._-]+');
    Route::get('/style', [Admin\StyleController::class, 'index'])->name('style.index');
    Route::post('/style', [Admin\StyleController::class, 'update'])->name('style.update');
    Route::post('/options', [Admin\OptionController::class, 'update'])->name('options.update');
    Route::resource('reactions', Admin\ReactionController::class)->except(['show']);
    Route::resource('prefixes', Admin\PrefixController::class)->except(['show']);
    Route::resource('warning-definitions', Admin\WarningDefinitionController::class)->except(['show'])->parameters(['warning-definitions' => 'warningDefinition']);
    Route::resource('notices', Admin\NoticeController::class)->except(['show']);
    Route::get('/bans', [Admin\BanController::class, 'index'])->name('bans.index');
    Route::resource('email-bans', Admin\EmailBanController::class)->only(['index', 'store', 'destroy'])->parameters(['email-bans' => 'emailBan']);
    Route::get('/stats', [Admin\StatsController::class, 'index'])->name('stats.index');
    Route::post('/tools/rebuild-counters', [Admin\ToolsController::class, 'rebuildCounters'])->name('tools.rebuild');
    Route::post('/tools/flush-permissions', [Admin\ToolsController::class, 'flushPermissions'])->name('tools.flush-permissions');
});

// Feeds & SEO
Route::get('/rss.xml', [FeedController::class, 'global'])->name('feeds.global');
Route::get('/forums/{node}/rss.xml', [FeedController::class, 'node'])->name('feeds.node')->whereNumber('node');
Route::get('/sitemap.xml', [FeedController::class, 'sitemapIndex'])->name('sitemap.index');
Route::get('/sitemap-threads-{page}.xml', [FeedController::class, 'sitemapThreads'])->name('sitemap.threads')->whereNumber('page');
Route::get('/sitemap-nodes.xml', [FeedController::class, 'sitemapNodes'])->name('sitemap.nodes');

// JSON endpoints
Route::middleware('auth')->prefix('json')->name('json.')->group(function () {
    Route::get('/mention-suggest', [Json\MentionController::class, 'suggest'])->name('mention.suggest');
    Route::get('/draft', [Json\DraftController::class, 'show'])->name('draft.show');
    Route::post('/draft', [Json\DraftController::class, 'store'])->name('draft.store');
    Route::delete('/draft', [Json\DraftController::class, 'destroy'])->name('draft.destroy');
    Route::get('/alerts-count', [Json\AlertController::class, 'count'])->name('alerts.count');
    Route::post('/preferences/theme', [Json\PreferenceController::class, 'theme'])->name('preferences.theme');
});
Route::post('/json/preview', [Json\PreviewController::class, 'show'])->name('json.preview')->middleware('auth');
