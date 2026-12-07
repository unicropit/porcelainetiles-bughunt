<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLog;
use App\Support\FaviconGenerator;
use App\Support\Settings;
use App\Support\SvgSanitizer;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    private const UPLOAD_DIR = 'uploads/branding';

    public function edit(Settings $settings, ?string $group = null)
    {
        $groups = config('unicrop.settings');
        $group ??= array_key_first($groups);

        abort_unless(isset($groups[$group]), 404);

        return view('admin.settings.edit', [
            'groups' => $groups,
            'group' => $group,
            'fields' => $groups[$group]['fields'],
            'values' => $settings->all(),
            'faviconGenerated' => FaviconGenerator::exists(),
        ]);
    }

    public function update(Request $request, Settings $settings, string $group)
    {
        $fields = config("unicrop.settings.{$group}.fields");

        abort_unless($fields, 404);

        $validated = $request->validate(
            collect($fields)->map(fn ($field) => $field['rules'])->all(),
            [],
            collect($fields)->map(fn ($field) => $field['label'])->all(),
        );

        $values = [];
        $before = $settings->all();

        foreach ($fields as $key => $field) {
            if ($field['type'] === 'boolean') {
                $values[$key] = $request->boolean($key) ? '1' : '0';

                continue;
            }

            if ($field['type'] !== 'image') {
                $values[$key] = isset($validated[$key]) ? trim((string) $validated[$key]) : null;

                continue;
            }

            if ($request->boolean("remove_{$key}")) {
                $this->deleteUpload($settings->get($key));
                $values[$key] = null;
                if ($key === 'favicon') {
                    FaviconGenerator::clear();
                }
            } elseif ($request->hasFile($key)) {
                $path = $this->storeUpload($request->file($key), $key, $field['kind'] ?? 'image');
                $this->deleteUpload($settings->get($key));
                $values[$key] = $path;
            }
        }

        $settings->put($values);

        // Favicon sizes follow the upload and the background choice.
        $notes = '';
        if ($group === 'brand' && ($path = $settings->get('favicon'))) {
            if (Str::endsWith($path, '.png')) {
                $made = FaviconGenerator::generate(public_path($path), (string) $settings->get('favicon_background', 'auto'));
                $notes = $made ? ' Favicon sizes generated ('.$made['background'].' background).' : ' Favicon sizes could not be generated on this server.';
            } else {
                FaviconGenerator::clear();
                $notes = ' SVG favicon saved; upload a PNG as well if you want every size generated for older browsers and phones.';
            }
        }

        $changed = collect($values)->filter(fn ($v, $k) => (string) ($before[$k] ?? '') !== (string) $v)->keys()->all();
        if ($changed) {
            AuditLog::record('settings.updated', "Settings → {$group}: ".implode(', ', $changed), ['group' => $group, 'keys' => $changed]);
        }

        return redirect()
            ->route('admin.settings.edit', $group)
            ->with('status', config("unicrop.settings.{$group}.label").' settings saved.'.$notes);
    }

    /** Checks the upload against the Brand Settings rules and stores it (SVGs are sanitised). */
    private function storeUpload(UploadedFile $file, string $key, string $kind): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $isSvg = $extension === 'svg' || in_array($file->getMimeType(), ['image/svg+xml', 'text/xml', 'application/xml'], true);

        if ($isSvg) {
            $clean = SvgSanitizer::clean((string) file_get_contents($file->getRealPath()));
            if ($clean === null) {
                throw ValidationException::withMessages([$key => 'This SVG file could not be read. Export it again as a plain SVG, or upload a PNG.']);
            }
            File::ensureDirectoryExists(public_path(self::UPLOAD_DIR));
            $path = self::UPLOAD_DIR.'/'.Str::slug($key).'-'.Str::random(8).'.svg';
            file_put_contents(public_path($path), $clean);

            return $path;
        }

        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];
        $error = match ($kind) {
            'logo' => $height && $height < 100 ? "The logo is {$width} × {$height} px. It must be at least 100 px tall (recommended 400 × 100 px or larger)." : null,
            'square' => $width && (abs($width - $height) > max(2, $width * 0.02) || $width < 200) ? "The square logo is {$width} × {$height} px. It must be square and at least 200 × 200 px." : null,
            'favicon' => $width && (abs($width - $height) > 2 || $width < 192) ? "The favicon is {$width} × {$height} px. It must be square, ideally 512 × 512 px (at least 192 × 192)." : null,
            'og' => $width && ($width < 600 || abs($width / max(1, $height) - 1.905) > 0.15) ? "The share image is {$width} × {$height} px. Use 1200 × 630 px." : null,
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages([$key => $error]);
        }

        // Favicons keep PNG (sizes are generated from it); logos keep their transparency as WebP.
        return Uploads::store($file, 'branding', $key, optimize: $kind !== 'favicon');
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, self::UPLOAD_DIR.'/')) {
            Uploads::delete($path);
        }
    }
}
