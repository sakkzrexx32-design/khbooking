<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Villa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (env('ADMIN_EMAIL') && env('ADMIN_PASSWORD')) {
            // Created only if missing, so a changed password is never overwritten on restart.
            $admin = User::firstOrCreate(
                ['email' => strtolower(env('ADMIN_EMAIL'))],
                ['name' => 'Admin', 'password' => Hash::make(env('ADMIN_PASSWORD'))]
            );
            $admin->forceFill(['is_admin' => true])->save();
        }

        if (Villa::exists()) {
            return;
        }

        $img = 'https://static.prod-images.emergentagent.com/jobs/5bef6df2-be88-45fb-8542-00adb1dcdfd0/images/';
        $villas = [
            ['Sample: Frangipani Garden Villa', 'Siem Reap', 320, 30, 5, 'aa743264a7dda55eef156cb7635d6fa06da5583751ca3aab305b6b1efcf112eb.jpeg',
                'Private pool, Sound system, BBQ area, Garden lawn, Air conditioning, Parking',
                'Sample listing. A walled garden villa with a long pool and lawn space for birthdays and family gatherings. Edit this text in the admin panel.'],
            ['Sample: Riverside Lantern House', 'Kampot', 280, 24, 4, '5fa2771cc14e95b22b359c9776471e323e5b0fc3601717f5af44f3e139f27097.jpeg',
                'Riverside deck, Infinity pool, Outdoor dining, Kayaks, Wi-Fi',
                'Sample listing. A timber house on the river with a deck made for long dinners and sunset parties. Edit this text in the admin panel.'],
            ['Sample: Sunset Beach Villa', 'Sihanoukville', 450, 50, 6, 'c017af10781cc16264b993b2c37a1e65af2d4eb7701e4b4ba965225b065508f2.jpeg',
                'Beachfront, Pool, Bar counter, DJ booth, Sound system, Staff on site',
                'Sample listing. An open-air beachfront villa with a bar and DJ booth facing the sea. Edit this text in the admin panel.'],
            ['Sample: Skyline Rooftop Villa', 'Phnom Penh', 520, 60, 5, '66972d8174aaed38639aa9a9ce478638f2ec94596c55928c0613794bba3a8789.jpeg',
                'Rooftop pool, City view, Lounge seating, Party lighting, Sound system, Elevator',
                'Sample listing. A city villa with a rooftop pool and lounge for company parties and celebrations. Edit this text in the admin panel.'],
        ];

        foreach ($villas as [$name, $location, $price, $guests, $bedrooms, $image, $amenities, $description]) {
            Villa::create([
                'name' => $name,
                'slug' => \Illuminate\Support\Str::slug(str_replace('Sample: ', '', $name)),
                'location' => $location,
                'description' => $description,
                'price_per_night' => $price,
                'max_guests' => $guests,
                'bedrooms' => $bedrooms,
                'image_url' => $img.$image,
                'amenities' => $amenities,
            ]);
        }
    }
}
