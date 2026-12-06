<?php

namespace App\Providers;

use App\Models\Alert;
use App\Models\Node;
use App\Models\Notice;
use App\Models\Report;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Admin-edited templates are served ahead of the shipped files.
        $this->app->extend('view.finder', function ($finder) {
            return new \App\View\TemplateFinder($finder);
        });
    }

    public function boot(): void
    {
        $this->configureMail();

        Paginator::useBootstrapFive();

        Blade::if('perm', fn (string $permissionId) => (bool) user_perm($permissionId));
        Blade::if('nodeperm', fn (Node $node, string $permissionId) => (bool) node_perm($node, $permissionId));
        Blade::if('staff', fn () => auth()->user()?->is_staff || auth()->user()?->is_admin);

        View::composer('layouts.app', function ($view) {
            try {
                $this->shareLayoutCounters($view);
            } catch (\Throwable) {
                // Error pages and the installer still render while the
                // database is missing or unreachable.
                $view->with(['unreadAlerts' => 0, 'unreadConversations' => 0, 'openReports' => 0, 'activeNotices' => collect()]);
            }
        });
    }

    protected function shareLayoutCounters($view): void
    {
        $user = auth()->user();
        $view->with('unreadAlerts', $user ? Alert::where('user_id', $user->id)->whereNull('read_at')->count() : 0);
        $view->with('unreadConversations', $user ? \App\Models\ConversationRecipient::where('conversation_recipients.user_id', $user->id)
            ->where('recipient_state', 'active')
            ->join('conversations', 'conversations.id', '=', 'conversation_recipients.conversation_id')
            ->where(function ($q) {
                $q->whereNull('conversation_recipients.last_read_at')
                    ->orWhereColumn('conversation_recipients.last_read_at', '<', 'conversations.last_message_at');
            })
            ->count() : 0);
        $view->with('openReports', ($user && user_perm('viewReportCenter'))
            ? Report::whereIn('report_state', ['open', 'assigned'])->count() : 0);
        $view->with('activeNotices', Notice::where('active', true)->orderBy('display_order')->get());
    }

    /** The board's own SMTP settings, editable in the admin control panel. */
    protected function configureMail(): void
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('options')) {
                return;
            }

            if (filled(option('mailHost'))) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => option('mailHost'),
                    'mail.mailers.smtp.port' => (int) option('mailPort'),
                    'mail.mailers.smtp.username' => option('mailUsername'),
                    'mail.mailers.smtp.password' => option('mailPassword'),
                    'mail.mailers.smtp.encryption' => option('mailEncryption') ?: null,
                ]);
            }

            if (filled(option('mailFromAddress'))) {
                config([
                    'mail.from.address' => option('mailFromAddress'),
                    'mail.from.name' => option('mailFromName') ?: option('boardTitle'),
                ]);
            }
        } catch (\Throwable) {
            // Before installation there is no database; mail config simply waits.
        }
    }
}
