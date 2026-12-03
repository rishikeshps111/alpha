@extends('admin.layouts.app')

@section('title', 'Create Banner')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="pagetitle">
    <h1>Create Banner</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}">Banner Management</a></li>
            <li class="breadcrumb-item active">Create Banner</li>
        </ol>
    </nav>
</div>

<div class="main-table-container">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
        @csrf

        <!-- 1. Distributor Select Dropdown -->
        <div class="mb-3 col-lg-6">
            <label class="form-label fw-bold">Select Distributor (Optional)</label>
            <select name="user_id" id="user_id" class="form-control shadow-none select2">
                <option value="">Select Distributor</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}>
                        {{ $user->name }} - {{ $user->distributor_id ?: 'NA' }}{{ $user->phone ? ' - ' . $user->phone : '' }}
                    </option>
                @endforeach
            </select>
            @error('user_id') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- 2. Category Select Dropdown -->
        <div class="mb-3 col-lg-6">
            <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
            <select name="banner_category_id" id="banner_category_id" class="form-select shadow-none" required>
                <option value="">Select Category</option>
                @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        data-slug="{{ $category->slug }}"
                        {{ (string) old('banner_category_id') === (string) $category->id ? 'selected' : '' }}
                    >{{ $category->display_name }}</option>
                @endforeach
            </select>
            @error('banner_category_id') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Dynamic Form Fields -->

        <!-- Welcome Banner: Joiner Name -->
        <div class="mb-3 col-lg-6 d-none" id="field_new_joiner_name">
            <label class="form-label fw-bold">Enter New Joiner Name <span class="text-danger">*</span></label>
            <input type="text" id="new_joiner_name" name="new_joiner_name" class="form-control shadow-none" value="{{ old('new_joiner_name') }}">
            @error('new_joiner_name') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Welcome Banner: Team Leader Name -->
        <div class="mb-3 col-lg-6 d-none" id="field_team_leader_name">
            <label class="form-label fw-bold">Enter Team Leader Name <span class="text-danger">*</span></label>
            <input type="text" id="team_leader_name" name="team_leader_name" class="form-control shadow-none" value="{{ old('team_leader_name') }}">
            @error('team_leader_name') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- User Name (for Consistency, Income, Mode Achievement, Level Achievement) -->
        <div class="mb-3 col-lg-6 d-none" id="field_user_name">
            <label class="form-label fw-bold">Enter Name <span class="text-danger">*</span></label>
            <input type="text" id="user_name" name="user_name" class="form-control shadow-none" value="{{ old('user_name') }}">
            @error('user_name') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- DM Name (for Mode Achievement, Level Achievement) -->
        <div class="mb-3 col-lg-6 d-none" id="field_dm_name">
            <label class="form-label fw-bold">Enter DM Name <span class="text-danger">*</span></label>
            <input type="text" id="dm_name" name="dm_name" class="form-control shadow-none" value="{{ old('dm_name') }}">
            @error('dm_name') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Monthly Income (for Income Banner) -->
        <div class="mb-3 col-lg-6 d-none" id="field_monthly_income">
            <label class="form-label fw-bold">Enter Income (â‚¹) <span class="text-danger">*</span></label>
            <input type="number" min="0" step="0.01" id="monthly_income" name="monthly_income" class="form-control shadow-none" value="{{ old('monthly_income') }}">
            @error('monthly_income') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Choose System (for Income Banner) -->
        <div class="mb-3 col-lg-6 d-none" id="field_selected_system">
            <label class="form-label fw-bold">Choose System <span class="text-danger">*</span></label>
            <select name="selected_system" id="selected_system" class="form-select shadow-none" data-old-value="{{ old('selected_system') }}">
                <option value="LTD System" {{ old('selected_system') === 'LTD System' ? 'selected' : '' }}>LTD System</option>
                <option value="ST System" {{ old('selected_system') === 'ST System' ? 'selected' : '' }}>ST System</option>
            </select>
            @error('selected_system') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Dynamic Dropdown Options (Mode, Template, Level) -->
        <div class="mb-3 col-lg-6 d-none" id="field_template_name">
            <label id="label_template_name" class="form-label fw-bold">Choose Option <span class="text-danger">*</span></label>
            <select name="template_name" id="template_name" class="form-select shadow-none" data-old-value="{{ old('template_name') }}">
                <!-- Dynamic Options -->
            </select>
            @error('template_name') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Upload Picture 1 -->
        <div class="mb-3 col-lg-6 d-none" id="field_source_photo">
            <label id="label_source_photo" class="form-label fw-bold">Choose Picture 1 <span class="text-danger">*</span></label>
            <input type="file" id="source_photo" name="source_photo" class="form-control shadow-none" accept="image/png,image/jpeg,image/jpg,image/webp">
            <small class="text-muted">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
            @error('source_photo') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <!-- Upload Picture 2 -->
        <div class="mb-3 col-lg-6 d-none" id="field_source_photo_2">
            <label class="form-label fw-bold">Choose Picture 2 <span class="text-danger">*</span></label>
            <input type="file" id="source_photo_2" name="source_photo_2" class="form-control shadow-none" accept="image/png,image/jpeg,image/jpg,image/webp">
            <small class="text-muted">Allowed formats: JPG, JPEG, PNG, WEBP (Max: 4MB)</small>
            @error('source_photo_2') <small style="color:red; display:block;">{{ $message }}</small> @enderror
        </div>

        <div class="col-lg-12 mt-3">
            <button type="submit" class="submit-btn py-2 px-4 fs-5"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Generate Banner</button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function () {
        // Initialize Select2 distributor selection
        $('.select2').select2({
            placeholder: 'Select Distributor',
            width: '100%'
        });

        const optionNames = @json(app(\App\Services\BannerOptionNameService::class)->names());
        function renameOptions() {
            const slug = $('#banner_category_id option:selected').data('slug');
            const groups = {template_name: slug + '.template', selected_system: slug + (slug === 'consistency' ? '.pv' : '.system')};
            Object.entries(groups).forEach(([id, group]) => {
                $('#' + id + ' option').each(function () {
                    if (optionNames[group]?.[this.value]) $(this).text(optionNames[group][this.value]);
                });
            });
        }
        $(document).on('change', '#banner_category_id, #selected_system', renameOptions);
        // Dynamic role configurations
        const ltdRoles = @json($ltdRoles);
        const stRoles = @json($stRoles);

        // Autofill name values on select distributor
        $('.select2').on('change', function () {
            const selectedText = $(this).find('option:selected').text().trim();
            if (selectedText && selectedText !== 'Select Distributor') {
                const name = selectedText.split(' - ')[0].trim();
                $('#new_joiner_name').val(name);
                $('#user_name').val(name);
            }
        });

        function updateFormFields() {
            const selectedOption = $('#banner_category_id option:selected');
            const slug = selectedOption.data('slug');

            // 1. Hide all inputs and disable to prevent empty submission
            const allFields = [
                '#field_new_joiner_name',
                '#field_team_leader_name',
                '#field_user_name',
                '#field_dm_name',
                '#field_monthly_income',
                '#field_selected_system',
                '#field_template_name',
                '#field_source_photo',
                '#field_source_photo_2'
            ];

            $(allFields.join(', ')).addClass('d-none');
            $(allFields.join(', ')).find('input, select').prop('disabled', true).prop('required', false);

            if (!slug) {
                return;
            }

            function enableField(fieldId, required = true) {
                $(fieldId).removeClass('d-none');
                $(fieldId).find('input, select').prop('disabled', false).prop('required', required);
            }

            const oldTemplateValue = $('#template_name').data('old-value') || '';

            if (['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'].includes(slug)) {
                enableField('#field_user_name');
                if (slug !== 'happy_delivery') enableField('#field_source_photo');
                $('#label_source_photo').text(slug === 'trophy_achievement' ? 'Your Image with Trophy' : 'Your Image');
                if (slug === 'trophy_achievement') {
                    enableField('#field_template_name');
                    $('#label_template_name').text('Choose Trophy');
                    const trophies = @json(app(\App\Services\BannerOptionNameService::class)->options('trophy_achievement.template', \App\Services\AdditionalBannerTemplateService::TROPHIES));
                    $('#template_name').empty();
                    trophies.forEach(trophy => $('#template_name').append($('<option>', {
                        value: trophy.value,
                        text: trophy.label,
                        selected: trophy.value === oldTemplateValue
                    })));
                }
                if (!['trophy_achievement', 'expert_certificate_4_7_days'].includes(slug)) {
                    enableField('#field_template_name');
                    $('#label_template_name').text('Choose Mode');
                    const modes = @json(\App\Models\SkillLevel::orderBy('id')->pluck('name')->all());
                    $('#template_name').empty();
                    modes.forEach(mode => $('#template_name').append($('<option>', {value: mode, text: mode, selected: mode === oldTemplateValue})));
                    enableField('#field_source_photo_2');
                    $('#field_source_photo_2 label').text(slug === 'mci_achievement' ? 'MCI Payout Image' : 'Products Image');
                }
            } else if (slug === 'welcome') {
                enableField('#field_new_joiner_name');
                enableField('#field_team_leader_name');
                enableField('#field_source_photo', false);
                $('#label_source_photo').html('Upload Photo');

            } else if (slug === 'consistency') {
                enableField('#field_user_name');
                enableField('#field_template_name');
                $('#label_template_name').html('Choose Mode <span class="text-danger">*</span>');

                // Populate Consistency Mode options
                const select = $('#template_name');
                select.empty();
                const options = [
                    { value: 'Learning Mode', text: 'Learning Mode' },
                    { value: 'Teaching Mode', text: 'Teaching Mode' },
                    { value: 'Duplication Mode', text: 'Duplication Mode' },
                    { value: 'SM', text: 'SM' }
                ];
                $.each(options, function(_, opt) {
                    select.append($('<option>', {
                        value: opt.value,
                        text: opt.text,
                        selected: opt.value === oldTemplateValue
                    }));
                });

                // Enable PV dropdown
                enableField('#field_selected_system');
                $('#field_selected_system').find('label').html('Choose PV <span class="text-danger">*</span>');
                const systemSelect = $('#selected_system');
                systemSelect.empty();
                const pvs = ['150pv', '300pv'];
                const oldPVValue = $('#selected_system').data('old-value') || '';
                $.each(pvs, function(_, pv) {
                    systemSelect.append($('<option>', {
                        value: pv,
                        text: pv,
                        selected: pv === oldPVValue
                    }));
                });

                enableField('#field_source_photo');
                $('#label_source_photo').html('Choose Picture 1 <span class="text-danger">*</span>');
                enableField('#field_source_photo_2');

            } else if (slug === 'income') {
                enableField('#field_user_name');
                enableField('#field_monthly_income');
                enableField('#field_selected_system');
                $('#field_selected_system').find('label').html('Choose System <span class="text-danger">*</span>');
                
                const systemSelect = $('#selected_system');
                systemSelect.empty();
                systemSelect.append($('<option>', { value: 'LTD System', text: 'LTD System', selected: 'LTD System' === ($('#selected_system').data('old-value') || 'LTD System') }));
                systemSelect.append($('<option>', { value: 'ST System', text: 'ST System', selected: 'ST System' === $('#selected_system').data('old-value') }));

                enableField('#field_template_name');
                $('#label_template_name').html('Choose Template <span class="text-danger">*</span>');

                // Populate templates dropdown dynamically based on selected system
                function populateIncomeTemplates() {
                    const system = $('#selected_system').val();
                    const roles = (system === 'LTD System') ? ltdRoles : stRoles;
                    const select = $('#template_name');
                    select.empty();
                    $.each(roles, function(_, role) {
                        select.append($('<option>', {
                            value: role,
                            text: role,
                            selected: role === oldTemplateValue
                        }));
                    });
                }

                populateIncomeTemplates();

                $('#selected_system').off('change').on('change', function() {
                    populateIncomeTemplates();
                });

                enableField('#field_source_photo');
                $('#label_source_photo').html('Choose Picture 1 <span class="text-danger">*</span>');
                enableField('#field_source_photo_2');

            } else if (slug === 'mode_achievement') {
                enableField('#field_user_name');
                enableField('#field_dm_name');
                enableField('#field_template_name');
                $('#label_template_name').html('Choose Mode <span class="text-danger">*</span>');

                const select = $('#template_name');
                select.empty();
                const options = [
                    { value: 'FAST START TM (TM)', text: 'Fast start TM' },
                    { value: 'DUPLICATION MODE (DM)', text: 'Duplication mode (DM)' }
                ];
                $.each(options, function(_, opt) {
                    select.append($('<option>', {
                        value: opt.value,
                        text: opt.text,
                        selected: opt.value === oldTemplateValue
                    }));
                });

                enableField('#field_source_photo');
                $('#label_source_photo').html('Choose Picture 1 <span class="text-danger">*</span>');
                enableField('#field_source_photo_2');

            } else if (slug === 'level_achievement') {
                enableField('#field_user_name');
                enableField('#field_dm_name');
                enableField('#field_template_name');
                $('#label_template_name').html('Choose Level <span class="text-danger">*</span>');

                const select = $('#template_name');
                select.empty();
                const options = [
                    '12% ABD Achiever',
                    'Bronze Director',
                    'Silver Director',
                    'Gold Director',
                    'Star Director',
                    'Diamond Director',
                    'Crown Director'
                ];
                $.each(options, function(_, opt) {
                    select.append($('<option>', {
                        value: opt,
                        text: opt,
                        selected: opt === oldTemplateValue
                    }));
                });

                enableField('#field_source_photo');
                $('#label_source_photo').html('Choose Picture 1 <span class="text-danger">*</span>');
                enableField('#field_source_photo_2');
            }
        }

        // Toggle visibility when category changes
        $('#banner_category_id').on('change', function () {
            updateFormFields();
        });

        // Initialize display rules
        updateFormFields();
        renameOptions();
    });
</script>
@endsection
