@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Content Categories</h1></div>
<div class="main-table-container">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('admin.content-categories.store') }}" class="d-flex gap-2 mb-3">@csrf<label for="category-name">New category</label><input id="category-name" class="form-control" name="name" maxlength="191" required><button class="btn btn-primary">Add Category</button></form>
@foreach($categories as $category)
<div class="d-flex gap-2 mb-3"><form class="d-flex gap-2 flex-grow-1" method="POST" action="{{ route('admin.content-categories.update', $category) }}">@csrf @method('PUT')<input aria-label="Category name" class="form-control" name="name" value="{{ $category->name }}" required maxlength="191"><button class="btn btn-primary">Save</button></form><form method="POST" action="{{ route('admin.content-categories.destroy', $category) }}">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form></div>
@endforeach
<p>Deleting a category removes it from new selections and preserves existing content.</p><a href="{{ route('admin.content.create') }}">Add Content</a>
</div>
@endsection
