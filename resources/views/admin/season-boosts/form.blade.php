@extends('layouts.admin')

@section('title', $boost->exists ? 'Edit season' : 'Add season')

@section('content')
    <p class="back"><a href="{{ route('admin.season-boosts.index') }}">← All seasons</a></p>

    <form method="post" action="{{ $boost->exists ? route('admin.season-boosts.update', $boost) : route('admin.season-boosts.store') }}" class="card form">
        @csrf
        @if ($boost->exists) @method('put') @endif
        <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $boost->name) }}" required maxlength="120" placeholder="Diwali renovation season"></div>
        <div class="grid-2">
            <div class="field"><label for="starts_md">Starts (MM-DD)</label><input id="starts_md" name="starts_md" value="{{ old('starts_md', $boost->starts_md) }}" required pattern="\d{2}-\d{2}" placeholder="09-15"></div>
            <div class="field"><label for="ends_md">Ends (MM-DD)</label><input id="ends_md" name="ends_md" value="{{ old('ends_md', $boost->ends_md) }}" required pattern="\d{2}-\d{2}" placeholder="11-15"></div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="category_ids">Collections</label>
                <select id="category_ids" name="category_ids[]" multiple size="6">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(in_array($c->id, array_map('intval', old('category_ids', (array) $boost->category_ids)), true))>{{ $c->name }}</option>@endforeach</select>
            </div>
            <div class="field">
                <label for="product_ids">Extra products</label>
                <select id="product_ids" name="product_ids[]" multiple size="6">@foreach ($products as $p)<option value="{{ $p->id }}" @selected(in_array($p->id, array_map('intval', old('product_ids', (array) $boost->product_ids)), true))>{{ $p->name }}</option>@endforeach</select>
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="regions">Only in these states <small>(none = everywhere)</small></label>
                <select id="regions" name="regions[]" multiple size="6">@foreach ($states as $s)<option value="{{ $s }}" @selected(in_array($s, old('regions', (array) $boost->regions), true))>{{ $s }}</option>@endforeach</select>
            </div>
            <div>
                <div class="field"><label for="boost">Boost points <small>(20 ≈ two inquiries)</small></label><input id="boost" type="number" step="1" min="1" max="200" name="boost" value="{{ old('boost', (float) $boost->boost) }}" required></div>
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $boost->is_active))> Season is on</label>
            </div>
        </div>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save season</button></div>
    </form>

    @if ($boost->exists)
        <form method="post" action="{{ route('admin.season-boosts.destroy', $boost) }}" onsubmit="return confirm('Delete this season?')" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit">Delete season</button>
        </form>
    @endif
@endsection
