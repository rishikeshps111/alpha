<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogGallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class CatalogGalleryController extends Controller
{
	public function index(Request $request)
	{
		$entries = $request->get('entries', 10);
		$headingLabel = 'Catalog Gallery';
		$routePrefix = 'catalog-gallery';
		
		$query = CatalogGallery::query();

		if ($request->filled('search')) {
			$query->where(function ($builder) use ($request) {
				$builder->where('title', 'like', '%' . $request->search . '%');
			});
		}

		$galleries = $query->latest()->paginate($entries);

		return view('admin.catalog-gallery.index', compact('galleries', 'headingLabel', 'routePrefix'));
	}

	public function create(Request $request)
	{
		$routePrefix = 'catalog-gallery';
		$headingLabel = 'Catalog Gallery';

		return view('admin.catalog-gallery.create', compact('routePrefix', 'headingLabel'));
	}

	public function store(Request $request)
	{
		$data = $this->validatedData($request);
		$images = array_slice($request->file('images', []), 0, 100);
		$routePrefix = 'catalog-gallery';

		foreach ($images as $image) {
			CatalogGallery::create([
				'title' => $data['title'],
				'image' => $this->uploadImage($image),
				'status' => $data['status'],
			]);
		}

		return redirect()->route('admin.' . $routePrefix . '.index')->with('success', count($images) . ' catalog gallery image(s) created successfully.');
	}

	public function edit(Request $request, $id)
	{
		$gallery = CatalogGallery::findOrFail($id);
		$routePrefix = 'catalog-gallery';
		$headingLabel = 'Catalog Gallery';

		return view('admin.catalog-gallery.edit', compact('gallery', 'routePrefix', 'headingLabel'));
	}

	public function update(Request $request, $id)
	{
		$gallery = CatalogGallery::findOrFail($id);
		$data = $this->validatedData($request, false);

		if ($request->hasFile('image')) {
			$this->deleteImage($gallery->image);
			$data['image'] = $this->uploadImage($request->file('image'));
		}

		$gallery->update($data);
		$routePrefix = 'catalog-gallery';

		return redirect()->route('admin.' . $routePrefix . '.index')->with('success', 'Catalog gallery updated successfully.');
	}

	public function destroy($id)
	{
		$gallery = CatalogGallery::findOrFail($id);
		$this->deleteImage($gallery->image);
		$gallery->delete();

		$routePrefix = 'catalog-gallery';

		return redirect()->route('admin.' . $routePrefix . '.index')->with('success', 'Catalog gallery deleted successfully.');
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
		$folder = 'uploads/catalog-gallery';
		if (!File::isDirectory($folder)) {
			File::makeDirectory($folder, 0755, true);
		}

		$filename = uniqid() . '.' . $file->getClientOriginalExtension();
		$file->move($folder, $filename);

		return $folder . '/' . $filename;
	}

	private function deleteImage(?string $imagePath): void
	{
		if ($imagePath && File::exists($imagePath)) {
			File::delete($imagePath);
		}
	}
}
