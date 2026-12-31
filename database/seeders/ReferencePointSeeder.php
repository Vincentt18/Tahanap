<?php

namespace Database\Seeders;

use App\Models\ReferencePoint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReferencePointSeeder extends Seeder
{
    /**
     * Seed a few well-known places that visitors can search near.
     */
    public function run(): void
    {
        $referencePoints = [
            ['name' => 'University of the Philippines Diliman', 'type' => 'college', 'latitude' => 14.6549, 'longitude' => 121.0645],
            ['name' => 'Ateneo de Manila University', 'type' => 'college', 'latitude' => 14.6407, 'longitude' => 121.0789],
            ['name' => 'Miriam College', 'type' => 'college', 'latitude' => 14.6386, 'longitude' => 121.0778],
            ['name' => 'Eastwood City', 'type' => 'factory', 'latitude' => 14.6091, 'longitude' => 121.0798],
        ];

        foreach ($referencePoints as $point) {
            ReferencePoint::firstOrCreate(
                ['slug' => Str::slug($point['name'])],
                $point + ['is_active' => true],
            );
        }
    }
}
