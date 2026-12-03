@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Manage Flash News</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Flash News</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container p-4">
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.flash-news.save') }}" method="POST">
                    @csrf
                    
                    <h5 class="mb-3 text-primary"><i class="fa-solid fa-bolt me-2"></i>Flash News Items</h5>
                    <p class="text-muted small">Add news lines that will scroll or display dynamically. Empty fields will be filtered out automatically on save.</p>
                    
                    <div id="news-rows-container">
                        @forelse($news as $item)
                            <div class="news-row row align-items-center mb-3">
                                <div class="col-md-10">
                                    <input type="text" name="news[]" class="form-control" value="{{ old('news.'.$loop->index, $item->news_text) }}" placeholder="Enter flash news content..." required>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger btn-remove-row w-100"><i class="fa-solid fa-trash me-2"></i>Remove</button>
                                </div>
                            </div>
                        @empty
                            <div class="news-row row align-items-center mb-3">
                                <div class="col-md-10">
                                    <input type="text" name="news[]" class="form-control" placeholder="Enter flash news content..." required>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger btn-remove-row w-100" style="display:none;"><i class="fa-solid fa-trash me-2"></i>Remove</button>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6 mb-2">
                            <button type="button" id="btn-add-row" class="btn btn-outline-primary"><i class="fa-solid fa-plus me-2"></i>Add News Row</button>
                        </div>
                        <div class="col-md-6 text-end">
                            <button type="submit" class="submit-btn px-5" style="border: none; padding: 10px 20px; font-weight: bold; border-radius: 4px;"><i class="fa-solid fa-floppy-disk me-2"></i>Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        function toggleRemoveButtons() {
            var rowsCount = $('.news-row').length;
            if (rowsCount <= 1) {
                $('.btn-remove-row').hide();
            } else {
                $('.btn-remove-row').show();
            }
        }

        // Initialize buttons visibility
        toggleRemoveButtons();

        // Add row
        $('#btn-add-row').on('click', function() {
            var newRow = `
                <div class="news-row row align-items-center mb-3">
                    <div class="col-md-10">
                        <input type="text" name="news[]" class="form-control" placeholder="Enter flash news content..." required>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-remove-row w-100"><i class="fa-solid fa-trash me-2"></i>Remove</button>
                    </div>
                </div>
            `;
            $('#news-rows-container').append(newRow);
            toggleRemoveButtons();
        });

        // Remove row
        $(document).on('click', '.btn-remove-row', function() {
            $(this).closest('.news-row').remove();
            toggleRemoveButtons();
        });
    });
</script>
@endsection
