@extends('admin.layouts.app')
@section('content')

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form id="filterForm">
                    @csrf
                    <div class="row">
                        <div class="col-md-4 o-f-inp">
                            <label>Role</label>
                            <select name="role" class="form-select" >
                                <option value="">--Select--</option>
                                @foreach($roles as $role)
                                    <option value="{{$role->id}}">{{$role->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 o-f-inp">
                            <label>Date</label>
                            <input type="date" name="date" class="form-control" value="{{ now()->format('Y-m-d') }}" readonly>
                        </div>

                        <div class="col-md-4 o-f-inp">
                            <label>Session</label>
                            <select name="session" class="form-select">
                                <option value="">--Select--</option>
                                @foreach($sessions as $session)
                                 <option value="{{ $session->id }}">
                                    {{ \Carbon\Carbon::parse($session->from_time)->format('h:i A') }} 
                                    - 
                                    {{ \Carbon\Carbon::parse($session->to_time)->format('h:i A') }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <!--<div class="col-md-12">-->
                        <!--    <button type="button" class="submit-btn" onclick="loadUsers()">Load Users</button>-->
                        <!--</div>-->
                    </div>
                </form>

                <div id="userTable"></div>
            </div>
        </div>
    </div>
</section>


@endsection
@section('scripts')

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function loadUsers() {
    $.post("{{ route('admin.attendance.load') }}", $('#filterForm').serialize(), function(res){
        $('#userTable').html(res);
    });
}

$(document).ready(function () {

    $('#filterForm select, #filterForm input').on('change', function () {
        loadUsers();
    });

});
</script>

@endsection

