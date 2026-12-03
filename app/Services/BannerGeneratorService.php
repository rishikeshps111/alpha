<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class BannerGeneratorService
{
    public function generate(array $payload): string
    {
        $templatePath = $this->resolveTemplatePath($payload['template_path'] ?? null);
        $photoPath = $payload['photo_path'] ?? null;
        $photoPath2 = $payload['photo_path_2'] ?? null;
        $categorySlug = $payload['category_slug'] ?? null;
        // Happy Delivery has one product image. Keep its existing API field key.
        if ($categorySlug === 'happy_delivery') {
            $photoPath = $photoPath2;
            $photoPath2 = null;
        }
        $names = app(BannerOptionNameService::class);
        $payload['template_name'] = $names->label(($categorySlug ?? 'income').'.template', $payload['template_name'] ?? null);
        if ($categorySlug === 'income') $payload['category'] = $names->label('income.system', $payload['category'] ?? null);

        $canvas = $this->createImageFromPath($templatePath);

        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        $width = imagesx($canvas);
        $height = imagesy($canvas);

        $sourcePhoto = null;
        $isDoubleImage = false;
        if ($photoPath && is_file($photoPath)) {
            $sourcePhoto = $this->createImageFromPath($photoPath);
            if ($photoPath2 && is_file($photoPath2)) {
                $sourcePhoto2 = $this->createImageFromPath($photoPath2);
                $this->placeUserPhotos($canvas, $sourcePhoto, $sourcePhoto2, $width, $height, $categorySlug);
                imagedestroy($sourcePhoto2);
                $isDoubleImage = true;
            } else {
                $this->placeUserPhoto($canvas, $sourcePhoto, $width, $height, $categorySlug);
            }
        }

        $this->drawFooterDetails(
            $canvas,
            $width,
            $height,
            (string) ($payload['user_name'] ?? ''),
            (string) ($payload['template_name'] ?? 'Director'),
            (string) ($payload['category'] ?? ''),
            $this->formatIncome($payload['monthly_income'] ?? null),
            (string) ($payload['posted_label'] ?? now()->format('F Y')),
            $categorySlug,
            $payload['team_leader_name'] ?? null,
            $isDoubleImage
        );

        $relativeOutputDirectory = trim((string) ($payload['output_directory'] ?? 'uploads/generated_banners'), '\\/');
        $outputDirectory = public_path($relativeOutputDirectory);
        File::ensureDirectoryExists($outputDirectory);

        $filename = 'banner_' . now()->format('YmdHis') . '_' . Str::lower((string) Str::uuid()) . '.webp';
        $absoluteOutputPath = $outputDirectory . DIRECTORY_SEPARATOR . $filename;

        if (!imagewebp($canvas, $absoluteOutputPath, 90)) {
            throw new RuntimeException('Unable to save the generated banner.');
        }

        if ($sourcePhoto) {
            imagedestroy($sourcePhoto);
        }
        imagedestroy($canvas);

        return $relativeOutputDirectory . '/' . $filename;
    }

    private function resolveTemplatePath(?string $templatePath = null): string
    {
        $candidates = array_filter([
            $templatePath,
            public_path('uploads/banner_templates/default.png'),
            public_path('Banner_1778580803255.png'),
        ]);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('Banner template image not found.');
    }

    private function createImageFromPath(string $path)
    {
        $binary = @file_get_contents($path);

        if ($binary === false) {
            throw new RuntimeException('Unable to read image file: ' . $path);
        }

        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            throw new RuntimeException('Unsupported image format: ' . $path);
        }

        return $image;
    }

    private function placeUserPhoto(
        $canvas,
        $sourcePhoto,
        int $canvasWidth,
        int $canvasHeight,
        ?string $categorySlug = null
    ): void
    {
        if (in_array($categorySlug, ['happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {
            // The certificate opening starts lower than the Trophy artwork.
            [$top, $height] = match ($categorySlug) {
                'happy_delivery' => [416, 620],
                'expert_certificate_4_7_days' => [475, 620],
                default => [448, 653],
            };
            $this->resizeAndPlacePhoto(
                $canvas,
                $sourcePhoto,
                (int) round($canvasWidth * 265 / 1085),
                (int) round($canvasHeight * $top / 1450),
                max(1, (int) round($canvasWidth * 554 / 1085)),
                max(1, (int) round($canvasHeight * $height / 1450))
            );
            return;
        }
        if ($categorySlug === 'welcome') {
            // The Welcome template has a portrait frame in the upper-middle area.
            // Keep the photo inside its inner opening so it does not cover the frame artwork.
            $targetX = (int) round($canvasWidth * (360 / 1080));
            $targetY = (int) round($canvasHeight * (715 / 1568));
            $targetWidth = (int) round($canvasWidth * (365 / 1080));
            $targetHeight = (int) round($canvasHeight * (420 / 1568));

            $this->resizeAndPlacePhoto($canvas, $sourcePhoto, $targetX, $targetY, $targetWidth, $targetHeight);

            return;
        }

        $targetX = (int) round($canvasWidth * 0.499);
        $targetY = (int) round($canvasHeight * 0.304);
        $targetWidth = (int) round($canvasWidth * 0.403);
        $targetHeight = (int) round($canvasHeight * 0.381);

        $this->resizeAndPlacePhoto($canvas, $sourcePhoto, $targetX, $targetY, $targetWidth, $targetHeight);
    }

    private function placeUserPhotos($canvas, $sourcePhoto, $sourcePhoto2, int $canvasWidth, int $canvasHeight, ?string $categorySlug = null): void
    {
        if ($categorySlug === 'mci_achievement') {
            // Inset from the rounded gold borders of the 1083 x 1452 artwork.
            $top = (int) round($canvasHeight * 399 / 1452);
            $width = max(1, (int) round($canvasWidth * 431 / 1083));
            $height = max(1, (int) round($canvasHeight * 529 / 1452));
            $radius = (int) round(min($canvasWidth / 1083, $canvasHeight / 1452) * 35);
            $this->resizeAndPlacePhoto($canvas, $sourcePhoto, (int) round($canvasWidth * 78 / 1083), $top, $width, $height, $radius);
            $this->resizeAndPlacePhoto($canvas, $sourcePhoto2, (int) round($canvasWidth * 574 / 1083), $top, $width, $height, $radius);
            return;
        }
        $yBase = ($categorySlug === 'income') ? 395 : 490;
        $targetY = (int) round($canvasHeight * ($yBase / 1914));
        $targetHeight = (int) round($canvasHeight * (950 / 1914));

        $targetX1 = (int) round($canvasWidth * (180 / 1434));
        $targetWidth1 = (int) round($canvasWidth * (500 / 1434));

        $targetX2 = (int) round($canvasWidth * (730 / 1434));
        $targetWidth2 = (int) round($canvasWidth * (500 / 1434));

        $this->resizeAndPlacePhoto($canvas, $sourcePhoto, $targetX1, $targetY, $targetWidth1, $targetHeight);
        $this->resizeAndPlacePhoto($canvas, $sourcePhoto2, $targetX2, $targetY, $targetWidth2, $targetHeight);
    }

    private function stretchPhoto($canvas, $image, int $x, int $y, int $width, int $height, int $radius = 0): void
    {
        if ($radius === 0) {
            imagecopyresampled($canvas, $image, $x, $y, 0, 0, $width, $height, imagesx($image), imagesy($image));
            return;
        }
        // Follow MCI's rounded inner opening without painting over its gold corners.
        $scaled = imagecreatetruecolor($width, $height);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        $radius = min($radius, intdiv($width, 2), intdiv($height, 2));
        for ($row = 0; $row < $height; $row++) {
            $distance = max(0, $radius - min($row, $height - 1 - $row) - .5);
            $inset = (int) ceil($radius - sqrt($radius * $radius - $distance * $distance));
            imagecopy($canvas, $scaled, $x + $inset, $y + $row, $inset, $row, $width - 2 * $inset, 1);
        }
        unset($scaled);
    }

    private function resizeAndPlacePhoto(
        $canvas,
        $sourcePhoto,
        int $targetX,
        int $targetY,
        int $targetWidth,
        int $targetHeight,
        int $radius = 0
    ): void {
        if ($radius > 0) {
            // Use the Consistency crop first, then clip to the MCI frame's rounded opening.
            $fitted = imagecreatetruecolor($targetWidth, $targetHeight);
            $this->resizeAndPlacePhoto($fitted, $sourcePhoto, 0, 0, $targetWidth, $targetHeight);
            $this->stretchPhoto($canvas, $fitted, $targetX, $targetY, $targetWidth, $targetHeight, $radius);
            unset($fitted);
            return;
        }
        $sourceWidth = imagesx($sourcePhoto);
        $sourceHeight = imagesy($sourcePhoto);

        $targetRatio = $targetWidth / $targetHeight;
        $sourceRatio = $sourceWidth / $sourceHeight;

        if ($sourceRatio > $targetRatio) {
            // Source is wider than target
            $cropHeight = $sourceHeight;
            $cropWidth = (int) round($sourceHeight * $targetRatio);
            $cropX = (int) round(($sourceWidth - $cropWidth) / 2);
            $cropY = 0;
        } else {
            // Source is taller than target
            $cropWidth = $sourceWidth;
            $cropHeight = (int) round($sourceWidth / $targetRatio);
            $cropX = 0;

            // Keep top portion instead of center crop
            $cropY = 0;
        }

        imagecopyresampled(
            $canvas,
            $sourcePhoto,
            $targetX,
            $targetY,
            $cropX,
            $cropY,
            $targetWidth,
            $targetHeight,
            $cropWidth,
            $cropHeight
        );
    }

    private function drawFooterDetails(
        $canvas,
        int $canvasWidth,
        int $canvasHeight,
        string $userName,
        string $templateName,
        string $category,
        string $income,
        string $postedLabel,
        ?string $categorySlug = null,
        ?string $teamLeaderName = null,
        bool $isDoubleImage = false
    ): void {
        if (in_array($categorySlug, ['happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {
            $color = imagecolorallocate($canvas, 255, 255, 255);
            $shadow = imagecolorallocatealpha($canvas, 0, 0, 0, 20);
            $isHappyDelivery = $categorySlug === 'happy_delivery';
            $center = (int) round($canvasWidth * ($isHappyDelivery ? .55 : .5));
            $this->drawCenteredText($canvas, $userName, $canvasWidth / 27, $center, (int) round($canvasHeight * ($isHappyDelivery ? 1326 : 1310) / 1450), $color, $shadow, (int) round($canvasWidth * ($isHappyDelivery ? .63 : 750 / 1085)));
            return;
        }
        if (in_array($categorySlug, ['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {
            $color = imagecolorallocate($canvas, 255, 255, 255);
            $shadow = imagecolorallocatealpha($canvas, 0, 0, 0, 20);
            $this->drawCenteredText($canvas, $userName, $canvasWidth / 25, (int) ($canvasWidth / 2), (int) ($canvasHeight * .86), $color, $shadow, (int) ($canvasWidth * .9));
            if (!in_array($categorySlug, ['trophy_achievement', 'expert_certificate_4_7_days'])) $this->drawCenteredText($canvas, $templateName, $canvasWidth / 35, (int) ($canvasWidth / 2), (int) ($canvasHeight * .93), $color, $shadow, (int) ($canvasWidth * .9));
            return;
        }
        if ($isDoubleImage) {
            $primaryText = imagecolorallocate($canvas, 255, 255, 255);
            $shadowColor = imagecolorallocatealpha($canvas, 0, 0, 0, 35); // Subtle shadow

            if ($categorySlug === 'income') {
                // --- CUSTOM FOR INCOME BANNER WITH TWO IMAGES ---
                $cleanIncome = ltrim($income, 'â‚¹');

                // 1. Draw Income Amount on the left tilted red tag (shifted 5px up and 5px left)
                // Feel free to adjust coordinates: X = 315, Y = 1745, angle = 14, size = canvasWidth / 25
                $this->drawAlignedText(
                    $canvas,
                    $cleanIncome,
                    $canvasWidth / 35.7, // Reduced font size by 30% (was $canvasWidth / 25)
                    (int) round($canvasWidth * (240 / 1434)),
                    (int) round($canvasHeight * (1740 / 1914)), // Aligned precisely with 'Rs.' (between 1730 and 1760)
                    $primaryText,
                    $shadowColor,
                    'left',
                    (int) round($canvasWidth * 0.35),
                    14.0 // angle in degrees
                );

                // 2. Draw User Name centered in the right red block (above the white card) (shifted 5px up)
                // Feel free to adjust coordinates: X = 970, Y = 1575, size = canvasWidth / 22
                $this->drawCenteredText(
                    $canvas,
                    $userName,
                    $canvasWidth / 22,
                    (int) round($canvasWidth * (970 / 1434)),
                    (int) round($canvasHeight * (1520 / 1914)),
                    $primaryText,
                    $shadowColor,
                    (int) round($canvasWidth * 0.5)
                );
            } elseif ($categorySlug === 'consistency') {
                // --- FOR CONSISTENCY BANNERS ---
                $this->drawCenteredText(
                    $canvas,
                    $userName,
                    $canvasWidth / 27.5, // Reduced font size by 20%
                    (int) round($canvasWidth * 0.5),
                    (int) round($canvasHeight * (1800 / 1914)), // Lower to clear 150 PV wax seal
                    $primaryText,
                    $shadowColor,
                    (int) round($canvasWidth * 0.8)
                );
            } else {
                // --- FOR MODE / LEVEL ACHIEVEMENT BANNERS ---
                $this->drawCenteredText(
                    $canvas,
                    $userName,
                    $canvasWidth / 27.5, // Reduced font size by 20%
                    (int) round($canvasWidth * 0.5),
                    (int) round($canvasHeight * (1740 / 1914)), // Higher up since there is no large wax seal
                    $primaryText,
                    $shadowColor,
                    (int) round($canvasWidth * 0.8)
                );
            }

            return;
        }

        if ($categorySlug === 'welcome' || \Illuminate\Support\Str::contains(strtolower($category), 'welcome')) {
            $primaryText = imagecolorallocate($canvas, 255, 255, 255);
            $shadowColor = imagecolorallocatealpha($canvas, 0, 0, 0, 127); // Fully transparent (no shadow)

            // Keep the joiner name in the dedicated band below the NEW LEADER (LM) heading.
            $this->drawCenteredText(
                $canvas,
                $userName,
                $canvasWidth / 27.7,
                (int) round($canvasWidth * 0.5),
                (int) round($canvasHeight * (550 / 1568)),
                $primaryText,
                $shadowColor,
                (int) round($canvasWidth * (620 / 1080))
            );

            // Draw the leader's name in the labelled line beneath the portrait frame.
            if ($teamLeaderName) {
                $this->drawCenteredText(
                    $canvas,
                    $teamLeaderName,
                    $canvasWidth / 52,
                    (int) round($canvasWidth * 0.5),
                    (int) round($canvasHeight * (1305 / 1568)),
                    $primaryText,
                    $shadowColor,
                    (int) round($canvasWidth * (180 / 1080))
                );
            }

            return;
        }

        $panelX1 = (int) round($canvasWidth * 0.07);
        $panelY1 = (int) round($canvasHeight * 0.775);
        $panelX2 = (int) round($canvasWidth * 0.93);
        $panelY2 = (int) round($canvasHeight * 0.955);

        $panelBackground = imagecolorallocatealpha($canvas, 6, 6, 6, 38);
        imagefilledrectangle($canvas, $panelX1, $panelY1, $panelX2, $panelY2, $panelBackground);

        $primaryText = imagecolorallocate($canvas, 255, 255, 255);
        $accentText = imagecolorallocate($canvas, 244, 219, 94);
        $mutedText = imagecolorallocate($canvas, 235, 235, 235);
        $shadowColor = imagecolorallocatealpha($canvas, 0, 0, 0, 35);

        $this->drawCenteredText(
            $canvas,
            Str::upper($userName),
            $canvasWidth / 20,
            (int) round($canvasWidth * 0.5),
            (int) round($canvasHeight * 0.855),
            $primaryText,
            $shadowColor,
            (int) round($canvasWidth * 0.76)
        );

        $this->drawCenteredText(
            $canvas,
            Str::upper($templateName),
            $canvasWidth / 34,
            (int) round($canvasWidth * 0.5),
            (int) round($canvasHeight * 0.892),
            $accentText,
            $shadowColor,
            (int) round($canvasWidth * 0.72)
        );

        $this->drawCenteredText(
            $canvas,
            Str::upper($category),
            $canvasWidth / 42,
            (int) round($canvasWidth * 0.5),
            (int) round($canvasHeight * 0.927),
            $accentText,
            $shadowColor,
            (int) round($canvasWidth * 0.72)
        );

        if ($income !== '') {
            $this->drawCenteredText(
                $canvas,
                $income,
                $canvasWidth / 36,
                (int) round($canvasWidth * 0.5),
                (int) round($canvasHeight * 0.958),
                $mutedText,
                $shadowColor,
                (int) round($canvasWidth * 0.72)
            );
        }

        $this->drawAlignedText(
            $canvas,
            Str::upper($postedLabel),
            $canvasWidth / 28,
            (int) round($canvasWidth * 0.92),
            (int) round($canvasHeight * 0.81),
            $primaryText,
            $shadowColor,
            'right',
            (int) round($canvasWidth * 0.2)
        );
    }

    private function drawCenteredText($canvas, string $text, float $initialFontSize, int $centerX, int $baselineY, int $color, int $shadowColor, int $maxWidth, float $angle = 0.0): void
    {
        $this->drawAlignedText($canvas, $text, $initialFontSize, $centerX, $baselineY, $color, $shadowColor, 'center', $maxWidth, $angle);
    }

    private function drawAlignedText($canvas, string $text, float $initialFontSize, int $anchorX, int $baselineY, int $color, int $shadowColor, string $alignment, int $maxWidth, float $angle = 0.0): void
    {
        $text = trim($text);

        if ($text === '') {
            return;
        }

        $fontPath = $this->resolveFontPath(Str::contains($text, 'â‚¹') ? true : false);
        $fontSize = $initialFontSize;

        if ($fontPath) {
            while ($fontSize > 12) {
                $box = imagettfbbox((int) round($fontSize), 0, $fontPath, $text);
                $width = (int) abs($box[2] - $box[0]);

                if ($width <= $maxWidth) {
                    break;
                }

                $fontSize -= 1;
            }

            $box = imagettfbbox((int) round($fontSize), 0, $fontPath, $text);
            $textWidth = (int) abs($box[2] - $box[0]);

            if ($alignment === 'center') {
                $x = (int) round($anchorX - ($textWidth / 2));
            } elseif ($alignment === 'right') {
                $x = (int) round($anchorX - $textWidth);
            } else {
                $x = $anchorX;
            }

            $shadowColors = imagecolorsforindex($canvas, $shadowColor);
            if ($shadowColors && isset($shadowColors['alpha']) && $shadowColors['alpha'] < 127) {
                imagettftext($canvas, (int) round($fontSize), $angle, $x + 3, $baselineY + 3, $shadowColor, $fontPath, $text);
            }
            imagettftext($canvas, (int) round($fontSize), $angle, $x, $baselineY, $color, $fontPath, $text);

            return;
        }

        $fallbackFont = 5;
        $textWidth = imagefontwidth($fallbackFont) * strlen($text);

        if ($alignment === 'center') {
            $x = (int) round($anchorX - ($textWidth / 2));
        } elseif ($alignment === 'right') {
            $x = (int) round($anchorX - $textWidth);
        } else {
            $x = $anchorX;
        }

        $shadowColors = imagecolorsforindex($canvas, $shadowColor);
        if ($shadowColors && isset($shadowColors['alpha']) && $shadowColors['alpha'] < 127) {
            imagestring($canvas, $fallbackFont, $x + 2, $baselineY - 16 + 2, $text, $shadowColor);
        }
        imagestring($canvas, $fallbackFont, $x, $baselineY - 16, $text, $color);
    }

    private function resolveFontPath(bool $preferRegular = false): ?string
    {
        $candidates = $preferRegular
            ? [
                base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'),
            ]
            : [
                base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
                base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'),
            ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function formatIncome(mixed $income): string
    {
        if ($income === null || $income === '') {
            return '';
        }

        return 'â‚¹' . number_format((float) $income, 2);
    }
}
