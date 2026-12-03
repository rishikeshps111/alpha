<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DayReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DayReminderController extends Controller
{
    private const DAYS = [
        'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday',
    ];

    public function index()
    {
        $reminders = DayReminder::query()->get()->keyBy('day_of_week');

        return view('admin.day-reminders.index', compact('reminders'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        foreach (self::DAYS as $day) {
            if (!$request->hasFile("images.{$day}")) {
                continue;
            }

            $reminder = DayReminder::query()->firstOrNew(['day_of_week' => $day]);
            $previousImage = $reminder->image;
            $reminder->image = $this->uploadImage($request->file("images.{$day}"));
            $reminder->save();

            if ($previousImage && $previousImage !== $reminder->image) {
                $this->deleteImage($previousImage);
            }
        }

        return redirect()->route('admin.day-reminders.index')
            ->with('success', 'Day reminders updated successfully.');
    }

    private function uploadImage($file): string
    {
        $directory = public_path('uploads/day-reminders');
        File::ensureDirectoryExists($directory);

        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return 'uploads/day-reminders/' . $filename;
    }

    private function deleteImage(?string $imagePath): void
    {
        if ($imagePath && File::exists(public_path($imagePath))) {
            File::delete(public_path($imagePath));
        }
    }
}
