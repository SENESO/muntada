<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->user() ? (auth()->user()->alert_optouts['theme'] ?? option('defaultTheme')) : (request()->cookie('theme', option('defaultTheme'))) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', option('boardTitle')){{ View::hasSection('title') ? ' · '.option('boardTitle') : '' }}</title>
    <meta name="description" content="@yield('meta_description', option('boardDescription'))">
    @yield('meta')
    <style>
        :root {
            --accent: {{ option('accentColor') }};
            --content-width: {{ (int) option('styleContentWidth') }}px;
            --style-radius: {{ (int) option('styleCornerRadius') }}px;
            --heading-weight: {{ (int) option('styleHeadingWeight') }};
        }
    </style>
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="alternate" type="application/rss+xml" title="{{ option('boardTitle') }}" href="{{ route('feeds.global') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%230a84ff'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='-apple-system' font-weight='700'>M</text></svg>">
</head>
<body>
<header class="siteHeader">
    <div class="container siteHeader-inner">
        <a href="{{ route('home') }}" class="siteLogo">
            <span class="siteLogo-mark">M</span>
            {{ option('boardTitle') }}
        </a>
        <nav class="siteNav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home', 'forums.*', 'threads.*') ? 'is-active' : '' }}">Forums</a>
            @auth
                <a href="{{ route('whats-new.index') }}" class="{{ request()->routeIs('whats-new.*') ? 'is-active' : '' }}">What's new</a>
            @endauth
            @perm('viewMemberLists')
                <a href="{{ route('members.index') }}" class="{{ request()->routeIs('members.*') ? 'is-active' : '' }}">Members</a>
            @endperm
            @perm('search')
                <a href="{{ route('search.index') }}" class="{{ request()->routeIs('search.*') ? 'is-active' : '' }}">Search</a>
            @endperm
        </nav>
        <div class="headerActions">
            @auth
                @perm('startConversation')
                    <a href="{{ route('conversations.index') }}" class="iconButton" title="Conversations">
                        <x-icon name="envelope" />
                        @if($unreadConversations > 0)<span class="badge">{{ $unreadConversations }}</span>@endif
                    </a>
                @endperm
                <a href="{{ route('account.alerts') }}" class="iconButton" title="Alerts" data-alerts-bell>
                    <x-icon name="bell" />
                    @if($unreadAlerts > 0)<span class="badge">{{ $unreadAlerts }}</span>@endif
                </a>
                @if(auth()->user()->is_admin)
                    <a href="{{ route('admin.index') }}" class="iconButton" title="Admin control panel"><x-icon name="gear" /></a>
                @elseif(user_perm('viewReportCenter'))
                    <a href="{{ route('mod.reports') }}" class="iconButton" title="Report center">
                        <x-icon name="flag" />
                        @if($openReports > 0)<span class="badge">{{ $openReports }}</span>@endif
                    </a>
                @endif
                <div class="dropdown">
                    <button class="headerUser" data-dropdown-toggle>
                        <img src="{{ auth()->user()->avatarUrl() }}" class="avatar avatar--small" alt="">
                        <span style="font-size:14px;font-weight:600;">{{ auth()->user()->username }}</span>
                    </button>
                    <div class="dropdown-menu" style="right:0;left:auto;">
                        <a href="{{ route('members.show', ['user' => auth()->id(), 'slug' => auth()->user()->username]) }}"><x-icon name="user" /> My profile</a>
                        <a href="{{ route('account.index') }}"><x-icon name="wrench" /> Account settings</a>
                        <a href="{{ route('account.bookmarks') }}"><x-icon name="bookmark" /> Bookmarks</a>
                        <a href="{{ route('account.watched') }}"><x-icon name="eye" /> Watched threads</a>
                        <div class="dropdown-separator"></div>
                        <button type="button" onclick="setTheme('light')"><x-icon name="sun" /> Light theme</button>
                        <button type="button" onclick="setTheme('dark')"><x-icon name="moon" /> Dark theme</button>
                        <button type="button" onclick="setTheme('system')"><x-icon name="laptop" /> System theme</button>
                        <div class="dropdown-separator"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-icon name="logout" /> Sign out</button>
                        </form>
                    </div>
                </div>
            @else
                <button class="iconButton" onclick="setTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark')" title="Toggle theme"><x-icon name="contrast" /></button>
                <a href="{{ route('login') }}" class="button button--ghost button--small">Log in</a>
                @perm('view')
                    <a href="{{ route('register') }}" class="button button--primary button--small">Register</a>
                @endperm
            @endauth
        </div>
    </div>
</header>

<main class="container" style="padding-bottom: 24px;">
    @foreach($activeNotices as $notice)
        <div class="notice" style="margin-top:14px;">
            <strong>{{ $notice->title }}</strong>
            {!! bbcode($notice->message) !!}
        </div>
    @endforeach

    @if(session('success'))
        <div class="flash flash--success" style="margin-top:14px;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="flash flash--error" style="margin-top:14px;">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash--error" style="margin-top:14px;">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container footer-row">
        <div>
            <a href="{{ route('home') }}">Home</a> ·
            <a href="{{ route('members.index') }}">Members</a> ·
            <a href="{{ route('help.index') }}">Help</a> ·
            <a href="{{ route('terms') }}">Terms</a> ·
            <a href="{{ route('privacy') }}">Privacy</a> ·
            <a href="{{ route('contact.show') }}">Contact</a> ·
            <a href="{{ route('feeds.global') }}">RSS</a> ·
            <a href="{{ route('sitemap.index') }}">Sitemap</a>
        </div>
        <div>{{ option('footerCredit') }}</div>
    </div>
</footer>

<script src="{{ asset('assets/js/app.js') }}" defer></script>
</body>
</html>
