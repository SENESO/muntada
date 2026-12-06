<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    public function vote(Poll $poll, Request $request)
    {
        abort_unless($poll->isOpen(), 403, 'This poll is closed.');
        abort_unless(node_perm($poll->thread->node, 'postReply'), 403);

        $validated = $request->validate([
            'options' => ['required', 'array', 'min:1'],
            'options.*' => ['integer', 'exists:poll_options,id'],
        ]);

        $optionIds = collect($validated['options'])->unique();
        $validIds = $poll->options()->whereIn('id', $optionIds)->pluck('id');
        abort_if($validIds->count() !== $optionIds->count(), 422);
        abort_if($validIds->count() > $poll->max_votes, 422, "You can pick at most {$poll->max_votes} option(s).");

        $user = $request->user();
        $existing = PollVote::whereIn('poll_option_id', $poll->options->pluck('id'))->where('user_id', $user->id)->pluck('poll_option_id');
        abort_if($existing->isNotEmpty() && ! $poll->change_vote, 403, 'You cannot change your vote.');

        DB::transaction(function () use ($poll, $validIds, $existing, $user) {
            if ($existing->isNotEmpty()) {
                $poll->options()->whereIn('id', $existing)->decrement('vote_count');
                PollVote::whereIn('poll_option_id', $existing)->where('user_id', $user->id)->delete();
            } else {
                $poll->increment('voter_count');
            }

            foreach ($validIds as $optionId) {
                PollVote::create(['poll_option_id' => $optionId, 'user_id' => $user->id]);
                $poll->options()->where('id', $optionId)->increment('vote_count');
            }
        });

        return back()->with('success', 'Vote recorded.');
    }
}
