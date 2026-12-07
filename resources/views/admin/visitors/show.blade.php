@extends('layouts.admin')

@section('title', 'Visitor #'.$visitor->id)

@section('content')
    <p class="back"><a href="{{ route('admin.visitors.index') }}">← All visitors</a></p>

    <div class="lead-head card">
        <div>
            <div class="lead-head__tags"><span class="pill">Anonymous</span><span class="muted">Hasn't enquired yet — this becomes their customer history when they do.</span></div>
            <h2 class="lead-head__name">Visitor #{{ $visitor->id }}</h2>
        </div>
    </div>

    @include('admin.partials.journey-stats', ['stats' => $stats])

    <div class="lead-grid">
        <section class="card lead-grid__main">
            <div class="card__head"><h3>Journey</h3></div>
            @include('admin.partials.journey', ['visits' => $visits])
        </section>
        <aside class="lead-grid__side">
            <section class="card">
                <h3 class="card__title">Products of interest</h3>
                @include('admin.partials.interests', ['interests' => $interests])
            </section>
        </aside>
    </div>
@endsection
