@extends('admin.layouts.app')

@section('content')
    <h5>Edit Type</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.types.update', $type->id) }}" method="POST" class="o-f-inp row">
            @csrf
            @method('PUT')

            <div class="mb-3 col-lg-6">
                <label>Type</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $type->name) }}">
                @error('name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                <label class="form-label d-block">Status</label>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_active" value="Active"
                        {{ old('status', $type->status ?? 'Active') == 'Active' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_active">Active</label>
                </div>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_inactive" value="Inactive"
                        {{ old('status', $type->status ?? '') == 'Inactive' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_inactive">Inactive</label>
                </div>

                @error('status')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>            

          <div class="col-lg-12">
                <button type="submit" class="submit-btn">Update</button>
            </div>
        </form>
    </div>
@endsection