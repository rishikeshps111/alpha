<?php

namespace App\Services;

class QuizReportImageService
{
    public function renderAttendance(array $report, string $period, ?string $profilePath): string
    {
        $weekly = $period === 'weekly';
        $image = imagecreatetruecolor(900, $weekly ? 1040 : 900);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $ink = imagecolorallocate($image, 23, 38, 66);
        $accent = imagecolorallocate($image, 54, 66, 155);
        $paper = imagecolorallocate($image, 255, 255, 255);
        $tint = imagecolorallocate($image, 237, 241, 255);
        imagefill($image, 0, 0, $tint);
        imagefilledrectangle($image, 28, 26, 871, ($weekly ? 1040 : 900) - 27, $paper);
        $this->text($image, $font, $ink, 'Crown Attendance', 450, 93, 760, 38);
        $this->text($image, $font, $accent, $weekly ? 'Weekly report' : 'Day '.$report['day'], 450, 145, 740, 24);

        $profile = $report['user'];
        $this->avatar($image, $profilePath, $weekly ? 190 : 450, 254, $tint);
        $nameCenter = $weekly ? 565 : 450;
        $this->text($image, $font, $ink, $profile['name'], $nameCenter, $weekly ? 251 : 423, $weekly ? 510 : 740, 33);
        $this->text($image, $font, $accent, $profile['mode'] ?? '—', $nameCenter, $weekly ? 302 : 475, 390, 25);

        if ($weekly) {
            imagefilledrectangle($image, 67, 356, 832, 414, $accent);
            foreach (['Date', 'Submitted', 'Experience'] as $column => $header) {
                $this->text($image, $font, $paper, $header, 193 + $column * 255, 393, 230, 20);
            }
            foreach ($report['weekly_rows'] as $index => $row) {
                $top = 415 + $index * 65;
                if ($index % 2 === 0) {
                    imagefilledrectangle($image, 67, $top, 832, $top + 64, $tint);
                }
                $this->text($image, $font, $ink, date('d M Y', strtotime($row['date'])), 193, $top + 42, 230, 19);
                $this->text($image, $font, $ink, $row['submitted'] ? 'Yes' : 'No', 448, $top + 42, 230, 19);
                $this->text($image, $font, $ink, $row['experience_status'] ?? '—', 703, $top + 42, 230, 19);
            }
            $this->text($image, $font, $accent, 'Overall experience', 234, 923, 370, 22);
            $this->text($image, $font, $accent, 'Completed days', 666, 923, 370, 22);
            $this->text($image, $font, $ink, $report['overall_experience_status'] ?? '—', 234, 971, 370, 23);
            $this->text($image, $font, $ink, $report['completed_days'].' / '.$report['total_days'], 666, 971, 370, 23);
        } else {
            $at = \Carbon\CarbonImmutable::parse($report['submitted_at'])->timezone(DailyLevelService::TIMEZONE);
            $this->text($image, $font, $ink, $at->format('d M Y'), 238, 566, 345, 23);
            $this->text($image, $font, $ink, $at->format('g:i A').' IST', 662, 566, 345, 23);
            imagefilledrectangle($image, 69, 642, 830, 777, $tint);
            $this->text($image, $font, $accent, 'Your Crown Attendance was', 450, 701, 700, 28);
            $this->text($image, $font, $accent, 'submitted successfully.', 450, 747, 700, 28);
        }

        ob_start();
        try {
            imagepng($image);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function avatar($image, ?string $profilePath, int $x, int $y, int $background): void
    {
        $diameter = 164;
        imagefilledellipse($image, $x, $y, $diameter, $diameter, $background);
        $placeholder = imagecolorallocate($image, 98, 110, 171);
        imagefilledellipse($image, $x, $y - 21, 44, 44, $placeholder);
        imagefilledellipse($image, $x, $y + 34, 86, 56, $placeholder);
        if (!$profilePath || !str_starts_with($profilePath, 'uploads/')) {
            return;
        }
        foreach ([base_path(), public_path()] as $directory) {
            $root = realpath($directory.'/uploads');
            $file = realpath($directory.'/'.$profilePath);
            if (!$root || !$file || !str_starts_with($file, $root.DIRECTORY_SEPARATOR) || !is_file($file)) {
                continue;
            }
            $size = @getimagesize($file);
            if (!$size || $size[0] * $size[1] > 16_000_000 || filesize($file) > 8 * 1024 * 1024) {
                return;
            }
            $source = @imagecreatefromstring(file_get_contents($file));
            if (!$source) {
                return;
            }
            $cropSize = min($size[0], $size[1]);
            $crop = imagecreatetruecolor($diameter, $diameter);
            imagecopyresampled($crop, $source, 0, 0, intdiv($size[0] - $cropSize, 2), intdiv($size[1] - $cropSize, 2),
                $diameter, $diameter, $cropSize, $cropSize);
            $radius = intdiv($diameter, 2);
            for ($row = 0; $row < $diameter; $row++) {
                $half = (int) sqrt($radius ** 2 - ($row - $radius) ** 2);
                imagecopy($image, $crop, $x - $half, $y - $radius + $row, $radius - $half, $row, $half * 2, 1);
            }
            return;
        }
    }

    /** Render only the weekly/monthly summaries; the JSON report retains its history. */
    public function render(array $report): string
    {
        $image = imagecreatefrompng(resource_path('images/quiz-report-template.png'));
        try {
            $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
            $ink = imagecolorallocate($image, 12, 18, 27);
            foreach (['weekly', 'monthly'] as $index => $period) {
                $top = $index === 0 ? 231 : 312;
                $bottom = $index === 0 ? 310 : 390;
                $background = imagecolorallocate($image, ...($index === 0 ? [255, 255, 255] : [224, 240, 254]));
                // Clear sample values while preserving the supplied frame and dividers.
                foreach ([[69, 756], [760, 1067], [1071, 1532]] as [$left, $right]) {
                    imagefilledrectangle($image, $left, $top, $right, $bottom, $background);
                }
                $row = $report[$period];
                $status = $row['experience_status'];
                $rgb = match ($status) {
                    'High' => [184, 235, 197],
                    'Moderate' => [192, 223, 255],
                    default => [255, 235, 142],
                };
                $badge = imagecolorallocate($image, ...$rgb);
                imagefilledrectangle($image, 1208, $top + 13, 1417, $top + 68, $badge);
                imagefilledellipse($image, 1208, $top + 40, 56, 56, $badge);
                imagefilledellipse($image, 1417, $top + 40, 56, 56, $badge);
                $this->text($image, $font, $ink, $row['period'], 412, $top + 53, 650, 28);
                $this->text($image, $font, $ink, (string) $row['days'], 914, $top + 53, 270, 29);
                $this->text($image, $font, $ink, $status, 1312, $top + 52, 245, 24);
            }
            ob_start();
            try {
                imagepng($image);
                return ob_get_contents();
            } finally {
                ob_end_clean();
            }
        } finally {
            unset($image);
        }
    }

    private function text($image, string $font, int $color, string $text, int $center, int $baseline, int $maxWidth, int $size): void
    {
        do {
            $box = imagettfbbox($size, 0, $font, $text);
            $width = $box[2] - $box[0];
            if ($width <= $maxWidth || $size <= 12) break;
            $size--;
        } while (true);
        imagettftext($image, $size, 0, (int) round($center - $width / 2 - $box[0]), $baseline, $color, $font, $text);
    }
}
