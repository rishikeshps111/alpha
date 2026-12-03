<h3>Attendance Report</h3>

<table border="1" width="100%" cellpadding="5">
    <tr>
        <th>Name</th>
        <th>Role</th>
        <th>Date</th>
        <th>Session</th>
        <th>Status</th>
    </tr>

    @foreach($data as $row)
    <tr>
        <td>{{ $row['Name'] }}</td>
        <td>{{ $row['Role'] }}</td>
        <td>{{ $row['Date'] }}</td>
        <td>{{ $row['Session'] }}</td>
        <td>{{ $row['Status'] }}</td>
    </tr>
    @endforeach
</table>