<form action="{{ route('admin.attendance.store') }}" method="POST">
@csrf

<input type="hidden" name="role" value="{{ $request->role }}">
<input type="hidden" name="date" value="{{ $request->date }}">
<input type="hidden" name="session" value="{{ $request->session }}">

<table class="table table-bordered mt-3">
    <tr>
        <th>SL</th>
        <th>Name</th>
        <th>Date</th>
        <th>Start Time</th>
        <th>Completion Time</th>
        <th>Status</th>
        <th>Remarks</th>
    </tr>

    @foreach($users as $key => $user)
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
            {{ $user->name }}
            <input type="hidden" name="user_id[]" value="{{ $user->id }}">
        </td>
        <td>{{ $request->date }}</td>

        <td>
            <input type="time" name="start_time[]" class="form-control">
        </td>

        <td>
            <input type="time" name="end_time[]" class="form-control">
        </td>

        <td>
            <select name="status[]" class="form-control">
                <option value="">--Select--</option>
                <option value="Full">Full Present</option>
                <option value="Half">Half Present</option>
                <option value="Absent">Absent</option>
            </select>
        </td>

        <td>
            <input type="text" name="remarks[]" class="form-control">
        </td>
    </tr>
    @endforeach
</table>

<button class="submit-btn">Save Attendance</button>

</form>