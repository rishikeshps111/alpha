@extends('admin.layouts.app')
@section('content')

<h5>Edit User</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.users.update',$user->id)}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Distributor Name <span class="text-danger">*</span>@error('name') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="name" value="{{old('name',$user->name)}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Distributor ID <span class="text-danger">*</span>@error('distributor_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="distributor_id" value="{{old('distributor_id',$user->distributor_id)}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Mobile Number <span class="text-danger">*</span>@error('phone') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="phone" value="{{old('phone',$user->phone)}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Whatsapp Number <span class="text-danger">*</span>@error('whatsapp_no') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="whatsapp_no" value="{{old('whatsapp_no' ,$user->whatsapp_no)}}">
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Email <span class="text-danger">*</span>@error('email') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="email" class="form-control shadow-none" name="email" value="{{old('email',$user->email)}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Skill Levels <span class="text-danger">*</span>@error('skill_level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="skill_level" required>
                                <option value="">--Select--</option>
                                @foreach($skillLevels as $skillLevel)
                                    <option value="{{$skillLevel->id}}" {{ $user->skill_level_id == $skillLevel->id ? 'selected' : '' }}>{{$skillLevel->name}} ({{$skillLevel->code}})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Level <span class="text-danger">*</span>@error('level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="level">
                                <option value="">--Select--</option>
                                @foreach($levels as $level)
                                    <option value="{{$level->id}}" {{ $user->level_id == $level->id ? 'selected' : '' }}>{{$level->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Star & Above @error('star_level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="star_level" id="star_level">
                                <option value="">--Select--</option>
                                @foreach($starAboveUsers as $starAboveUser)
                                    <option value="{{$starAboveUser->id}}" {{ (string) old('star_level', $user->star_level_id) === (string) $starAboveUser->id ? 'selected' : '' }}>{{$starAboveUser->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <!--<div class="col-lg-4 mb-3 o-f-inp">-->
                        <!--    <label for="">Star Level <span class="text-danger">*</span>@error('star_level') <small class="text-danger">{{ $message }}</small> @enderror</label>-->
                        <!--    <select class="form-select shadow-none" name="star_level">-->
                        <!--        <option value="">--Select--</option>-->

                        <!--    </select>-->
                        <!--</div>-->

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Director <span class="text-danger">*</span>@error('director') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="director" id="director">
                                <option value="">--Select--</option>
                                @foreach($directors as $direct)
                                <option value="{{$direct->id}}" {{ $user->director_id == $direct->id ? 'selected' : '' }}>{{$direct->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Upline Name <span class="text-danger">*</span>@error('upline_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="upline_id" id="upline">
                                <option value="">--Select--</option>
                                @foreach($uplines as $upline)
                                <option value="{{$upline->id}}" {{ $user->upline_id == $upline->id ? 'selected' : '' }}>{{$upline->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Upline Id </label>
                            <input type="text" class="form-control shadow-none" id="upline_distributor_id" readonly />
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Sponsor @error('sponsor_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="sponsor_id" id="sponsor_id">
                                <option value="">--Select--</option>
                                @foreach($sponsors as $sponsor)
                                <option value="{{$sponsor->id}}" {{ (string) old('sponsor_id', $user->sponsor_id) === (string) $sponsor->id ? 'selected' : '' }}>{{$sponsor->name}} ({{$sponsor->distributor_id}})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Line <span class="text-danger">*</span>@error('line') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="line">
                                <option value="">--Select--</option>
                                @foreach($lines as $line)
                                <option value="{{$line->id}}" {{ $user->line_id == $line->id ? 'selected' : '' }}>{{$line->line_name}}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Jump In <span class="text-danger">*</span>@error('jump_in') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="jump_in">
                                <option value="">--Select--</option>
                                <option value="Get In" {{ $user->jump_in == 'Get In' ? 'selected' : '' }}>Get In</option>
                                <option value="NA" {{ $user->jump_in == 'NA' ? 'selected' : '' }}>NA</option>
                               
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Password <span class="text-danger">*</span>@error('password') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="password" value="{{old('password')}}">
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp file-input">
                            <label for="">Profile Image <span class="text-danger">*</span>@error('profile_image') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="profile_image">
                            @if($user->profile_image)
                                <img src="{{asset($user->profile_image)}}"/>
                            @endif
                        </div>

                        <div class="col-lg-4 mb-4 o-f-inp">
                            <label class="form-label d-block">Status</label>
                            <div class="flex-check">
                                <div class="check-cs-form">
                                    <input class="" type="radio" name="status" id="status_active" value="Active"
                                        {{ old('status',$user->status) == 'Active' ? 'checked' : '' }}>
                                    <label class="" for="status_active">Active</label>
                                </div>

                                <div class="check-cs-form">
                                    <input class="" type="radio" name="status" id="status_inactive" value="Inactive"
                                        {{ old('status',$user->status) == 'Inactive' ? 'checked' : '' }}>
                                    <label class="" for="status_inactive">Inactive</label>
                                </div>
                            </div>
                            @error('status')
                            <small style="color:red;">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="col-lg-4 mb-4 o-f-inp">
                            <label class="form-label d-block">Select Color</label>
                            <div class="flex-check">
                                <div class="check-cs-form">
                                    <input type="radio" name="user_color" id="user_color_none" value="none"
                                        {{ old('user_color', $user->user_color ?? 'none') == 'none' ? 'checked' : '' }}>
                                    <label for="user_color_none">None</label>
                                </div>

                                <div class="check-cs-form">
                                    <input type="radio" name="user_color" id="user_color_red" value="red"
                                        {{ old('user_color', $user->user_color) == 'red' ? 'checked' : '' }}>
                                    <label for="user_color_red">Red</label>
                                </div>

                                <div class="check-cs-form">
                                    <input type="radio" name="user_color" id="user_color_green" value="green"
                                        {{ old('user_color', $user->user_color) == 'green' ? 'checked' : '' }}>
                                    <label for="user_color_green">Green</label>
                                </div>
                            </div>
                            @error('user_color')
                            <small style="color:red;">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="col-lg-12">
                            <button type="submit" class="submit-btn">Submit</button>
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

        let oldCountry = "{{ old('country', $user->country ?? '') }}"; // country_id
        let oldState = "{{ old('state', $user->state ?? '') }}"; // state_id
        let oldCity = "{{ old('city', $user->city ?? '') }}"; // city_id

        // ✅ Load states if editing
        if (oldCountry) {
            loadStates(oldCountry, oldState, oldCity);
        }

        // ✅ Country change
        $("#country").change(function() {
            let country_id = $(this).val();
            loadStates(country_id, null, null);
        });

        // ✅ Load States (from backend)
        function loadStates(country_id, selectedState = null, selectedCity = null) {

            $("#state").html('<option value="">--- Select ---</option>');
            $("#city").html('<option value="">--- Select ---</option>');

            if (country_id) {
                $.ajax({
                    url: "{{ url('admin/get-states') }}/" + country_id,
                    type: "GET",
                    success: function(data) {

                        $.each(data, function(key, value) {

                            let selected = (value.id == selectedState) ? 'selected' : '';

                            $("#state").append(
                                `<option value="${value.id}" ${selected}>${value.name}</option>`
                            );
                        });

                        // ✅ Load cities if editing
                        if (selectedState) {
                            loadCities(selectedState, selectedCity);
                        }
                    }
                });
            }
        }

        // ✅ State change
        $("#state").change(function() {
            let state_id = $(this).val();
            loadCities(state_id, null);
        });

        // ✅ Load Cities (from backend)
        function loadCities(state_id, selectedCity = null) {

            $("#city").html('<option value="">--- Select ---</option>');

            if (state_id) {
                $.ajax({
                    url: "{{ url('admin/get-cities') }}/" + state_id,
                    type: "GET",
                    success: function(data) {

                        $.each(data, function(key, value) {

                            let selected = (value.id == selectedCity) ? 'selected' : '';

                            $("#city").append(
                                `<option value="${value.id}" ${selected}>${value.name}</option>`
                            );
                        });
                    }
                });
            }
        }

    });
</script>
<script>
$(document).ready(function () {

    const adminUserId = "{{ $adminUser->id ?? 1 }}";
    const adminUserName = "{{ $adminUser->name ?? 'Admin User' }}";

    let selectedUpline = "{{ $user->upline_id ?? '' }}";
    let selectedDirector = "{{ old('director', $user->director_id) }}";
    let selectedStarAbove = "{{ old('star_level', $user->star_level_id) }}";

    function loadUplines(directorId, selected = null) {

        if (!directorId) {
            $('#upline').html('<option value="">--Select--</option>');
            return;
        }

        $.ajax({
            url: "{{ url('admin/get-uplines') }}/" + directorId,
            type: 'GET',
            success: function (res) {

                let options = '<option value="">--Select--</option>';

                res.data.forEach(function (item) {

                    let isSelected = selected == item.id ? 'selected' : '';

                    options += `<option value="${item.id}" ${isSelected}>${item.name}</option>`;
                });

                $('#upline').html(options);
            }
        });
    }

    function handleLevelChange() {
        let selectedLevelText = $('select[name="level"] option:selected').text().trim().toLowerCase();
        let isAdminAlreadyInStarAbove = $('#star_level option[value="' + adminUserId + '"]').length > 0;
        let isAdminAlreadyInDirector = $('#director option[value="' + adminUserId + '"]').length > 0;

        if (selectedLevelText === 'diamond director') {
            if (!isAdminAlreadyInStarAbove) {
                let isSelected = selectedStarAbove == adminUserId ? 'selected' : '';
                $('#star_level').append(`<option value="${adminUserId}" ${isSelected}>${adminUserName}</option>`);
            }
            if (!isAdminAlreadyInDirector) {
                let isSelected = selectedDirector == adminUserId ? 'selected' : '';
                $('#director').append(`<option value="${adminUserId}" ${isSelected}>${adminUserName}</option>`);
            }
        } else {
            if (isAdminAlreadyInStarAbove && $('#star_level').val() != adminUserId) {
                $('#star_level option[value="' + adminUserId + '"]').remove();
            }
            if (isAdminAlreadyInDirector && $('#director').val() != adminUserId) {
                $('#director option[value="' + adminUserId + '"]').remove();
            }
        }
    }

    $('select[name="level"]').on('change', handleLevelChange);
    handleLevelChange();

    // 🔹 On change
    $('#director').on('change', function () {
        let directorId = $(this).val();
        loadUplines(directorId);
    });

    if (selectedDirector) {
        loadUplines(selectedDirector, selectedUpline);
    }

});
</script>
<script>
function loadUplineData(id, selected = false) {

    if (id) {
        $.ajax({
            url: "{{ url('admin/upline-details') }}/" + id,
            type: 'GET',
            success: function (res) {

                if (res.status) {
                    $('#upline_distributor_id').val(res.data.distributor_id);
                }
            }
        });
    } else {
        $('#upline_distributor_id').val('');
    }
}

// 🔹 On change
$('#upline').on('change', function () {
    loadUplineData($(this).val());
});

// 🔹 On page load (EDIT MODE)
$(document).ready(function () {
    let selectedUpline = $('#upline').val();

    if (selectedUpline) {
        loadUplineData(selectedUpline);
    }
});
</script>


@endsection