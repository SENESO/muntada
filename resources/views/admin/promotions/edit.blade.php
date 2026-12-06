@extends('layouts.admin')
@section('title', $promotion->exists ? 'Edit promotion' : 'New promotion')
@section('admin')
<div class="pageHeader"><h1>{{ $promotion->exists ? 'Edit promotion' : 'New promotion' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $promotion->exists ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}">
        @csrf
        @if($promotion->exists) @method('PUT') @endif
        <div class="formRow"><label>Title</label><input name="title" value="{{ old('title', $promotion->title) }}" required></div>
        <div class="formRow"><label>Move members from</label>
            <select name="from_group_id">
                <option value="">Any group</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected((int) old('from_group_id', $promotion->from_group_id) === $group->id)>{{ $group->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow"><label>Into group</label>
            <select name="to_group_id" required>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected((int) old('to_group_id', $promotion->to_group_id) === $group->id)>{{ $group->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow"><label>Minimum posts</label><input type="number" min="0" name="min_messages" value="{{ old('min_messages', $promotion->min_messages) }}" style="width:120px;"></div>
        <div class="formRow"><label>Minimum reaction score</label><input type="number" min="0" name="min_reaction_score" value="{{ old('min_reaction_score', $promotion->min_reaction_score) }}" style="width:120px;"></div>
        <div class="formRow"><label>Minimum days registered</label><input type="number" min="0" name="min_days_registered" value="{{ old('min_days_registered', $promotion->min_days_registered) }}" style="width:120px;"></div>
        <div class="formRow"><label>Requirements</label>
            <div>
                <label style="font-weight:400;"><input type="checkbox" name="require_no_warnings" value="1" @checked(old('require_no_warnings', $promotion->require_no_warnings ?? true))> No active warnings</label><br>
                <label style="font-weight:400;"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $promotion->is_enabled ?? true))> Promotion enabled</label>
            </div>
        </div>
        <button class="button button--primary">Save promotion</button>
    </form>
</div></div>
@endsection
