<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Villa;
use App\Models\VillaPhoto;
use App\Services\ObjectStorage;
use Illuminate\Support\Facades\File;

class SiteController extends Controller
{
    public function home()
    {
        return view('home', ['villas' => Villa::with('photos')->where('is_active', true)->orderBy('price_per_night')->take(3)->get()]);
    }

    public function villas()
    {
        return view('villas.index', ['villas' => Villa::with('photos')->where('is_active', true)->orderBy('name')->get()]);
    }

    public function show(Villa $villa)
    {
        abort_unless($villa->is_active, 404);

        $nights = [];
        $booked = $villa->bookings()->where('status', 'confirmed')->where('check_out', '>', now()->toDateString())->get();
        foreach ($booked as $b) {
            for ($d = $b->check_in->copy(); $d->lt($b->check_out); $d->addDay()) {
                $nights[$d->toDateString()] = true;
            }
        }

        return view('villas.show', compact('villa', 'nights'));
    }

    public function photo(VillaPhoto $photo)
    {
        abort_if($photo->is_deleted, 404);

        $cache = storage_path('app/photo-cache/'.$photo->id);
        if (! File::exists($cache)) {
            File::ensureDirectoryExists(dirname($cache));
            try {
                File::put($cache, ObjectStorage::get($photo->storage_path));
            } catch (\Throwable $e) {
                report($e);
                abort(502, 'Photo is temporarily unavailable.');
            }
        }

        return response()->file($cache, [
            'Content-Type' => $photo->content_type,
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function paymentQr()
    {
        $path = Setting::get('payment_qr_path');
        abort_unless($path, 404);
        try {
            $file = ObjectStorage::cachedFile($path);
        } catch (\Throwable $e) {
            report($e);
            abort(502, 'Image is temporarily unavailable.');
        }

        return response()->file($file, ['Content-Type' => Setting::get('payment_qr_type') ?: 'image/jpeg', 'Cache-Control' => 'private, max-age=300']);
    }

    public function locale(string $locale)
    {
        session(['locale' => $locale]);

        return back();
    }
}
