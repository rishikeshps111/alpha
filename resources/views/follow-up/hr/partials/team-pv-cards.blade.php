@forelse($records as $record)
    <div class="col-xl-3 col-md-6 col-12 mb-3"><button type="button" class="team-pv-card open-team-pv"
            data-url="{{ route('follow-up.hr.team-pv.show', $record) }}"><span class="team-pv-icon"><i
                    class="fa-solid fa-chart-line" aria-hidden="true"></i></span><span class="team-pv-details">
                <h3>{{ $record->line?->name ?? 'Deleted line' }}</h3>
                <p>PV <strong>{{ number_format((float) ($record->total_pv ?? 0), 2) }}</strong></p>
            </span></button></div>
@empty
    <div class="col-12"><div class="main-table-container text-center text-muted">No Team PV records found.</div></div>
@endforelse
