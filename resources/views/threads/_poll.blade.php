@php $totalVotes = $poll->options->sum('vote_count'); @endphp
<div class="block">
    <div class="block-header"><x-icon name="chart" /> {{ $poll->question }}
        <span style="font-weight:400;text-transform:none;">{{ $poll->voter_count }} voter{{ $poll->voter_count === 1 ? '' : 's' }}{{ $poll->isOpen() ? '' : ' · Closed' }}</span>
    </div>
    <div class="block-body">
        @if($poll->isOpen() && auth()->check() && node_perm($thread->node, 'postReply'))
            <form method="POST" action="{{ route('polls.vote', $poll) }}">
                @csrf
                @foreach($poll->options as $pollOption)
                    <div class="pollOption">
                        <label class="pollOption-label" style="cursor:pointer;">
                            <span>
                                <input type="{{ $poll->max_votes > 1 ? 'checkbox' : 'radio' }}" name="options[]" value="{{ $pollOption->id }}" {{ in_array($pollOption->id, $myVotes) ? 'checked' : '' }}>
                                {{ $pollOption->option_text }}
                            </span>
                            <span style="color:var(--text-secondary);">{{ $pollOption->vote_count }} · {{ $totalVotes ? round($pollOption->vote_count / $totalVotes * 100) : 0 }}%</span>
                        </label>
                        <div class="pollOption-bar"><div class="pollOption-fill" style="width:{{ $totalVotes ? $pollOption->vote_count / $totalVotes * 100 : 0 }}%"></div></div>
                    </div>
                @endforeach
                <button class="button button--small button--primary">{{ count($myVotes) && $poll->change_vote ? 'Change vote' : 'Vote' }}</button>
            </form>
        @else
            @foreach($poll->options as $pollOption)
                <div class="pollOption">
                    <div class="pollOption-label">
                        <span>{{ $pollOption->option_text }}</span>
                        <span style="color:var(--text-secondary);">{{ $pollOption->vote_count }} · {{ $totalVotes ? round($pollOption->vote_count / $totalVotes * 100) : 0 }}%</span>
                    </div>
                    <div class="pollOption-bar"><div class="pollOption-fill" style="width:{{ $totalVotes ? $pollOption->vote_count / $totalVotes * 100 : 0 }}%"></div></div>
                </div>
            @endforeach
        @endif
    </div>
</div>
