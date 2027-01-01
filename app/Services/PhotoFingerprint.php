<?php

namespace App\Services;

use GdImage;

/**
 * A short description of where a picture gets brighter from left to right. It stays nearly the same
 * when a copy is resized, compressed, or made a little brighter.
 */
class PhotoFingerprint
{
    private const int GRID = 16;

    /**
     * Smaller brightness steps are ignored, because compression changes them.
     */
    private const int SMALLEST_STEP = 3;

    /**
     * Pictures with fewer steps, such as a blank wall, look alike without being copies.
     */
    private const int FEWEST_STEPS = 24;

    private const float MAX_DIFFERENCE = 0.25;

    /**
     * 64 hexadecimal characters, or an empty text when the picture is too plain to compare.
     */
    public function of(GdImage $image): string
    {
        $small = imagecreatetruecolor(self::GRID + 1, self::GRID);
        imagecopyresampled($small, $image, 0, 0, 0, 0, self::GRID + 1, self::GRID, imagesx($image), imagesy($image));

        $bits = '';
        for ($y = 0; $y < self::GRID; $y++) {
            for ($x = 0; $x < self::GRID; $x++) {
                $step = $this->brightness($small, $x + 1, $y) - $this->brightness($small, $x, $y);
                $bits .= $step > self::SMALLEST_STEP ? '1' : '0';
            }
        }

        if (substr_count($bits, '1') < self::FEWEST_STEPS) {
            return '';
        }

        return implode('', array_map(fn (string $part): string => dechex((int) bindec($part)), str_split($bits, 4)));
    }

    /**
     * For each fingerprint, the key of the most similar other one, if it is close enough to be a copy.
     *
     * @param  array<int, string>  $fingerprints
     * @param  array<int, string>  $others
     * @return array<int, int>
     */
    public function copies(array $fingerprints, array $others): array
    {
        $others = array_map(function (string $fingerprint): array {
            $bits = $this->bits($fingerprint);

            return [$bits, substr_count($bits, '1')];
        }, $others);
        $copies = [];

        foreach ($fingerprints as $key => $fingerprint) {
            $bits = $this->bits($fingerprint);
            $steps = substr_count($bits, '1');
            $smallestDifference = self::MAX_DIFFERENCE;

            foreach ($others as $otherKey => [$otherBits, $otherSteps]) {
                $different = substr_count($bits ^ $otherBits, "\1");
                $difference = 2 * $different / ($steps + $otherSteps + $different);

                if ($difference < $smallestDifference) {
                    $smallestDifference = $difference;
                    $copies[$key] = $otherKey;
                }
            }
        }

        return $copies;
    }

    private function bits(string $fingerprint): string
    {
        return implode('', array_map(fn (string $digit): string => str_pad(decbin((int) hexdec($digit)), 4, '0', STR_PAD_LEFT), str_split($fingerprint)));
    }

    private function brightness(GdImage $image, int $x, int $y): float
    {
        $color = imagecolorat($image, $x, $y);

        return (($color >> 16 & 255) * 299 + ($color >> 8 & 255) * 587 + ($color & 255) * 114) / 1000;
    }
}
