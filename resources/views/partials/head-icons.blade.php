{{-- Favicons: generated sizes (Admin → Settings → Brand) or the uploaded file, else the default. --}}
@php($iconDir = \App\Support\FaviconGenerator::DIR)
@php($favicon = $settings->get('favicon'))
@if (\App\Support\FaviconGenerator::exists())
    @php($v = @filemtime(public_path($iconDir.'/icon-32.png')))
    <link rel="icon" href="{{ asset($iconDir.'/favicon.ico') }}?v={{ $v }}" sizes="48x48">
    @if ($favicon && str_ends_with($favicon, '.svg'))<link rel="icon" href="{{ asset($favicon) }}" type="image/svg+xml">@endif
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset($iconDir.'/icon-32.png') }}?v={{ $v }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset($iconDir.'/icon-16.png') }}?v={{ $v }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset($iconDir.'/icon-180.png') }}?v={{ $v }}">
    <link rel="manifest" href="{{ route('manifest') }}">
@elseif ($favicon)
    <link rel="icon" href="{{ asset($favicon) }}" @if (str_ends_with($favicon, '.svg')) type="image/svg+xml" @endif>
@else
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@endif
