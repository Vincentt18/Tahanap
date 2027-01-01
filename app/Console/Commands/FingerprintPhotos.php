<?php

namespace App\Console\Commands;

use App\Models\Photo;
use App\Services\ListingPhotoStorage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('photos:fingerprint')]
#[Description('Prepare older listing photos for the copied photo warning')]
class FingerprintPhotos extends Command
{
    private const int PHOTOS_PER_RUN = 100;

    public function handle(ListingPhotoStorage $photoStorage): int
    {
        $photos = Photo::query()->whereNull('fingerprint')->oldest('id')->limit(self::PHOTOS_PER_RUN)->get();

        foreach ($photos as $photo) {
            $photo->update(['fingerprint' => $photoStorage->fingerprintOf($photo)]);
        }

        $this->info("Prepared {$photos->count()} photos.");

        return self::SUCCESS;
    }
}
