<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'handled' ? 'handled' : 'open';

        $messages = ContactMessage::query()
            ->when($filter === 'open', fn ($q) => $q->where('handled', false))
            ->when($filter === 'handled', fn ($q) => $q->where('handled', true))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.contact-messages.index', [
            'messages' => $messages,
            'filter' => $filter,
            'openCount' => ContactMessage::where('handled', false)->count(),
        ]);
    }

    public function toggle(Request $request, ContactMessage $contactMessage)
    {
        $handled = ! $contactMessage->handled;
        $contactMessage->update([
            'handled' => $handled,
            'handled_at' => $handled ? now() : null,
        ]);

        return back()->with('success', $handled ? 'Marked as handled.' : 'Reopened.');
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $contactMessage->delete();

        return back()->with('success', 'Message deleted.');
    }
}
