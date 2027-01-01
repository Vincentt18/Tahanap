<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Photo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ListingPhotoStorage
{
    public const int PHOTO_MAX_SIDE = 1600;

    public const int PANORAMA_MAX_SIDE = 4096;

    public const int THUMBNAIL_MAX_SIDE = 800;

    private const int MAX_PIXELS = 64_000_000;

    public function __construct(private PhotoFingerprint $photoFingerprint) {}

    /**
     * Store a compressed copy and a thumbnail. Re-encoding also removes hidden
     * metadata such as GPS coordinates. Images too large to decode are kept as is.
     *
     * @return array{path: string, thumbnail_path: ?string, fingerprint: string}
     */
    public function store(UploadedFile $file, Listing $listing, int $maxSide = self::PHOTO_MAX_SIDE): array
    {
        $image = $this->read($file);

        if ($image === null) {
            $path = $file->storePublicly("listings/{$listing->id}", 'public');
            if (! is_string($path)) {
                throw new RuntimeException('A listing image could not be stored.');
            }

            return ['path' => $path, 'thumbnail_path' => null, 'fingerprint' => ''];
        }

        return [
            'path' => $this->write($this->resize($image, $maxSide), $listing),
            'thumbnail_path' => $this->write($this->resize($image, self::THUMBNAIL_MAX_SIDE), $listing),
            'fingerprint' => $this->photoFingerprint->of($image),
        ];
    }

    /**
     * The fingerprint of a stored photo, or an empty text when its file is missing or unreadable.
     */
    public function fingerprintOf(Photo $photo): string
    {
        $contents = (string) Storage::disk('public')->get($photo->thumbnail_path ?? $photo->path);
        $size = $contents === '' ? false : @getimagesizefromstring($contents);
        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            return '';
        }

        $this->allowLargeImages();
        $image = @imagecreatefromstring($contents);

        return $image instanceof GdImage ? $this->photoFingerprint->of($image) : '';
    }

    public function delete(Photo $photo): void
    {
        $this->deleteFiles([$photo->path, $photo->thumbnail_path]);
    }

    /**
     * @param  array<int, ?string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== [] && ! Storage::disk('public')->delete($paths)) {
            throw new RuntimeException('Listing images could not be deleted.');
        }
    }

    public function deleteAllFor(int $listingId): void
    {
        Storage::disk('public')->deleteDirectory("listings/{$listingId}");
    }

    private function read(UploadedFile $file): ?GdImage
    {
        $size = @getimagesize($file->getRealPath());
        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $this->allowLargeImages();
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image instanceof GdImage) {
            return null;
        }

        imagepalettetotruecolor($image);

        return $size[2] === IMAGETYPE_JPEG ? $this->applyOrientation($image, $file->getRealPath()) : $image;
    }

    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientation = (int) ($exif['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function resize(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }

    private function write(GdImage $image, Listing $listing): string
    {
        ob_start();
        $encoded = imagewebp($image, null, 80);
        $contents = (string) ob_get_clean();
        $path = "listings/{$listing->id}/".Str::random(40).'.webp';

        if (! $encoded || $contents === '' || ! Storage::disk('public')->put($path, $contents, 'public')) {
            throw new RuntimeException('A listing image could not be stored.');
        }

        return $path;
    }

    /**
     * Phone photos need far more memory once decoded than their file size suggests.
     */
    private function allowLargeImages(): void
    {
        $memoryLimit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memoryLimit > 0 && $memoryLimit < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        if ((int) ini_get('max_execution_time') > 0 && function_exists('set_time_limit')) {
            set_time_limit(120);
        }
    }
}
