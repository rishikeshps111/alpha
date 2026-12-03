<div class="card p-3 mb-4"><h5 class="text-dark">Show / Hide Banner Categories in App</h5>
@foreach(\App\Models\BannerCategory::orderBy('sort_order')->get() as $category)
<form class="d-flex align-items-center gap-3 mb-2" method="POST" action="{{ route('admin.banners.category-visibility', $category) }}">@csrf @method('PUT')
<label class="mb-0 flex-grow-1" for="visibility-{{ $category->id }}">{{ $category->display_name }}</label><input type="hidden" name="enabled" value="0"><div class="form-check form-switch"><input id="visibility-{{ $category->id }}" class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" @checked($category->status === 'Active')><label class="form-check-label" for="visibility-{{ $category->id }}">{{ $category->status === 'Active' ? 'ON' : 'OFF' }}</label></div><button class="btn btn-primary">Save</button></form>
@endforeach</div>
