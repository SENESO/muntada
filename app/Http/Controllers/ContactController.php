<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public const SUBJECTS = [
        'Account help' => 'Account help',
        'Report a post' => 'Report a post or a member',
        'Technical problem' => 'Technical problem',
        'Advertising' => 'Advertising or partnership',
        'Privacy request' => 'Privacy or data request',
        'Something else' => 'Something else',
    ];

    public function show(Request $request)
    {
        return view('contact.show', [
            'user' => $request->user(),
            'subjects' => self::SUBJECTS,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(option('contactEnabled'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'message.min' => 'Please write a little more so we can help.',
        ]);

        // Hidden field: a person never fills it in. Bots get the same reply as everyone else.
        if (filled($request->input('website'))) {
            return redirect()->route('contact.show')->with('success', 'Your message has been sent. We reply to the address you gave.');
        }

        $row = ContactMessage::create([
            'user_id' => $request->user()?->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip_address' => $request->ip(),
        ]);

        $to = option('contactEmail') ?: option('mailFromAddress');
        if (filled($to)) {
            try {
                Mail::to($to)->send(new ContactMessageMail($row));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('contact.show')->with('success', 'Your message has been sent. We reply to the address you gave.');
    }
}
