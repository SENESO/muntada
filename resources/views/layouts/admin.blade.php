@extends('layouts.app')

@section('content')
<div class="layout-columns" style="margin-top:14px;">
    <aside class="layout-sidebar">
        <div class="block">
            <div class="adminNav">
                <div class="adminNav-heading">Admin</div>
                <a href="{{ route('admin.index') }}" class="{{ request()->routeIs('admin.index') ? 'is-active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.stats.index') }}" class="{{ request()->routeIs('admin.stats.*') ? 'is-active' : '' }}">Statistics</a>
                <div class="adminNav-heading">Forums</div>
                <a href="{{ route('admin.nodes.index') }}" class="{{ request()->routeIs('admin.nodes.*') ? 'is-active' : '' }}">Nodes</a>
                <a href="{{ route('admin.prefixes.index') }}" class="{{ request()->routeIs('admin.prefixes.*') ? 'is-active' : '' }}">Thread prefixes</a>
                <div class="adminNav-heading">Users</div>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">Users</a>
                <a href="{{ route('admin.groups.index') }}" class="{{ request()->routeIs('admin.groups.*') ? 'is-active' : '' }}">User groups</a>
                <a href="{{ route('admin.promotions.index') }}" class="{{ request()->routeIs('admin.promotions.*') ? 'is-active' : '' }}">Promotions</a>
                <a href="{{ route('admin.trophies.index') }}" class="{{ request()->routeIs('admin.trophies.*') ? 'is-active' : '' }}">Trophies</a>
                <a href="{{ route('admin.permissions.index') }}" class="{{ request()->routeIs('admin.permissions.*') ? 'is-active' : '' }}">Permissions</a>
                <a href="{{ route('admin.bans.index') }}" class="{{ request()->routeIs('admin.bans.*') ? 'is-active' : '' }}">Bans</a>
                <a href="{{ route('admin.email-bans.index') }}" class="{{ request()->routeIs('admin.email-bans.*') ? 'is-active' : '' }}">Email bans</a>
                <a href="{{ route('admin.warning-definitions.index') }}" class="{{ request()->routeIs('admin.warning-definitions.*') ? 'is-active' : '' }}">Warning definitions</a>
                <div class="adminNav-heading">Appearance & board</div>
                <a href="{{ route('admin.options.index') }}" class="{{ request()->routeIs('admin.options.*') ? 'is-active' : '' }}">Options</a>
                <a href="{{ route('admin.pages.index') }}" class="{{ request()->routeIs('admin.pages.*') ? 'is-active' : '' }}">Help pages</a>
                <a href="{{ route('admin.contact-messages.index') }}" class="{{ request()->routeIs('admin.contact-messages.*') ? 'is-active' : '' }}">Contact messages</a>
                <a href="{{ route('admin.style.index') }}" class="{{ request()->routeIs('admin.style.*') ? 'is-active' : '' }}">Style properties</a>
                <a href="{{ route('admin.templates.index') }}" class="{{ request()->routeIs('admin.templates.*') ? 'is-active' : '' }}">Templates</a>
                <a href="{{ route('admin.reactions.index') }}" class="{{ request()->routeIs('admin.reactions.*') ? 'is-active' : '' }}">Reactions</a>
                <a href="{{ route('admin.notices.index') }}" class="{{ request()->routeIs('admin.notices.*') ? 'is-active' : '' }}">Notices</a>
                <div class="adminNav-heading">Moderation</div>
                <a href="{{ route('mod.reports') }}">Report center</a>
                <a href="{{ route('mod.approval') }}">Approval queue</a>
                <a href="{{ route('mod.log') }}">Moderator log</a>
                <a href="{{ route('admin.logs.index') }}" class="{{ request()->routeIs('admin.logs.*') ? 'is-active' : '' }}">Admin log</a>
            </div>
        </div>
    </aside>
    <div class="layout-main">
        @yield('admin')
    </div>
</div>
@endsection
