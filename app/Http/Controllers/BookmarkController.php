<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function index()
    {
        $bookmarks = Bookmark::where('user_id', auth()->id())->latest()->paginate(25);

        return view('account.bookmarks', compact('bookmarks'));
    }

    public function destroy(Bookmark $bookmark, Request $request)
    {
        abort_unless($bookmark->user_id === $request->user()->id, 403);
        $bookmark->delete();

        return back()->with('success', 'Bookmark removed.');
    }
}
