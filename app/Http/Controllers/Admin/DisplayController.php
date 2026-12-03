<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PhotoDisplay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DisplayController extends Controller
{
	public function index(Request $request)
	{
		$entries = $request->get('entries', 10);
		$displayType = $this->displayType($request);
		$headingLabel = PhotoDisplay::headingForType($displayType);
		$routePrefix = $displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display';
		$query = PhotoDisplay::where('display_type', $displayType);

		if ($request->filled('search')) {
			$query->where(function ($builder) use ($request) {
				$builder->where('title', 'like', '%' . $request->search . '%');
			});
		}

		$photoDisplays = $query->latest()->paginate($entries);

		return view('admin.photo-display.index', compact('photoDisplays', 'headingLabel', 'routePrefix'));
	}

	public function create(Request $request)
	{
		$displayType = $this->displayType($request);
		return view('admin.photo-display.create', [
			'headingLabel' => PhotoDisplay::headingForType($displayType),
			'routePrefix' => $displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display',
		]);
	}

	public function store(Request $request)
	{
		$data = $this->validatedData($request);
		$displayType = $this->displayType($request);
		$images = array_slice($request->file('images', []), 0, 100);

		foreach ($images as $image) {
			PhotoDisplay::create([
				'title' => $data['title'],
				'image' => $this->uploadImage($image),
				'display_type' => $displayType,
				'status' => $data['status'],
			]);
		}

		return redirect()->route('admin.' . ($displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display') . '.index')->with('success', count($images) . ' photo display image(s) created successfully.');
	}

	public function edit(Request $request, $id)
	{
		$photoDisplay = PhotoDisplay::findOrFail($id);
		$displayType = $this->displayType($request);

		return view('admin.photo-display.edit', [
			'photoDisplay' => $photoDisplay,
			'headingLabel' => PhotoDisplay::headingForType($displayType),
			'routePrefix' => $displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display',
		]);
	}

	public function update(Request $request, $id)
	{
		$photoDisplay = PhotoDisplay::findOrFail($id);
		$displayType = $this->displayType($request);
		$data = $this->validatedData($request, false);

		$oldImage = $photoDisplay->image;
		if ($request->hasFile('image')) {
			$data['image'] = $this->uploadImage($request->file('image'));
		}

		$photoDisplay->update($data);
		if (isset($data['image']) && $oldImage !== $data['image']) $this->deleteImage($oldImage);

		return redirect()->route('admin.' . ($displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display') . '.index')->with('success', 'Photo display updated successfully.');
	}

	public function destroy(Request $request, $id)
	{
		$photoDisplay = PhotoDisplay::findOrFail($id);
		$displayType = $this->displayType($request);
		$this->deleteImage($photoDisplay->image);
		$photoDisplay->delete();

		return redirect()->route('admin.' . ($displayType === PhotoDisplay::TYPE_DISPLAY_2 ? 'display2' : 'display') . '.index')->with('success', 'Photo display deleted successfully.');
	}

	private function validatedData(Request $request, bool $requireImage = true): array
	{
		if ($requireImage) {
			return $request->validate([
				'title' => 'required|string|max:255',
				'images' => 'required|array|min:1|max:100',
				'images.*' => 'required|image|mimes:jpg,jpeg,png,webp',
				'status' => 'required|in:Active,Inactive',
			]);
		}

		return $request->validate([
			'title' => 'required|string|max:255',
			'image' => 'nullable|image|mimes:jpg,jpeg,png,webp',
			'status' => 'required|in:Active,Inactive',
		]);
	}

	private function uploadImage($file): string
	{
		$directory = public_path('uploads/photo_display');
		File::ensureDirectoryExists($directory);

		$filename = time() . '_' . uniqid() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
		$filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename);

		return 'uploads/photo_display/' . $filename;
	}

	private function deleteImage(?string $imagePath): void
	{
		if ($imagePath && file_exists(public_path($imagePath))) {
			unlink(public_path($imagePath));
		}
	}

	private function displayType(Request $request): string
	{
		return $request->route('display_type', PhotoDisplay::TYPE_DISPLAY_1);
	}
}
