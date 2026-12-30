<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            'tenant' => ['Tahanap Tenant', 'tenant@tahanap.test'],
            'landlord' => ['Tahanap Landlord', 'landlord@tahanap.test'],
            'admin' => ['Tahanap Admin', 'admin@tahanap.test'],
        ];

        foreach ($accounts as $role => [$name, $email]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'landlord_verified_at' => $role === 'landlord' ? now() : null,
                    'privacy_accepted_at' => now(),
                ],
            );
        }

        $landlord = User::where('email', 'landlord@tahanap.test')->firstOrFail();

        $this->call(AmenitySeeder::class);
        $amenities = Amenity::query()->orderBy('id')->get();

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

        $neighborhoods = [
            'Katipunan', 'Diliman', 'Loyola Heights', 'Cubao', 'Project 4',
            'Anonas', 'Eastwood', 'Teachers Village', 'Batasan Hills', 'Commonwealth',
            'Marikina Heights', 'Concepcion', 'Blue Ridge', 'San Roque', 'Bagumbayan',
            'Fairview', 'Tandang Sora', 'Kamias', 'New Manila', 'Masinag',
        ];

        foreach ($neighborhoods as $index => $neighborhood) {
            $title = $neighborhood.' Boarding House';
            $listing = Listing::updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'user_id' => $landlord->id,
                    'title' => $title,
                    'description' => 'A clean, welcoming place to stay near schools, workplaces, and everyday essentials.',
                    'address' => ($index + 10).' Sample Street, '.$neighborhood,
                    'neighborhood' => $neighborhood,
                    'latitude' => 14.58 + (($index % 5) * 0.025),
                    'longitude' => 121.02 + (($index % 4) * 0.025),
                    'status' => $index % 5 === 0 ? 'pending' : 'approved',
                    'is_featured' => $index < 4,
                    'approved_at' => $index % 5 === 0 ? null : now(),
                ],
            );

            Room::updateOrCreate(
                ['listing_id' => $listing->id, 'name' => 'Standard room'],
                [
                    'room_type' => $index % 3 === 0 ? 'private' : 'shared',
                    'monthly_rent' => 3500 + ($index * 250),
                    'deposit' => 3500 + ($index * 250),
                    'monthly_utilities' => $index % 3 === 0 ? 0 : 500 + ($index * 25),
                    'gender_policy' => $index % 4 === 0 ? 'women_only' : 'any',
                    'curfew' => $index % 3 === 0 ? null : '22:00:00',
                    'is_available' => $index % 4 !== 0,
                    'available_from' => $index % 4 === 0 ? now()->addDays(14)->toDateString() : null,
                    'capacity' => $index % 3 === 0 ? 1 : 4,
                    'occupied_beds' => $index % 3 === 0 ? 0 : $index % 4,
                ],
            );

            $listing->amenities()->syncWithoutDetaching(
                $amenities->take(3 + ($index % 4))->pluck('id'),
            );
        }
    }
}
