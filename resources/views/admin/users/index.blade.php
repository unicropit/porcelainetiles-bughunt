@extends('layouts.admin')

@section('title', 'Users')

@section('content')
    <div class="toolbar">
        <p class="muted">Admins manage everything. Sales and Viewer users get the lead and customer screens from Phase 3.</p>
        <a href="{{ route('admin.users.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> Add user</a>
    </div>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td data-label="Name"><strong>{{ $user->name }}</strong> @if ($user->is(auth()->user()))<span class="pill">You</span>@endif</td>
                        <td data-label="Email">{{ $user->email }}</td>
                        <td data-label="Role"><span class="pill pill--{{ $user->role }}">{{ $user->roleLabel() }}</span></td>
                        <td data-label="Status"><span class="pill {{ $user->is_active ? 'pill--ok' : 'pill--off' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span></td>
                        <td data-label="Last sign-in">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="table__actions">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn--outline btn--sm"><x-icon name="edit" :size="16" /> Edit</a>
                            @unless ($user->is(auth()->user()))
                                <form method="post" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete {{ $user->name }}?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn--danger btn--sm" type="submit" aria-label="Delete {{ $user->name }}"><x-icon name="trash" :size="16" /></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
@endsection
