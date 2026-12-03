<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashNews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashNewsController extends Controller
{
    public function index(): View
    {
        $news = FlashNews::orderBy('id', 'asc')->get();
        return view('admin.flash_news.index', compact('news'));
    }

    public function save(Request $request): RedirectResponse
    {
        $request->validate([
            'news' => 'nullable|array',
            'news.*' => 'nullable|string|max:1000',
        ]);

        $newsItems = $request->input('news', []);

        // Filter out empty rows
        $filteredItems = array_filter(array_map('trim', $newsItems), function ($value) {
            return $value !== '';
        });

        \DB::transaction(function () use ($filteredItems) {
            FlashNews::query()->delete();

            foreach ($filteredItems as $itemText) {
                FlashNews::create([
                    'news_text' => $itemText,
                ]);
            }
        });

        return redirect()->route('admin.flash-news.index')->with('success', 'Flash news updated successfully.');
    }
}
