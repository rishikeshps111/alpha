@foreach ($additionalTemplateSections as $section)
    @php
        $category = $section['category'];
    @endphp
    <div class="card mb-4 shadow-sm border-0" id="template-section-{{ $category->slug }}">
        <div class="card-header bg-light py-3">
            <h5 class="mb-0 text-primary"><i class="fa-solid fa-award me-2"></i>Section {{ $section['number'] }}: {{ $category->display_name }}{{ $section['uses_mode'] ? ' (Skill Modes)' : '' }}</h5>
        </div>
        <div class="card-body py-4">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 30%;">{{ $section['uses_mode'] ? 'Template Mode' : 'Template Name' }}</th>
                        <th style="width: 40%;">Upload Template</th>
                        <th style="width: 30%;" class="text-center">Template Preview</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['rows'] as $row)
                        @php
                            $setting = $row['setting'];
                            $hasTemplate = $setting?->template_file && is_file(base_path($setting->template_file));
                            $previewId = $category->slug.'-'.$row['key'].'-preview';
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $row['value'] ? app(\App\Services\BannerOptionNameService::class)->label($category->slug.'.template', $row['value']) : $category->display_name }}</td>
                            <td>
                                <input type="file" name="additional_banner_files[{{ $category->slug }}][{{ $row['key'] }}]" class="form-control file-preview-trigger" data-preview-id="{{ $previewId }}" accept="image/png,image/jpeg,image/jpg,image/webp" aria-label="{{ $category->display_name }} {{ $row['value'] ?? '' }} template">
                                <small class="text-muted d-block mt-1">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
                            </td>
                            <td class="text-center">
                                <div class="preview-container border rounded p-1 d-inline-block bg-light" style="min-width: 150px; min-height: 80px;">
                                    <img id="{{ $previewId }}" src="{{ $hasTemplate ? asset($setting->template_file) : '' }}" class="img-fluid rounded {{ $hasTemplate ? '' : 'd-none' }}" style="max-height: 80px; object-fit: contain;" alt="{{ $category->display_name }} {{ $row['value'] ?? '' }} template preview">
                                    <span id="{{ $previewId }}-placeholder" class="text-muted d-block py-2 {{ $hasTemplate ? 'd-none' : '' }}"><i class="fa-regular fa-image fa-lg d-block mb-1"></i>No template</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Add a skill level in Settings before configuring mode templates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endforeach
