<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\ContentCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class ContentCategoryController extends Controller
{
    public function index()
    {
        return view('admin.content.categories', ['categories' => ContentCategory::orderBy('name')->get()]);
    }
    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:191|unique:content_categories,name']);
        ContentCategory::create($data);
        return back()->with('success', 'Category added.');
    }
    public function update(Request $request, ContentCategory $contentCategory)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:191', Rule::unique('content_categories', 'name')->ignore($contentCategory->id)]]);
        DB::transaction(function () use ($contentCategory, $data) {
            Content::where('category', $contentCategory->name)->update(['category' => $data['name']]);
            $contentCategory->update($data);
        });
        return back()->with('success', 'Category renamed, including existing content.');
    }
    public function destroy(ContentCategory $contentCategory)
    {
        // Archive the option without deleting content or its historical category.
        $contentCategory->delete();
        return back()->with('success', 'Category removed from new selections. Existing content is retained.');
    }
}
