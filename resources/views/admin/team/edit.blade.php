@extends('admin.layouts.app')
@section('content')


<h5>Edit Team</h5>
<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{ route('admin.team.update',$team->id) }}" method="POST">
                    @csrf
                    <div class="row">

                        <!-- Team Code -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Team Code <span class="text-danger">*</span></label>
                            <input type="text" name="team_code" class="form-control" value="{{old('team_code',$team->team_code)}}">
                        </div>

                        <!-- Team Title -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Team Title <span class="text-danger">*</span></label>
                            <input type="text" name="team_title" class="form-control" value="{{old('team_title',$team->team_title)}}">
                        </div>

                        <!-- Owner -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Team Owner <span class="text-danger">*</span></label>
                            <select name="team_owner" class="form-select" >
                                <option value="">Select Owner</option>
                                @foreach($owner as $user)
                                <option value="{{ $user->id }}" {{ $team->team_owner == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Director -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Team Director <span class="text-danger">*</span></label>
                            <select name="team_director" class="form-select" required>
                                <option value="">Select Director</option>
                                @foreach($director as $user)
                                <option value="{{ $user->id }}" {{ $team->team_director == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="col-md-4  mb-3 o-f-inp">
                            <label>Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Active" {{ $team->status=='Active'?'selected':'' }}>Active</option>
                                <option value="Inactive" {{ $team->status=='Inactive'?'selected':'' }}>Inactive</option>
                            </select>
                        </div>

                        <!-- Highlights -->
                        <div class="col-md-12  mb-3 o-f-inp">
                            <label>Team Highlights</label>
                            <textarea name="team_highlights" class="form-control">{{old('team_highlights',$team->team_highlights)}}</textarea>
                        </div>

                    </div>

                    <button class="submit-btn" type="submit">Save Team</button>

                </form>
            </div>
        </div>
    </div>
</section>

@endsection