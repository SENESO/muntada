@extends('layouts.app')
@section('title', 'Contact us')
@section('content')
<div class="pageHeader">
    <div>
        <h1>Contact us</h1>
        <p class="pageHeader-meta">Questions about the forum, your account, a report, or a privacy request. We answer at the email address you give below.</p>
    </div>
</div>

@if(!option('contactEnabled'))
    <div class="block">
        <div class="block-body pageBody">
            <p>The contact form is switched off at the moment. Write to <a href="mailto:{{ option('contactEmail') }}">{{ option('contactEmail') }}</a> and we will answer from there.</p>
        </div>
    </div>
@else
    <div class="block">
        <div class="block-body">
            <form method="POST" action="{{ route('contact.store') }}" class="contactForm">
                @csrf
                <div class="formRow">
                    <label for="contact-name">Your name</label>
                    <input id="contact-name" name="name" value="{{ old('name', $user?->username) }}" required maxlength="100">
                    @error('name')<span class="formError">{{ $message }}</span>@enderror
                </div>
                <div class="formRow">
                    <label for="contact-email">Your email address</label>
                    <input id="contact-email" type="email" name="email" value="{{ old('email', $user?->email) }}" required maxlength="190">
                    @error('email')<span class="formError">{{ $message }}</span>@enderror
                </div>
                <div class="formRow">
                    <label for="contact-subject">What is it about?</label>
                    <select id="contact-subject" name="subject" required>
                        @foreach($subjects as $value => $label)
                            <option value="{{ $value }}" @selected(old('subject') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('subject')<span class="formError">{{ $message }}</span>@enderror
                </div>
                <div class="formRow">
                    <label for="contact-message">Your message</label>
                    <textarea id="contact-message" name="message" rows="8" required maxlength="5000">{{ old('message') }}</textarea>
                    @error('message')<span class="formError">{{ $message }}</span>@enderror
                </div>
                <div class="contactForm-honeypot" aria-hidden="true">
                    <label for="contact-website">Leave this empty</label>
                    <input id="contact-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="formRow formRow--actions">
                    <button class="button button--primary">Send message</button>
                    <span class="contactForm-note">We use your address only to answer this message.</span>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
