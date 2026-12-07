{{-- Links sent to one customer. Expects $links. --}}
@if ($links->isEmpty())
    <p class="muted">No links sent yet.</p>
@else
    <ul class="link-list">
        @foreach ($links as $link)
            <li>
                <a href="{{ route('admin.links.show', $link) }}"><strong>{{ $link->label }}</strong></a>
                <small class="muted block">
                    {{ $link->channelLabel() }} · {{ $link->created_at->diffForHumans() }}
                    @if ($link->opens_count) · <span class="ok-text">opened {{ $link->opens_count }}× · last {{ $link->last_opened_at->diffForHumans() }}</span>@else · not opened yet @endif
                    @if ($link->isExpired()) · expired @endif
                </small>
            </li>
        @endforeach
    </ul>
@endif
