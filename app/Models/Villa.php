<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Villa extends Model
{
    protected $fillable = [
        'name', 'name_km', 'slug', 'location', 'description', 'description_km', 'price_per_night',
        'weekend_price', 'holiday_price', 'max_guests', 'bedrooms', 'image_url', 'amenities', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'price_per_night' => 'decimal:2'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function photos()
    {
        return $this->hasMany(VillaPhoto::class)->where('is_deleted', false)->orderBy('id');
    }

    public function displayName(?string $locale = null): string
    {
        return (($locale ?? app()->getLocale()) === 'km' && $this->name_km) ? $this->name_km : $this->name;
    }

    public function displayDescription(): string
    {
        return (app()->getLocale() === 'km' && $this->description_km) ? $this->description_km : $this->description;
    }

    // Friday and Saturday nights count as weekend; a holiday price wins over the weekend price.
    public function nightPrice(CarbonInterface $night, array $holidays): float
    {
        if ($this->holiday_price && in_array($night->toDateString(), $holidays, true)) {
            return (float) $this->holiday_price;
        }
        if ($this->weekend_price && in_array($night->dayOfWeek, [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY], true)) {
            return (float) $this->weekend_price;
        }

        return (float) $this->price_per_night;
    }

    public function totalFor(string $checkIn, string $checkOut): float
    {
        $holidays = Setting::holidays();
        $total = 0.0;
        for ($d = Carbon::parse($checkIn); $d->lt(Carbon::parse($checkOut)); $d->addDay()) {
            $total += $this->nightPrice($d, $holidays);
        }

        return round($total, 2);
    }

    public function gallery(): array
    {
        $urls = $this->photos->map->url()->all();

        return $this->image_url ? array_merge([$this->image_url], $urls) : $urls;
    }

    public function cover(): ?string
    {
        return $this->gallery()[0] ?? null;
    }

    public function amenityList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->amenities))));
    }
}
