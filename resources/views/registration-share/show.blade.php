<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Registration List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fa;
        }

        .list-panel {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px #1b355114;
        }

        th {
            white-space: nowrap;
        }

        td {
            vertical-align: middle;
        }
    </style>
</head>

<body>
    <main class="container-fluid px-3 px-lg-4 py-4">
        <div class="list-panel p-3 p-lg-4">
            <h1 class="h3 mb-1">Registration List</h1>
            <p class="text-muted">{{ $shareLink->userGroup?->name ?? 'All User Groups' }} ·
                {{ $shareLink->start_date->format('d M Y') }} – {{ $shareLink->end_date->format('d M Y') }}</p>
            <form method="GET" class="row g-2 mb-3" role="search">
                <div class="col-sm-6 col-lg-4"><input class="form-control" type="search" name="q" value="{{ $search }}"
                        placeholder="Search registrations" aria-label="Search registrations"></div>
                <div class="col-auto"><button class="btn btn-primary" type="submit">Search</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            {{-- <th>Status</th> --}}
                            <th>Mobile</th>
                            <th>State</th>
                            <th>District</th>
                            <th>Language</th>
                            <th>User Group</th>
                            <th>Registered At</th>
                            <th>WhatsApp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $registration)
                            <tr @class(['table-success' => $registration->whatsapp_shared_at])>
                                <td>{{ $registrations->firstItem() + $loop->index }}</td>
                                <td>{{ $registration->name }}</td>
                                {{-- <td>{{ $statuses[\App\Services\RegistrationShareStatusResolver::phoneKey($registration->mobile)] ?? 'Not available' }}
                                </td> --}}
                                <td>{{ $registration->mobile }}</td>
                                <td>{{ $registration->state?->name ?? '-' }}</td>
                                <td>{{ $registration->district?->name ?? '-' }}</td>
                                <td>{{ $registration->language?->name ?? '-' }}</td>
                                <td>{{ $registration->userGroup?->name ?? '-' }}</td>
                                <td>{{ $registration->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td>@php $mobile = preg_replace('/\D+/', '', (string) $registration->mobile);
                                $whatsappNumber = strlen($mobile) === 10 ? '91' . $mobile : $mobile; @endphp
                                    @if(strlen($whatsappNumber) >= 10)<a class="btn btn-success btn-sm"
                                        href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer"
                                    aria-label="Open WhatsApp for {{ $registration->name }}">WhatsApp</a>@else - @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">No registrations found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $registrations->links('pagination::bootstrap-5') }}
        </div>
    </main>
</body>

</html>