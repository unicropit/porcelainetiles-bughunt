{{-- Open follow-ups with done / snooze actions. Expects $items. --}}
@if ($items->isEmpty())
    <p class="muted fu-empty">Nothing here.</p>
@else
    <ul class="fu-list">
        @foreach ($items as $f)
            <li class="fu {{ $f->isOverdue() ? 'is-overdue' : '' }}">
                <div class="fu__when">
                    <strong>{{ $f->due_at->format('d M') }}</strong>
                    <span>{{ $f->due_at->format('h:i A') }}</span>
                </div>
                <div class="fu__what">
                    <span class="pill">{{ $f->channelLabel() }}</span>
                    @if ($f->lead)<a href="{{ route('admin.leads.show', $f->lead) }}"><strong>{{ $f->lead->name }}</strong></a> <span class="ref">{{ $f->lead->reference }}</span>@elseif ($f->customer)<a href="{{ route('admin.customers.show', $f->customer) }}"><strong>{{ $f->customer->name }}</strong></a>@endif
                    @if ($f->note)<p class="muted">{{ $f->note }}</p>@endif
                    <small class="muted">{{ $f->user?->name ?? 'Unassigned' }} · due {{ $f->due_at->diffForHumans() }}</small>
                </div>
                @if (in_array(auth()->user()->role, ['admin', 'sales'], true))
                    <div class="fu__actions">
                        <form method="post" action="{{ route('admin.followups.complete', $f) }}" class="fu__done">
                            @csrf
                            <input name="outcome" placeholder="Outcome (optional)" maxlength="255" aria-label="Outcome">
                            <button class="btn btn--primary btn--sm" type="submit"><x-icon name="check" :size="14" /> Done</button>
                        </form>
                        <form method="post" action="{{ route('admin.followups.snooze', $f) }}" class="fu__snooze">
                            @csrf
                            <select name="days" aria-label="Snooze"><option value="1">+1 day</option><option value="2">+2 days</option><option value="7">+1 week</option></select>
                            <button class="btn btn--ghost btn--sm" type="submit">Snooze</button>
                        </form>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
