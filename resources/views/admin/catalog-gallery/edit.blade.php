@extends('admin.layouts.app')

@section('title', 'Edit ' . $headingLabel)

@section('content')
<h5>Edit {{ $headingLabel }}</h5>

<div class="main-table-container">
	<form action="{{ route('admin.' . $routePrefix . '.update', $gallery->id) }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
		@csrf

		<div class="mb-3 col-lg-4">
			<label>Title <span class="text-danger">*</span></label>
			<input type="text" name="title" class="form-control shadow-none" value="{{ old('title', $gallery->title) }}">
			@error('title') <small style="color:red;">{{ $message }}</small> @enderror
		</div>

		<div class="mb-3 col-lg-4 file-input">
			<label>Upload Image</label>
			<input type="file" name="image" class="form-control shadow-none" accept="image/*">
			@if($gallery->image)
				<img src="{{ asset($gallery->image) }}" alt="{{ $gallery->title }}">
			@endif
			@error('image') <small style="color:red;">{{ $message }}</small> @enderror
		</div>

		<div class="mb-3 col-lg-4">
			<label class="form-label d-block">Status</label>

			<div class="form-check form-check-inline">
				<input class="form-check-input" type="radio" name="status" id="catalog_edit_status_active" value="Active" {{ old('status', $gallery->status) === 'Active' ? 'checked' : '' }}>
				<label class="form-check-label" for="catalog_edit_status_active">Active</label>
			</div>

			<div class="form-check form-check-inline">
				<input class="form-check-input" type="radio" name="status" id="catalog_edit_status_inactive" value="Inactive" {{ old('status', $gallery->status) === 'Inactive' ? 'checked' : '' }}>
				<label class="form-check-label" for="catalog_edit_status_inactive">Inactive</label>
			</div>

			@error('status') <small style="color:red;">{{ $message }}</small> @enderror
		</div>

		<div class="col-lg-12">
			<button type="submit" class="submit-btn">Submit</button>
		</div>
	</form>
</div>
@endsection
