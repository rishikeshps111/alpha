@extends('admin.layouts.app')
@section('title', 'Winners History')
@section('content')
    <div class="pagetitle">
        <h1>Winners History</h1>
    </div>
    <section class="section dashboard section-top-padding">
        <div class="main-table-container">
            <div class="row align-items-end mb-3 o-f-inp">
                <div class="col-md-3"><label for="winnerMonth">Month</label><input id="winnerMonth" type="month"
                        class="form-control" value="{{ $month }}"></div>
                <div class="col-md-3"><label for="winnerDate">Date</label><input id="winnerDate" type="date"
                        class="form-control"></div>
                <div class="col-md-3"><label for="winnerGame">Lucky Draw</label><select id="winnerGame"
                        class="form-select shadow-none"><option value="">All Lucky Draws</option>@foreach($games as $game)
                            <option value="{{ $game->id }}">{{ $game->name }}</option>@endforeach
                    </select></div>
                <div class="col-md-2"><button id="clearWinnerFilters" type="button" class="btn btn-outline-secondary">Clear
                        filters</button></div>
            </div>
            <div class="table-container">
                <div class="table-over">
                    <table id="winnersTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100">
                        <thead>
                            <tr>
                                <th>SL NO</th>
                                <th>Game Name</th>
                                <th>Draw Date</th>
                                <th>Draw Time</th>
                                <th>Winner</th>
                                {{-- <th>Distributor ID</th>
                                <th>Uploaded File</th>
                                <th>Action</th> --}}
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(function () {
            const defaultMonth = @json($month);
            const month = $('#winnerMonth'), date = $('#winnerDate'), game = $('#winnerGame');
            function limitDateToMonth() {
                const selected = month.val();
                if (!selected) return;
                const lastDay = new Date(Number(selected.slice(0, 4)), Number(selected.slice(5, 7)), 0).getDate();
                date.attr('min', selected + '-01').attr('max', selected + '-' + String(lastDay).padStart(2, '0'));
                if (date.val() && !date.val().startsWith(selected + '-')) date.val('');
            }
            limitDateToMonth();
            const table = $('#winnersTable').DataTable({
                processing: true, serverSide: true,
                ajax: { url: @json(route('admin.lucky-draw.winners-history')), data: d => { d.month = month.val(); d.date = date.val(); d.game_id = game.val(); } },
                order: [[2, 'desc']],
                columnDefs: [{ targets: [0, 4], className: 'text-center' }],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'game_name', orderable: false },
                    { data: 'draw_date', name: 'draw_date' },
                    { data: 'draw_time', name: 'draw_time' },
                    { data: 'winner_name', orderable: false }
                ]
            });
            month.on('change', () => { if (!month.val()) month.val(defaultMonth); limitDateToMonth(); table.ajax.reload(); });
            date.on('change', () => table.ajax.reload());
            game.on('change', () => table.ajax.reload());
            $('#clearWinnerFilters').on('click', () => { month.val(defaultMonth); date.val(''); game.val(''); limitDateToMonth(); table.ajax.reload(); });
        });
    </script>
@endsection
