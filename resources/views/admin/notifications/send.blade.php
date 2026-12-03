@extends('admin.layouts.app')
@section('content')

<h5>Send Notification</h5>
<section class="section dashboard ">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{ route('admin.notifications.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for=""> Title <span class="text-danger">*</span>@error('title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="title" value="{{old('title')}}">
                        </div>

                         <div class="mb-3 col-lg-4  o-f-inp">
                            <label>Priority @error('priority') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select name="priority" class="form-select  shadow-none">
                                <option value="Low">Low</option>
                                <option value="Normal" selected>Normal</option>
                                <option value="High">High</option>
                            </select>
                        </div>

                        <div class="mb-3  col-lg-4  o-f-inp">
                            <label>Target Role <span class="text-danger">*</span> @error('target_role') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <select name="target_role" class="form-control shadow-none" >
                                <option value="">Select</option>
                                @foreach($roles as $role)
                                <option value="{{$role->id}}">{{$role->name}}</option>
                                @endforeach
                            </select>
                        </div>     

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Message <span class="text-danger">*</span>@error('message') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea name="message" class="form-control shadow-none" >{{old('message')}}</textarea>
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




@endsection