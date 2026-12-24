<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Villa;
use App\Models\VillaPhoto;
use App\Services\ObjectStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VillaController extends Controller
{
    private const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public function index()
    {
        return view('admin.villas.index', ['villas' => Villa::withCount('bookings')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.villas.form', ['villa' => new Villa(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $slug = Str::slug($data['name']) ?: 'villa';
        $data['slug'] = Villa::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
        $villa = Villa::create($data);

        return $this->afterSave($request, $villa, 'Villa added.');
    }

    public function edit(Villa $villa)
    {
        return view('admin.villas.form', compact('villa'));
    }

    public function update(Request $request, Villa $villa)
    {
        $villa->update($this->validated($request));

        return $this->afterSave($request, $villa, 'Villa updated.');
    }

    public function destroy(Villa $villa)
    {
        if ($villa->bookings()->exists()) {
            return back()->with('error', 'This villa has bookings, so it cannot be deleted. Hide it from the site instead.');
        }
        $villa->delete();

        return back()->with('success', 'Villa deleted.');
    }

    public function destroyPhoto(VillaPhoto $photo)
    {
        $photo->update(['is_deleted' => true]);

        return back()->with('success', 'Photo removed.');
    }

    private function afterSave(Request $request, Villa $villa, string $message)
    {
        $failed = 0;
        foreach ($request->file('photos', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $ext = isset(self::MIME[$ext]) ? $ext : 'jpg';
            try {
                $result = ObjectStorage::put(
                    ObjectStorage::APP_NAME.'/villas/'.$villa->id.'/'.Str::uuid().'.'.$ext,
                    file_get_contents($file->getRealPath()),
                    self::MIME[$ext]
                );
                $villa->photos()->create([
                    'storage_path' => $result['path'],
                    'original_filename' => Str::limit($file->getClientOriginalName(), 200, ''),
                    'content_type' => self::MIME[$ext],
                    'size' => $result['size'] ?? $file->getSize(),
                ]);
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        $redirect = redirect()->route('admin.villas.edit', $villa);

        return $failed
            ? $redirect->with('error', "Villa saved, but {$failed} photo(s) could not be uploaded. Please try those again.")
            : $redirect->with('success', $message);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'name_km' => ['nullable', 'string', 'max:120'],
            'description_km' => ['nullable', 'string', 'max:5000'],
            'weekend_price' => ['nullable', 'numeric', 'min:1', 'max:99999'],
            'holiday_price' => ['nullable', 'numeric', 'min:1', 'max:99999'],
            'location' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'price_per_night' => ['required', 'numeric', 'min:1', 'max:99999'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:500'],
            'bedrooms' => ['required', 'integer', 'min:1', 'max:50'],
            'image_url' => ['nullable', 'url:http,https', 'max:1000'],
            'amenities' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP images.',
            'photos.max' => 'Upload at most 10 photos at a time.',
        ]);
        unset($data['photos']);
        $data['amenities'] = $data['amenities'] ?? '';
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
