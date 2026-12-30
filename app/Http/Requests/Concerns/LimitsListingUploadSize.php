<?php

namespace App\Http\Requests\Concerns;

use App\Models\Listing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

trait LimitsListingUploadSize
{
    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $totalBytes = collect(Arr::wrap($this->file('photos')))
                    ->push($this->file('tour_image'))
                    ->filter(fn (mixed $file): bool => $file instanceof UploadedFile)
                    ->sum(fn (UploadedFile $file): int => (int) $file->getSize());

                if ($totalBytes > Listing::MAX_UPLOAD_MEGABYTES * 1024 * 1024) {
                    $validator->errors()->add(
                        'photos',
                        __('Photos and the 360° image can total up to :max MB per save. Upload fewer files, then add the rest in another save.', ['max' => Listing::MAX_UPLOAD_MEGABYTES]),
                    );
                }

                $listing = $this->route('listing');
                $existingPhotoCount = $listing instanceof Listing
                    ? $listing->photos()->where('kind', 'image')->count()
                    : 0;
                $newPhotoCount = count(Arr::wrap($this->file('photos')));

                if ($newPhotoCount > 0 && $existingPhotoCount + $newPhotoCount > Listing::MAX_PHOTOS) {
                    $validator->errors()->add(
                        'photos',
                        __('A listing can have up to :max photos and this one already has :count. Remove some first.', [
                            'max' => Listing::MAX_PHOTOS,
                            'count' => $existingPhotoCount,
                        ]),
                    );
                }
            },
        ];
    }
}
