@extends('admin.layouts.app')
@section('content')

<h5>Add User</h5>
<section class="section dashboard ">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.users.store')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Distributor Name <span class="text-danger">*</span>@error('name') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="name" value="{{old('name')}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Distributor ID <span class="text-danger">*</span>@error('distributor_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="distributor_id" value="{{old('distributor_id')}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Mobile Number <span class="text-danger">*</span>@error('phone') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="phone" value="{{old('phone')}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Whatsapp Number <span class="text-danger">*</span>@error('whatsapp_no') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="whatsapp_no" value="{{old('whatsapp_no')}}">
                        </div>
                        
                         <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Email <span class="text-danger">*</span>@error('email') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="email" class="form-control shadow-none" name="email" value="{{old('email')}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Skill Levels <span class="text-danger">*</span>@error('skill_level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="skill_level" required>
                                <option value="">--Select--</option>
                                @foreach($skillLevels as $skillLevel)
                                    <option value="{{$skillLevel->id}}" {{ (string) old('skill_level') === (string) $skillLevel->id ? 'selected' : '' }}>{{$skillLevel->name}} ({{$skillLevel->code}})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Level @error('level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="level">
                                <option value="">--Select--</option>
                                @foreach($levels as $level)
                                    <option value="{{$level->id}}" {{ (string) old('level') === (string) $level->id ? 'selected' : '' }}>{{$level->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Star & Above @error('star_level') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="star_level" id="star_level">
                                <option value="">--Select--</option>
                                @foreach($starAboveUsers as $starAboveUser)
                                    <option value="{{$starAboveUser->id}}" {{ (string) old('star_level') === (string) $starAboveUser->id ? 'selected' : '' }}>{{$starAboveUser->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <!--<div class="col-lg-4 mb-3 o-f-inp">-->
                        <!--    <label for="">Star Level @error('star_level') <small class="text-danger">{{ $message }}</small> @enderror</label>-->
                        <!--    <select class="form-select shadow-none" name="star_level">-->
                        <!--        <option value="">--Select--</option>-->
                                
                        <!--    </select>-->
                        <!--</div> -->
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Director @error('director') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="director" id="director">
                                <option value="">--Select--</option>
                                 @foreach($directors as $direct)
                                <option value="{{$direct->id}}" {{ (string) old('director') === (string) $direct->id ? 'selected' : '' }}>{{$direct->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Upline Name @error('upline_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="upline_id" id="upline">
                                <option value="">--Select--</option>
                                @foreach($uplines as $upline)
                                <option value="{{$upline->id}}" >{{$upline->name}}</option>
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
                                <option value="{{$sponsor->id}}" {{ (string) old('sponsor_id') === (string) $sponsor->id ? 'selected' : '' }}>{{$sponsor->name}} ({{$sponsor->distributor_id}})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Line @error('line') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="line">
                                <option value="">--Select--</option>
                                 @foreach($lines as $line)
                                    <option value="{{$line->id}}">{{$line->line_name}}</option>
                                @endforeach
                            </select>
                        </div>
                        
                         <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Jump In <span class="text-danger">*</span>@error('jump_in') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select class="form-select shadow-none" name="jump_in">
                                <option value="">--Select--</option>
                                <option value="Get In">Get In</option>
                                <option value="NA">NA</option>
                               
                            </select>
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Password <span class="text-danger">*</span>@error('password') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="password" class="form-control shadow-none" name="password">
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Confirm Password <span class="text-danger">*</span>@error('confirm_password') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="password" class="form-control shadow-none" name="confirm_password">
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Profile Image <span class="text-danger">*</span>@error('profile_image') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="profile_image">
                        </div>

                        <div class="col-lg-4 mb-4 o-f-inp">
                            <label class="form-label d-block">Status</label>
                            <div class="flex-check">
                                <div class="check-cs-form">
                                    <input class="" type="radio" name="status" id="status_active" value="Active"
                                        {{ old('status', 'Active') == 'Active' ? 'checked' : '' }}>
                                    <label class="" for="status_active">Active</label>
                                </div>

                                <div class="check-cs-form">
                                    <input class="" type="radio" name="status" id="status_inactive" value="Inactive"
                                        {{ old('status') == 'Inactive' ? 'checked' : '' }}>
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
                                        {{ old('user_color', 'none') == 'none' ? 'checked' : '' }}>
                                    <label for="user_color_none">None</label>
                                </div>

                                <div class="check-cs-form">
                                    <input type="radio" name="user_color" id="user_color_red" value="red"
                                        {{ old('user_color') == 'red' ? 'checked' : '' }}>
                                    <label for="user_color_red">Red</label>
                                </div>

                                <div class="check-cs-form">
                                    <input type="radio" name="user_color" id="user_color_green" value="green"
                                        {{ old('user_color') == 'green' ? 'checked' : '' }}>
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

        function loadStates(country_id, selectedState = null) {
            $("#state").html('<option value="">--- Select ---</option>');
            $("#city").html('<option value="">--- Select ---</option>');

            if (country_id) {
                $.ajax({
                    url: "{{ url('admin/get-states') }}/" + country_id,
                    type: "GET",
                    success: function(data) {
                        $.each(data, function(key, value) {
                            let selected = (selectedState == value.id) ? 'selected' : '';
                            $("#state").append(`<option value="${value.id}" ${selected}>${value.name}</option>`);
                        });
                    }
                });
            }
        }

        function loadCities(state_id, selectedCity = null) {
            $("#city").html('<option value="">--- Select ---</option>');

            if (state_id) {
                $.ajax({
                    url: "{{ url('admin/get-cities') }}/" + state_id,
                    type: "GET",
                    success: function(data) {
                        $.each(data, function(key, value) {
                            let selected = (selectedCity == value.id) ? 'selected' : '';
                            $("#city").append(`<option value="${value.id}" ${selected}>${value.name}</option>`);
                        });
                    }
                });
            }
        }

        $("#country").change(function() {
            let country_id = $(this).val();
            loadStates(country_id);
        });

        $("#state").change(function() {
            let state_id = $(this).val();
            loadCities(state_id);
        });

        let country_id = $("#country").val();
        if (country_id) {
            loadStates(country_id);
        }

    });
</script>

<script>
    const adminUserId = "{{ $adminUser->id ?? 1 }}";
    const adminUserName = "{{ $adminUser->name ?? 'Admin User' }}";
    let selectedStarAbove = $('#star_level').val() || "{{ old('star_level') }}";
    let selectedDirector = "{{ old('director') }}";
    let selectedUpline = "{{ old('upline_id') }}";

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

    function loadUplines(directorId, selectedUp = null) {
        $('#upline').html('<option value="">Loading...</option>');

        if (directorId) {
            $.ajax({
                url: "{{ url('admin/get-uplines') }}/" + directorId,
                type: 'GET',
                success: function (res) {

                    let options = '<option value="">--Select--</option>';

                    res.data.forEach(function (item) {
                        let isSelected = selectedUp == item.id ? 'selected' : '';
                        options += `<option value="${item.id}" ${isSelected}>${item.name}</option>`;
                    });

                    $('#upline').html(options);
                }
            });
        } else {
            $('#upline').html('<option value="">--Select--</option>');
        }
    }

    $('#director').on('change', function () {
        loadUplines($(this).val());
    });

    if (selectedDirector) {
        loadUplines(selectedDirector, selectedUpline);
    }
</script>

<script>
$('#upline').on('change', function () {

    let id = $(this).val();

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
});
</script>

<script>
    $(document).ready(function() {

        let nationalities = [
            "Afghan", "Albanian", "Algerian", "American", "Andorran", "Angolan",
            "Argentine", "Armenian", "Australian", "Austrian", "Azerbaijani",
            "Bahraini", "Bangladeshi", "Belgian", "Belarusian", "Bhutanese",
            "Bolivian", "Bosnian", "Brazilian", "British", "Bulgarian",
            "Cambodian", "Canadian", "Chilean", "Chinese", "Colombian",
            "Croatian", "Cuban", "Cypriot", "Czech", "Danish", "Dutch",
            "Egyptian", "Emirati", "Ethiopian", "Filipino", "Finnish",
            "French", "Georgian", "German", "Ghanaian", "Greek",
            "Hungarian", "Icelandic", "Indian", "Indonesian", "Iranian",
            "Iraqi", "Irish", "Israeli", "Italian", "Jamaican",
            "Japanese", "Jordanian", "Kazakh", "Kenyan", "Kuwaiti",
            "Lebanese", "Libyan", "Malaysian", "Maldivian", "Mexican",
            "Moroccan", "Nepalese", "New Zealander", "Nigerian", "Norwegian",
            "Omani", "Pakistani", "Peruvian", "Polish", "Portuguese",
            "Qatari", "Romanian", "Russian", "Saudi", "Serbian",
            "Singaporean", "South African", "South Korean", "Spanish",
            "Sri Lankan", "Sudanese", "Swedish", "Swiss", "Syrian",
            "Thai", "Turkish", "Ukrainian", "Uruguayan", "Venezuelan",
            "Vietnamese", "Yemeni", "Zambian", "Zimbabwean"
        ];

        $.each(nationalities, function(key, value) {
            $("#nationality").append(`<option value="${value}">${value}</option>`);
        });

    });
</script>

@endsection