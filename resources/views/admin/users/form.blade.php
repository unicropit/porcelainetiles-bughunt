@extends('layouts.admin')

@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
    @php($isSelf = $user->exists && $user->is(auth()->user()))
    <p class="back"><a href="{{ route('admin.users.index') }}">← All users</a></p>

    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card form form--narrow">
        @csrf
        @if ($user->exists) @method('put') @endif

        <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role" @disabled($isSelf)>
                @foreach (config('unicrop.roles') as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($isSelf)
                <input type="hidden" name="role" value="{{ $user->role }}">
                <p class="field__hint">You can't change your own role.</p>
            @endif
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="password">{{ $user->exists ? 'New password' : 'Password' }}</label>
                <input id="password" type="password" name="password" autocomplete="new-password" @required(! $user->exists)>
                <p class="field__hint">At least 10 characters with letters and numbers.@if ($user->exists) Leave blank to keep the current one.@endif</p>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
            </div>
        </div>
        @unless ($isSelf)
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Active (can sign in)</label>
        @else
            <input type="hidden" name="is_active" value="1">
        @endunless

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">{{ $user->exists ? 'Save changes' : 'Create user' }}</button>
        </div>
    </form>
@endsection
