<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BannerImageService
{
    /** Compress new uploads only. Keep template dimensions when $maxDimension is null. */
    public function store(UploadedFile $file, string $directory, string $filename, ?int $maxDimension = 1920): string
    {
        $source = $file->getPathname();
        $size = @getimagesize($source);
        if (! $size || $size[0] * $size[1] > 40000000) {
            throw ValidationException::withMessages(['image' => 'Choose a valid image with at most 40 megapixels.']);
        }
        File::ensureDirectoryExists($directory);
        $image = @imagecreatefromstring(file_get_contents($source));
        if (! $image) {
            throw new RuntimeException('Unable to read the uploaded image.');
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        try {
            // Preserve phone-photo orientation when removing JPEG metadata.
            if (($size['mime'] ?? '') === 'image/jpeg' && function_exists('exif_read_data')) {
                $orientation = @exif_read_data($source)['Orientation'] ?? 1;
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    imageflip($image, IMG_FLIP_HORIZONTAL);
                }
                $rotation = match ($orientation) {
                    3, 4 => 180, 5, 6 => -90, 7, 8 => 90, default => 0
                };
                if ($rotation) {
                    $rotated = imagerotate($image, $rotation, 0);
                    if ($rotated === false) {
                        throw new RuntimeException('Unable to orient the image.');
                    }
                    imagedestroy($image);
                    $image = $rotated;
                }
            }
            $width = imagesx($image);
            $height = imagesy($image);
            if ($maxDimension && max($width, $height) > $maxDimension) {
                $ratio = $maxDimension / max($width, $height);
                $small = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
                imagealphablending($small, false);
                imagesavealpha($small, true);
                imagecopyresampled($small, $image, 0, 0, 0, 0, imagesx($small), imagesy($small), $width, $height);
                imagedestroy($image);
                $image = $small;
            }
            $filename = pathinfo($filename, PATHINFO_FILENAME).'_'.bin2hex(random_bytes(6)).'.webp';
            $path = $directory.DIRECTORY_SEPARATOR.$filename;
            if (! imagewebp($image, $path, $maxDimension === null ? 90 : 85) || ! is_file($path) || filesize($path) === 0) {
                throw new RuntimeException('Unable to save the compressed image.');
            }

            return $filename;
        } finally {
            imagedestroy($image);
        }
    }
}
