<h3>{{ $company->count() }} Employers Found 
    <span>Showing Companies: 1 - {{ $company->count() }} Total {{ $company->count() }}</span>
</h3>
<div class="row">
    @forelse($company as $com)
    <div class="col-lg-4 col-md-6 mb-3-cs">
        <div class="job-company-box">
            <img src="{{ asset($com->company_logo) }}" alt="">
            <h3>{{ $com->company_name }}</h3>
            <p>{{ $com->cities->name ?? '' }}</p>
            <a href="{{ route('jobs', ['company' => $com->id]) }}">{{ $com->jobs->count() ?? 0 }} Open Jobs</a>
        </div>
    </div>
    @empty
        <p>No companies found</p>
    @endforelse
</div>