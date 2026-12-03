@extends('admin.layouts.app')
@section('content')


<h5>Add Member - {{ $team->team_title }}</h5>
<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{ route('admin.team.storeMember') }}" method="POST">
                    @csrf

                    <input type="hidden" name="team_id" value="{{ $team->id }}">
                    <div class="row">

                        <!-- Team Code -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Select User <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select" required>
                                <option value="">Select User</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">
                                        {{ $user->name }} ({{ $user->phone }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Team Title -->
                        <!--<div class="col-md-4  mb-3 o-f-inp">-->
                        <!--    <label>Order No <span class="text-danger">*</span></label>-->
                        <!--    <input type="number" name="order_no" class="form-control" value="{{old('order_no')}}">-->
                        <!--</div>-->

                        <!-- Owner -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Referred By</label>
                            <select name="referred_by" class="form-select">
                                <option value="">Select Referrer</option>
                                @foreach($referrer as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                                <option value="BlackList">Black List</option>
                            </select>
                        </div>

                        <!-- Highlights -->
                        <!--<div class="col-md-12  mb-3 o-f-inp">-->
                        <!--    <label>Team Highlights</label>-->
                        <!--    <textarea name="team_highlights" class="form-control">{{old('team_highlights')}}</textarea>-->
                        <!--</div>-->

                    </div>

                    <button class="submit-btn" type="submit">Save</button>

                </form>
            </div>
        </div>
    </div>
</section>

@endsection