@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <nav class="tabs" aria-label="Settings sections">
        @foreach ($groups as $key => $g)
            <a href="{{ route('admin.settings.edit', $key) }}" class="tabs__link {{ $key === $group ? 'is-active' : '' }}" @if ($key === $group) aria-current="page" @endif>{{ $g['label'] }}</a>
        @endforeach
    </nav>

    @if (!empty($groups[$group]['intro']))
        <p class="muted" style="margin:0 0 14px">{{ $groups[$group]['intro'] }}</p>
    @endif

    <form method="post" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data" class="card form">
        @csrf
        @method('put')

        @foreach ($fields as $key => $field)
            @if (!empty($field['section']))
                <h3 class="form__section">{{ $field['section'] }}</h3>
            @endif
            @if ($field['type'] === 'boolean')
                <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $values[$key] ?? '') === '1')> {{ $field['label'] }}</label>
                @if (!empty($field['hint']))<p class="field__hint">{{ $field['hint'] }}</p>@endif
                @continue
            @endif
            <div class="field">
                <label for="{{ $key }}">{{ $field['label'] }}</label>

                @if ($field['type'] === 'textarea')
                    <textarea id="{{ $key }}" name="{{ $key }}" rows="{{ $field['rows'] ?? 4 }}" @if (!empty($field['mono'])) class="mono" spellcheck="false" @endif>{{ old($key, $values[$key] ?? '') }}</textarea>
                @elseif ($field['type'] === 'select')
                    <select id="{{ $key }}" name="{{ $key }}">
                        @foreach ($field['options'] as $value => $label)
                            <option value="{{ $value }}" @selected(old($key, $values[$key] ?? $field['default']) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif ($field['type'] === 'image')
                    @php($kind = $field['kind'] ?? 'image')
                    <div class="upload upload--{{ $kind }}" data-upload>
                        <div class="upload__stage {{ in_array($key, ['logo_light'], true) ? 'upload__stage--dark' : '' }}">
                            @if (!empty($values[$key]))
                                <img src="{{ asset($values[$key]) }}" alt="" class="upload__preview" data-upload-preview>
                            @else
                                <img src="" alt="" class="upload__preview" data-upload-preview hidden>
                                <span class="upload__empty" data-upload-empty>No file yet</span>
                            @endif
                        </div>
                        <div class="upload__side">
                            <input id="{{ $key }}" type="file" name="{{ $key }}" accept="{{ $field['accept'] ?? 'image/png,image/jpeg,image/webp' }}" data-upload-input>
                            @if (!empty($field['hint']))<p class="upload__rules"><x-icon name="file" :size="14" /> {{ $field['hint'] }}</p>@endif
                            <p class="upload__info" data-upload-info aria-live="polite"></p>
                            @if (!empty($values[$key]))
                                <label class="check"><input type="checkbox" name="remove_{{ $key }}" value="1"> Remove current file</label>
                            @endif
                        </div>
                    </div>
                    @if ($kind === 'favicon')
                        <div class="tabprev" aria-label="Favicon preview on light and dark browser tabs">
                            @foreach (['light' => 'Light tab', 'dark' => 'Dark tab'] as $mode => $label)
                                <div class="tabprev__tab tabprev__tab--{{ $mode }}">
                                    <img src="{{ $faviconGenerated ? asset(\App\Support\FaviconGenerator::DIR.'/icon-32.png') : (!empty($values[$key]) ? asset($values[$key]) : '') }}" alt="" width="16" height="16" data-favicon-preview>
                                    <span>{{ $settings->get('site_name') }}</span>
                                    <small>{{ $label }}</small>
                                </div>
                            @endforeach
                        </div>
                        <p class="field__hint">Check the icon is clearly visible on both tabs. {{ $faviconGenerated ? 'Generated sizes are in use.' : '' }}</p>
                    @endif
                @else
                    <input id="{{ $key }}" type="{{ $field['type'] }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" @if (!empty($field['placeholder'])) placeholder="{{ $field['placeholder'] }}" @endif>
                @endif

                @if ($field['type'] !== 'image' && !empty($field['hint']))<p class="field__hint">{{ $field['hint'] }}</p>@endif
                @error($key)<p class="field__error">{{ $message }}</p>@enderror
            </div>
        @endforeach

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">Save {{ strtolower($groups[$group]['label']) }}</button>
        </div>
    </form>

    <script>
        // Live preview and size check before upload.
        document.querySelectorAll('[data-upload]').forEach(function (box) {
            var input = box.querySelector('[data-upload-input]');
            var img = box.querySelector('[data-upload-preview]');
            var info = box.querySelector('[data-upload-info]');
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                var url = URL.createObjectURL(file);
                img.src = url; img.hidden = false;
                var empty = box.querySelector('[data-upload-empty]'); if (empty) empty.hidden = true;
                var kb = Math.round(file.size / 1024);
                var probe = new Image();
                probe.onload = function () {
                    info.textContent = 'Selected: ' + (probe.naturalWidth ? probe.naturalWidth + ' × ' + probe.naturalHeight + ' px, ' : '') + kb + ' KB (' + (file.type || 'unknown type') + ')';
                };
                probe.onerror = function () { info.textContent = 'Selected: ' + kb + ' KB'; };
                probe.src = url;
                document.querySelectorAll('[data-favicon-preview]').forEach(function (p) { if (input.name === 'favicon') p.src = url; });
            });
        });
    </script>
@endsection
