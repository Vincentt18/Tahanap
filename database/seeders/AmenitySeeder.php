<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AmenitySeeder extends Seeder
{
    /**
     * Seed the utilities and amenities landlords can choose from.
     */
    public function run(): void
    {
        $amenities = [
            ['Water', 'utility'],
            ['Electricity', 'utility'],
            ['Wi-Fi', 'utility'],
            ['Furnished', 'amenity'],
            ['Laundry area', 'amenity'],
            ['Kitchen access', 'amenity'],
            ['Study area', 'amenity'],
            ['Air conditioning', 'amenity'],
            ['Own bathroom', 'amenity'],
            ['Parking', 'amenity'],
        ];

        foreach ($amenities as [$name, $category]) {
            Amenity::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'category' => $category],
            );
        }
    }
}
