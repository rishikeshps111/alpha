<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Selected registrations</title>
    <style>
        body { font: 10px "DejaVu Sans", sans-serif; color: #172533; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d8e0e8; padding: 6px; text-align: left; }
        th { background: #eef3f7; }
        thead { display: table-header-group; }
    </style>
</head>
<body>
    <h1>Selected registrations</h1>
    <table>
        <thead>
            <tr><th>Name</th><th>Mobile</th><th>State</th><th>District</th><th>Language</th><th>User Group</th><th>WFA Staff</th><th>Passcode Used (IST)</th><th>Registered At (IST)</th></tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->name }}</td>
                    <td>{{ $row->mobile }}</td>
                    <td>{{ $row->state?->name ?? '—' }}</td>
                    <td>{{ $row->district?->name ?? '—' }}</td>
                    <td>{{ $row->language?->name ?? '—' }}</td>
                    <td>{{ $row->userGroup?->name ?? '—' }}</td>
                    <td>{{ $row->guestSession?->wfa_owner_name ?? '—' }}</td>
                    <td>{{ $row->guestSession?->unlocked_at?->setTimezone('Asia/Kolkata')->format('d M Y H:i') ?? '—' }}</td>
                    <td>{{ $row->created_at?->copy()->setTimezone('Asia/Kolkata')->format('d M Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
