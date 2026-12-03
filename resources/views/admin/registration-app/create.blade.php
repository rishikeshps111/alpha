@extends('admin.layouts.app')

@section('content')
<h5>Add Registration</h5>
<section class="section dashboard"><div class="main-table-container">
    <form action="{{ route('admin.registration-app.store') }}" method="POST">
        @csrf
        <div class="row">
            <div class="col-lg-4 mb-3 o-f-inp"><label>Name <span class="text-danger">*</span></label><input name="name" value="{{ old('name') }}" class="form-control shadow-none" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="col-lg-4 mb-3 o-f-inp"><label>Mobile <span class="text-danger">*</span></label><input name="mobile" value="{{ old('mobile') }}" class="form-control shadow-none" required>@error('mobile')<small class="text-danger">{{ $message }}</small>@enderror</div>
            <div class="col-lg-4 mb-3 o-f-inp"><label>State <span class="text-danger">*</span></label><select id="state_id" name="state_id" class="form-select shadow-none" required><option value="">Select state</option>@foreach($states as $state)<option value="{{ $state->id }}" @selected(old('state_id') == $state->id)>{{ $state->name }}</option>@endforeach</select></div>
            <div class="col-lg-4 mb-3 o-f-inp"><label>District <span class="text-danger">*</span></label><select id="district_id" name="district_id" class="form-select shadow-none" required><option value="">Select district</option></select></div>
            <div class="col-lg-4 mb-3 o-f-inp"><label>Language <span class="text-danger">*</span></label><select name="language_id" class="form-select shadow-none" required><option value="">Select language</option>@foreach($languages as $language)<option value="{{ $language->id }}" @selected(old('language_id') == $language->id)>{{ $language->name }}</option>@endforeach</select></div>
        </div>
        <button class="add-btn" type="submit">Save Registration</button>
        <a href="{{ route('admin.registration-app.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div></section>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$('#state_id').on('change', function () {
    const district = $('#district_id').empty().append('<option value="">Loading...</option>');
    if (!this.value) return district.html('<option value="">Select district</option>');
    $.get('{{ url('/admin/registration-app/states') }}/' + this.value + '/districts', function (items) {
        district.empty().append('<option value="">Select district</option>');
        items.forEach(item => district.append(new Option(item.name, item.id)));
    });
});
$('#state_id').trigger('change');
</script>
@endsection
