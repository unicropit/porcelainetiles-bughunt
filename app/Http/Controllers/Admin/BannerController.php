<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Campaign;
use App\Models\Product;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Home page hero slides (requirements 3). No campaign = a default banner shown when no campaign matches. */
class BannerController extends Controller
{
    public function index()
    {
        return view('admin.banners.index', ['banners' => Banner::whereNull('campaign_id')->orderBy('sort')->orderBy('id')->get()]);
    }

    public function create(Request $request)
    {
        $banner = new Banner(['is_active' => true, 'theme' => 'dark', 'campaign_id' => $request->integer('campaign') ?: null, 'sort' => 10]);

        return view('admin.banners.form', $this->formData($banner));
    }

    public function store(Request $request)
    {
        $banner = Banner::create($this->validated($request));
        $this->handleImages($request, $banner);

        return $this->back($banner, 'Banner created.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', $this->formData($banner));
    }

    public function update(Request $request, Banner $banner)
    {
        $banner->update($this->validated($request));
        $this->handleImages($request, $banner);

        return $this->back($banner, 'Banner saved.');
    }

    public function duplicate(Banner $banner)
    {
        $copy = $banner->replicate();
        $copy->headline = Str::limit($banner->headline.' (copy)', 160, '');
        $copy->is_active = false;
        $copy->save();

        return redirect()->route('admin.banners.edit', $copy)->with('status', 'Copy created (hidden). Edit and switch it on.');
    }

    public function destroy(Banner $banner)
    {
        $campaign = $banner->campaign_id;
        // Images may be shared with a duplicate; only delete files nobody else uses.
        foreach (['image_desktop', 'image_mobile'] as $field) {
            if ($banner->{$field} && ! Banner::whereKeyNot($banner->id)->where($field, $banner->{$field})->exists()) {
                Uploads::delete($banner->{$field});
            }
        }
        $banner->delete();

        return $campaign
            ? redirect()->route('admin.campaigns.edit', $campaign)->with('status', 'Banner deleted.')
            : redirect()->route('admin.banners.index')->with('status', 'Banner deleted.');
    }

    private function back(Banner $banner, string $message)
    {
        Cache::forget('campaigns:active');

        return $banner->campaign_id
            ? redirect()->route('admin.campaigns.edit', $banner->campaign_id)->with('status', $message)
            : redirect()->route('admin.banners.index')->with('status', $message);
    }

    private function formData(Banner $banner): array
    {
        return [
            'banner' => $banner,
            'campaigns' => Campaign::orderBy('name')->get(['id', 'name']),
            'products' => Product::visible()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validated(Request $request): array
    {
        $url = ['nullable', 'string', 'max:500', 'regex:/^(\/[^\s]*|https?:\/\/[^\s]+)$/'];
        $data = $request->validate([
            'campaign_id' => 'nullable|exists:campaigns,id',
            'eyebrow' => 'nullable|string|max:80',
            'headline' => 'required|string|max:160',
            'text' => 'nullable|string|max:400',
            'offer' => 'nullable|string|max:120',
            'cta_label' => 'nullable|string|max:40',
            'cta_url' => $url,
            'cta2_label' => 'nullable|string|max:40',
            'cta2_url' => $url,
            'image_alt' => 'nullable|string|max:190',
            'video_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(www\.)?(youtube\.com|youtu\.be|vimeo\.com|player\.vimeo\.com)\/|\.mp4$/i'],
            'product_ids' => 'nullable|array|max:2',
            'product_ids.*' => 'integer|exists:products,id',
            'theme' => ['required', Rule::in(['dark', 'light'])],
            'sort' => 'nullable|integer|min:0|max:100000',
            'image_desktop' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:min_width=800',
            'image_mobile' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:min_width=400',
        ], ['video_url.regex' => 'Use a YouTube or Vimeo link, or a direct .mp4 file.']);

        unset($data['image_desktop'], $data['image_mobile']);
        $data['product_ids'] = ! empty($data['product_ids']) ? array_map('intval', array_values($data['product_ids'])) : null;
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function handleImages(Request $request, Banner $banner): void
    {
        foreach (['image_desktop', 'image_mobile'] as $field) {
            if ($request->boolean('remove_'.$field)) {
                Uploads::delete($banner->{$field});
                $banner->update([$field => null]);
            }
            if ($request->hasFile($field)) {
                Uploads::delete($banner->{$field});
                $banner->update([$field => Uploads::store($request->file($field), 'banners', Str::slug(Str::limit($banner->headline, 40, '')))]);
            }
        }
    }
}
