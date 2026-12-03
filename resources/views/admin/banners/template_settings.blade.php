@extends('admin.layouts.app')

@section('title', 'Template Settings')

@section('content')
<div class="pagetitle">
    <h1>Template Settings</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}">Banner Management</a></li>
            <li class="breadcrumb-item active">Template Settings</li>
        </ol>
    </nav>
</div>

<div class="main-table-container">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $optionNames = app(\App\Services\BannerOptionNameService::class);
    @endphp
    <details class="card p-3 mb-4"><summary class="fw-bold">Rename Template and Option Names</summary>
        <p class="text-muted mt-3">Choose the names shown in banner options. Leave a field blank to restore its original name.</p>
        <form method="POST" action="{{ route('admin.banners.option-names.update') }}">@csrf
            @foreach($optionNames->definitions() as $group => $values)
                <h5 class="mt-3 text-dark">{{ $group === 'expert_certificate_4_7_days.template' ? '7 Days Expert Certificate Template' : ucwords(str_replace(['.', '_'], ' ', $group)) }}</h5>
                @foreach($values as $value)<div class="row mb-2"><div class="col-md-5"><label class="form-label" for="option-{{ md5($group.$value) }}">{{ str_contains($value, 'Days Expert Certificate') ? $optionNames->label($group, $value) : $value }}</label></div><div class="col-md-7"><input class="form-control" id="option-{{ md5($group.$value) }}" name="names[{{ str_replace('.', '__', $group) }}][{{ $value }}]" maxlength="191" value="{{ old('names.'.str_replace('.', '__', $group).'.'.$value, $optionNames->label($group, $value)) }}"></div></div>@endforeach
            @endforeach
            <button class="btn btn-primary mt-3">Save Option Names</button>
        </form>
    </details>
    @include('admin.banners.category_settings')
    <form action="{{ route('admin.banners.template-settings.save') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <!-- Section 1: Welcome Banner -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light py-3">
                <h5 class="mb-0 text-primary"><i class="fa-solid fa-hand-peace me-2"></i>Section 1: Welcome Banner</h5>
            </div>
            <div class="card-body py-4">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Category</label>
                        <input type="text" class="form-control bg-light" value="Welcome Banner" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Upload Template <span class="text-danger">*</span></label>
                        <input type="file" name="welcome_banner_file" class="form-control file-preview-trigger" data-preview-id="welcome-preview" accept="image/png,image/jpeg,image/jpg,image/webp">
                        <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                    </div>
                    <div class="col-md-5 text-center">
                        <label class="form-label fw-bold d-block">Template Preview</label>
                        <div class="preview-container border rounded p-2 d-inline-block bg-light" style="min-width: 200px; min-height: 120px;">
                            <img id="welcome-preview" src="{{ $welcomeSetting ? asset($welcomeSetting->template_file) : '' }}" class="img-fluid rounded {{ $welcomeSetting ? '' : 'd-none' }}" style="max-height: 120px; object-fit: contain;">
                            <span id="welcome-preview-placeholder" class="text-muted d-block py-4 {{ $welcomeSetting ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-2x d-block mb-1"></i>No preview available</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Section 2: Consistency Banner -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light py-3">
                <h5 class="mb-0 text-primary"><i class="fa-solid fa-arrows-spin me-2"></i>Section 2: Consistency Banner (Mode x PV Combinations)</h5>
            </div>
            <div class="card-body py-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%;">Template Mode</th>
                            <th style="width: 20%;">PV</th>
                            <th style="width: 35%;">Upload Template</th>
                            <th style="width: 20%;" class="text-center">Template Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consistencyTemplates as $template)
                            @foreach ($pvs as $pv)
                                @php
                                    $setting = $consistencySettings[$template][$pv] ?? null;
                                    $previewId = "consistency-" . \Illuminate\Support\Str::slug($template) . "-" . \Illuminate\Support\Str::slug($pv) . "-preview";
                                @endphp
                                <tr>
                                    <td class="fw-bold">{{ $optionNames->label('consistency.template', $template) }}</td>
                                    <td class="fw-bold text-secondary">{{ $optionNames->label('consistency.pv', $pv) }}</td>
                                    <td>
                                        <input type="file" name="consistency_banner_files[{{ $template }}][{{ $pv }}]" class="form-control file-preview-trigger" data-preview-id="{{ $previewId }}" accept="image/png,image/jpeg,image/jpg,image/webp">
                                        <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                                    </td>
                                    <td class="text-center">
                                        <div class="preview-container border rounded p-1 d-inline-block bg-light" style="min-width: 150px; min-height: 80px;">
                                            <img id="{{ $previewId }}" src="{{ $setting ? asset($setting->template_file) : '' }}" class="img-fluid rounded {{ $setting ? '' : 'd-none' }}" style="max-height: 80px; object-fit: contain;">
                                            <span id="{{ $previewId }}-placeholder" class="text-muted d-block py-2 {{ $setting ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-lg d-block mb-1"></i>No template</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 3: Income Banner -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light py-3">
                <h5 class="mb-0 text-primary"><i class="fa-solid fa-wallet me-2"></i>Section 3: Income Banner (System x Template Combinations)</h5>
            </div>
            <div class="card-body py-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 20%;">System</th>
                            <th style="width: 25%;">Template Name</th>
                            <th style="width: 35%;">Upload Template</th>
                            <th style="width: 20%;" class="text-center">Template Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($systems as $system)
                            @foreach ($availableTemplates as $baseTemplate)
                                @php
                                    $templateName = ($system === 'LTD System') ? 'DM ' . $baseTemplate : $baseTemplate;
                                    $setting = $incomeSettings[$system][$templateName] ?? null;
                                    $previewId = "income-" . \Illuminate\Support\Str::slug($system) . "-" . \Illuminate\Support\Str::slug($templateName) . "-preview";
                                @endphp
                                <tr>
                                    <td class="fw-bold text-secondary">{{ $optionNames->label('income.system', $system) }}</td>
                                    <td class="fw-bold">{{ $optionNames->label('income.template', $templateName) }}</td>
                                    <td>
                                        <input type="file" name="income_banner_files[{{ $system }}][{{ $templateName }}]" class="form-control file-preview-trigger" data-preview-id="{{ $previewId }}" accept="image/png,image/jpeg,image/jpg,image/webp">
                                        <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                                    </td>
                                    <td class="text-center">
                                        <div class="preview-container border rounded p-1 d-inline-block bg-light" style="min-width: 150px; min-height: 80px;">
                                            <img id="{{ $previewId }}" src="{{ $setting ? asset($setting->template_file) : '' }}" class="img-fluid rounded {{ $setting ? '' : 'd-none' }}" style="max-height: 80px; object-fit: contain;">
                                            <span id="{{ $previewId }}-placeholder" class="text-muted d-block py-2 {{ $setting ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-lg d-block mb-1"></i>No template</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 4: Mode Achievement Banner -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light py-3">
                <h5 class="mb-0 text-primary"><i class="fa-solid fa-trophy me-2"></i>Section 4: Mode Achievement Banner</h5>
            </div>
            <div class="card-body py-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30%;">Mode Name</th>
                            <th style="width: 40%;">Upload Template</th>
                            <th style="width: 30%;" class="text-center">Template Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modes as $mode)
                            @php
                                $setting = $modeSettings->get($mode);
                                $previewId = "mode-" . \Illuminate\Support\Str::slug($mode) . "-preview";
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $optionNames->label('mode_achievement.template', $mode) }}</td>
                                <td>
                                    <input type="file" name="mode_achievement_files[{{ $mode }}]" class="form-control file-preview-trigger" data-preview-id="{{ $previewId }}" accept="image/png,image/jpeg,image/jpg,image/webp">
                                    <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                                </td>
                                <td class="text-center">
                                    <div class="preview-container border rounded p-1 d-inline-block bg-light" style="min-width: 150px; min-height: 80px;">
                                        <img id="{{ $previewId }}" src="{{ $setting ? asset($setting->template_file) : '' }}" class="img-fluid rounded {{ $setting ? '' : 'd-none' }}" style="max-height: 80px; object-fit: contain;">
                                        <span id="{{ $previewId }}-placeholder" class="text-muted d-block py-2 {{ $setting ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-lg d-block mb-1"></i>No template</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 5: Level Achievement Banner -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-header bg-light py-3">
                <h5 class="mb-0 text-primary"><i class="fa-solid fa-chart-line me-2"></i>Section 5: Level Achievement Banner</h5>
            </div>
            <div class="card-body py-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30%;">Level Name</th>
                            <th style="width: 40%;">Upload Template</th>
                            <th style="width: 30%;" class="text-center">Template Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($levels as $level)
                            @php
                                $setting = $levelSettings->get($level);
                                $previewId = "level-" . \Illuminate\Support\Str::slug($level) . "-preview";
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $optionNames->label('level_achievement.template', $level) }}</td>
                                <td>
                                    <input type="file" name="level_achievement_files[{{ $level }}]" class="form-control file-preview-trigger" data-preview-id="{{ $previewId }}" accept="image/png,image/jpeg,image/jpg,image/webp">
                                    <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                                </td>
                                <td class="text-center">
                                    <div class="preview-container border rounded p-1 d-inline-block bg-light" style="min-width: 150px; min-height: 80px;">
                                        <img id="{{ $previewId }}" src="{{ $setting ? asset($setting->template_file) : '' }}" class="img-fluid rounded {{ $setting ? '' : 'd-none' }}" style="max-height: 80px; object-fit: contain;">
                                        <span id="{{ $previewId }}-placeholder" class="text-muted d-block py-2 {{ $setting ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-lg d-block mb-1"></i>No template</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.banners.additional_template_sections')

        <div class="row mt-4">
            <div class="col-lg-12">
                <button type="submit" class="submit-btn py-2 px-4 fs-5"><i class="fa-solid fa-save me-2"></i>Save Template Settings</button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function () {
        // Live Local File Preview
        $('.file-preview-trigger').on('change', function (event) {
            const file = event.target.files[0];
            const previewId = $(this).data('preview-id');
            const imgEl = $('#' + previewId);
            const placeholderEl = $('#' + previewId + '-placeholder');

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imgEl.attr('src', e.target.result).removeClass('d-none');
                    placeholderEl.addClass('d-none');
                };
                reader.readAsDataURL(file);
            }
        });
    });
</script>
@endsection
