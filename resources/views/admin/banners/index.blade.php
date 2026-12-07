@extends('layouts.admin')

@section('title', 'Home banners')

@section('content')
    <div class="toolbar">
        <p class="muted">Default slides at the top of the home page, shown when no <a href="{{ route('admin.campaigns.index') }}" class="link">campaign</a> matches the visitor. Desktop image at least 1440 × 900 px; a separate phone image (e.g. 800 × 1000 px) is optional.</p>
        <a href="{{ route('admin.banners.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> New banner</a>
    </div>
    <div class="card card--flush">
        @include('admin.banners.table', ['banners' => $banners])
    </div>
@endsection
